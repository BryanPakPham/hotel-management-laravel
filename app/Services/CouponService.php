<?php

namespace App\Services;

use App\Models\Coupon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CouponService
{
    // Khóa trước truy vấn đọc đầu tiên của giao dịch để tránh hai yêu cầu dùng lượt cuối.
    public function lockForUse(int $userId, ?string $code): void
    {
        DB::table('users')->where('id', $userId)->lockForUpdate()->first();
        if (trim($code ?? '') !== '') {
            Coupon::where('code', strtoupper(trim($code)))->lockForUpdate()->first();
        }
    }

    // Một đơn chỉ chiếm một lượt, kể cả khi mã xuất hiện trên cả đơn và hóa đơn.
    public function usages(int $couponId)
    {
        return DB::table('bookings as b')->leftJoin('invoices as i', 'i.booking_id', '=', 'b.id')
            ->whereNotIn('b.status', ['cancelled','no_show'])
            ->where(fn ($q) => $q->where('b.coupon_id', $couponId)->orWhere('i.coupon_id', $couponId))
            ->distinct();
    }

    public function calculate(?string $code, float $roomAmount, int $userId, ?int $bookingId = null): array
    {
        $code = strtoupper(trim($code ?? ''));

        // Khách hàng không sử dụng mã giảm giá
        if ($code === '') {
            return [
                'coupon_id' => null,
                'coupon_code' => null,
                'discount_amount' => 0
            ];
        }

        // Tìm mã giảm giá
        $coupon = Coupon::where('code', $code)->first();

        if (!$coupon) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Mã giảm giá không tồn tại.'
            ]);
        }

        // Kiểm tra trạng thái
        if (!$coupon->is_active) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Mã giảm giá đã ngừng hoạt động.'
            ]);
        }

        $today = today()->toDateString();

        // Kiểm tra ngày bắt đầu
        if ($coupon->starts_at &&
            $coupon->starts_at->toDateString() > $today) {

            throw ValidationException::withMessages([
                'coupon_code' => 'Mã giảm giá chưa đến thời gian áp dụng.'
            ]);
        }

        // Kiểm tra ngày hết hạn
        if ($coupon->expires_at &&
            $coupon->expires_at->toDateString() < $today) {

            throw ValidationException::withMessages([
                'coupon_code' => 'Mã giảm giá đã hết hạn.'
            ]);
        }

        // Kiểm tra giá trị đơn tối thiểu
        if ($roomAmount < $coupon->min_amount) {

            throw ValidationException::withMessages([
                'coupon_code' => 'Tiền phòng tối thiểu để áp dụng mã là '
                    . number_format($coupon->min_amount, 0, ',', '.')
                    . ' VNĐ.'
            ]);
        }

        $used = $this->usages($coupon->id);
        if ($coupon->usage_limit !== null && (clone $used)->count('b.id') >= $coupon->usage_limit) {
            throw ValidationException::withMessages(['coupon_code' => 'Mã đã hết lượt sử dụng.']);
        }
        if ($coupon->per_customer_limit !== null
            && $used->where('b.user_id', $userId)->count('b.id') >= $coupon->per_customer_limit) {
            throw ValidationException::withMessages(['coupon_code' => 'Tài khoản đã dùng hết số lượt của mã này.']);
        }
        if ($coupon->first_booking_only && DB::table('bookings')->where('user_id',$userId)
            ->whereNotIn('status',['cancelled','no_show'])
            ->when($bookingId, fn ($q) => $q->where('id','<',$bookingId))->exists()) {
            throw ValidationException::withMessages(['coupon_code' => 'Mã chỉ áp dụng cho lần đặt phòng đầu tiên.']);
        }

        // Tính số tiền giảm giá
        if ($coupon->discount_type === 'percent') {

            $discount = $roomAmount
                * $coupon->discount_value / 100;

        } else {

            $discount = $coupon->discount_value;
        }

        // Không giảm vượt quá tiền phòng
        $discount = round(
            max(0, min($discount, $roomAmount)),
            2
        );

        return [
            'coupon_id' => $coupon->id,
            'coupon_code' => $coupon->code,
            'discount_amount' => $discount
        ];
    }
}