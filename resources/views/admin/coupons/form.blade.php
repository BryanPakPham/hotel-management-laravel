@if ($errors->any())
    <div class="alert alert-danger">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="row g-3">

    <div class="col-md-6">
        <label class="form-label fw-semibold">
            Mã giảm giá <span class="text-danger">*</span>
        </label>

        <input type="text" name="code"
            class="form-control text-uppercase"
            value="{{ old('code', $coupon->code ?? '') }}"
            maxlength="40"
            placeholder="Ví dụ: SUMMER20"
            required>
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">
            Loại giảm giá <span class="text-danger">*</span>
        </label>

        <select name="discount_type" class="form-select" required>

            <option value="percent"
                @selected(old('discount_type', $coupon->discount_type ?? 'percent') == 'percent')>
                Giảm theo phần trăm (%)
            </option>

            <option value="fixed"
                @selected(old('discount_type', $coupon->discount_type ?? '') == 'fixed')>
                Giảm theo số tiền (VNĐ)
            </option>

        </select>
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">
            Giá trị giảm <span class="text-danger">*</span>
        </label>

        <input type="number" name="discount_value"
            class="form-control"
            value="{{ old('discount_value', $coupon->discount_value ?? '') }}"
            min="0.01" step="0.01" required>

        <div class="form-text">
            Ví dụ: 10 tương ứng 10%, hoặc 200000 tương ứng 200.000 VNĐ.
        </div>
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">
            Giá trị đơn tối thiểu
        </label>

        <div class="input-group">
            <input type="number" name="min_amount"
                class="form-control"
                value="{{ old('min_amount', $coupon->min_amount ?? 0) }}"
                min="0" step="0.01" required>

            <span class="input-group-text">VNĐ</span>
        </div>
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">
            Ngày bắt đầu
        </label>

        <input type="date" name="starts_at"
            class="form-control"
            value="{{ old('starts_at', isset($coupon) ? $coupon->starts_at?->format('Y-m-d') : '') }}">

        <div class="form-text">
            Có thể để trống nếu không giới hạn.
        </div>
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">
            Ngày hết hạn
        </label>

        <input type="date" name="expires_at"
            class="form-control"
            value="{{ old('expires_at', isset($coupon) ? $coupon->expires_at?->format('Y-m-d') : '') }}">

        <div class="form-text">
            Có thể để trống nếu không giới hạn.
        </div>
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">
            Trạng thái
        </label>

        <select name="is_active" class="form-select" required>

            <option value="1"
                @selected(old('is_active', $coupon->is_active ?? 1) == 1)>
                Hoạt động
            </option>

            <option value="0"
                @selected(old('is_active', $coupon->is_active ?? 1) == 0)>
                Ngừng hoạt động
            </option>

        </select>
    </div>

</div>