<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    // Hiển thị danh sách và tìm kiếm mã giảm giá
    public function index(Request $request)
    {
        $query = Coupon::query();

        if ($request->filled('search')) {
            $query->where('code', 'like', '%' . $request->search . '%');
        }

        $coupons = $query->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $counter = app(\App\Services\CouponService::class);
        foreach ($coupons as $coupon) {
            $coupon->used_count = $counter->usages($coupon->id)->count('b.id');
        }

        return view('admin.coupons.index', compact('coupons'));
    }

    // Hiển thị form thêm mã giảm giá
    public function create()
    {
        return view('admin.coupons.create');
    }

    // Lưu mã giảm giá mới
    public function store(Request $request)
    {
        $data = $this->validateCoupon($request);

        Coupon::create($data);

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'Thêm mã giảm giá thành công.');
    }

    // Hiển thị form chỉnh sửa
    public function edit(Coupon $coupon)
    {
        return view('admin.coupons.edit', compact('coupon'));
    }

    // Cập nhật mã giảm giá
    public function update(Request $request, Coupon $coupon)
    {
        $data = $this->validateCoupon($request, $coupon);

        $coupon->update($data);

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'Cập nhật mã giảm giá thành công.');
    }

    // Xóa mã giảm giá
    public function destroy(Coupon $coupon)
    {
        if ($coupon->bookings()->exists() || 
            $coupon->invoices()->exists()) {

            return redirect()
                ->route('admin.coupons.index')
                ->with('error', 
                    'Mã giảm giá đã được sử dụng, không thể xóa. '
                    . 'Vui lòng chuyển sang trạng thái ngừng hoạt động.');
        }

        $coupon->delete();

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'Xóa mã giảm giá thành công.');
    }

    // Kiểm tra dữ liệu mã giảm giá
    private function validateCoupon(
        Request $request, 
        ?Coupon $coupon = null
    ): array {
        if (is_string($request->code)) {
            $request->merge([
                'code' => strtoupper(trim($request->code))
            ]);
        }

        $uniqueCode = Rule::unique('coupons', 'code');

        if ($coupon) {
            $uniqueCode->ignore($coupon->id);
        }

        $maxDiscount = $request->discount_type === 'percent'
            ? 100
            : 9999999999.99;

        $expiryRules = [
            'nullable',
            'date_format:Y-m-d'
        ];

        if ($request->filled('starts_at')) {
            $expiryRules[] = 'after_or_equal:starts_at';
        }

        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9_-]+$/',
                $uniqueCode
            ],

            'discount_type' => 'required|in:percent,fixed',

            'discount_value' => [
                'required',
                'numeric',
                'min:0.01',
                'decimal:0,2',
                'max:' . $maxDiscount
            ],

            'min_amount' => 'required|numeric|min:0|decimal:0,2|max:9999999999.99',

            'starts_at' => 'nullable|date_format:Y-m-d',

            'expires_at' => $expiryRules,

            'usage_limit' => 'nullable|integer|min:1|max:1000000000',
            'per_customer_limit' => 'nullable|integer|min:1|max:1000000000',
            'first_booking_only' => 'sometimes|boolean',
            'is_active' => 'required|boolean',

        ], [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.unique' => 'Mã giảm giá đã tồn tại.',
            'code.max' => 'Mã giảm giá không được vượt quá 40 ký tự.',
            'code.regex' => 'Mã chỉ được chứa chữ cái, số, dấu gạch ngang và gạch dưới.',

            'discount_type.required' => 'Vui lòng chọn loại giảm giá.',
            'discount_type.in' => 'Loại giảm giá không hợp lệ.',

            'discount_value.required' => 'Vui lòng nhập giá trị giảm giá.',
            'discount_value.numeric' => 'Giá trị giảm giá phải là số.',
            'discount_value.min' => 'Giá trị giảm giá phải lớn hơn 0.',
            'discount_value.max' => 'Giá trị giảm giá vượt quá giới hạn.',

            'min_amount.required' => 'Vui lòng nhập giá trị đơn tối thiểu.',
            'min_amount.min' => 'Giá trị đơn tối thiểu không được âm.',

            'expires_at.after_or_equal' =>
                'Ngày hết hạn phải từ ngày bắt đầu trở đi.',

            'is_active.required' => 'Vui lòng chọn trạng thái.',
        ]);
    }
}