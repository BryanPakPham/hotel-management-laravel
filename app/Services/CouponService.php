<?php

namespace App\Services;

use App\Models\Coupon;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public function calculate(?string $code, float $roomAmount): array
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