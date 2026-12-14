<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label fw-semibold">Tên dịch vụ <span class="text-danger">*</span></label>
        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $service->name ?? '') }}" maxlength="100" placeholder="Ví dụ: Buffet sáng" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="price" class="form-label fw-semibold">Giá dịch vụ (VNĐ) <span class="text-danger">*</span></label>
        <input type="number" name="price" id="price" class="form-control @error('price') is-invalid @enderror"
            value="{{ old('price', $service->price ?? '') }}" min="0" max="9999999999.99" step="0.01" placeholder="120000" required>
        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="unit" class="form-label fw-semibold">Đơn vị tính <span class="text-danger">*</span></label>
        <input type="text" name="unit" id="unit" class="form-control @error('unit') is-invalid @enderror"
            value="{{ old('unit', $service->unit ?? '') }}" maxlength="30" placeholder="Ví dụ: người, lượt, giờ" required>
        @error('unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="is_active" class="form-label fw-semibold">Trạng thái</label>
        <select name="is_active" id="is_active" class="form-select @error('is_active') is-invalid @enderror" required>
            <option value="1" @selected((string) old('is_active', $service->is_active ?? 1) === '1')>Đang hoạt động</option>
            <option value="0" @selected((string) old('is_active', $service->is_active ?? 1) === '0')>Ngừng hoạt động</option>
        </select>
        @error('is_active') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label fw-semibold">Mô tả</label>
        <textarea name="description" id="description" rows="4" maxlength="255"
            class="form-control @error('description') is-invalid @enderror" placeholder="Nhập mô tả dịch vụ...">{{ old('description', $service->description ?? '') }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
