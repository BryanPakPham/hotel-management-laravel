<div class="mb-4">
    <label for="is_active" class="form-label fw-semibold">Trạng thái kinh doanh</label>
    <select id="is_active" name="is_active" class="form-select">
        <option value="1" @selected(old('is_active', $roomType->is_active ?? 1) == 1)>Nhận đặt phòng</option>
        <option value="0" @selected(old('is_active', $roomType->is_active ?? 1) == 0)>Ngừng nhận đặt mới</option>
    </select>
    <small class="text-muted">Các đơn đã nhận vẫn được xử lý bình thường.</small>
</div>
<fieldset class="border rounded p-3 mb-4" id="type-gallery">
    <legend class="fs-6 fw-semibold float-none w-auto px-1">Bộ ảnh dùng chung</legend>
    <p class="text-secondary small">Tất cả phòng thuộc loại này đều dùng bộ ảnh bên dưới. Ảnh bìa luôn hiển thị đầu tiên, các ảnh khác theo số thứ tự tăng dần.</p>
    <label for="images" class="form-label">Thêm ảnh JPG, PNG hoặc WebP · tối đa 4 MB/ảnh và 12 ảnh cho mỗi loại phòng</label>
    <input id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp" class="form-control">
    @if ($errors->any())
        <small class="text-danger">Vui lòng chọn lại các ảnh mới sau khi sửa lỗi nhập liệu.</small>
    @endif
    <div class="row g-3 mt-1" id="gallery-items">
        @foreach ($roomType->images ?? [] as $image)
            @php($key = 'old-'.$image->id)
            <div class="col-6 col-md-4 col-xl-3" data-photo>
                <div class="border rounded p-2">
                    <img src="{{ $image->url }}" alt="Ảnh {{ $loop->iteration }}" class="rounded w-100 object-fit-cover mb-2" style="aspect-ratio: 3/2">
                    <div class="d-flex justify-content-between flex-wrap">
                        <label><input type="radio" name="cover" value="{{ $key }}" @checked(old('cover', $image->is_primary ? $key : '') === $key)> Ảnh bìa</label>
                        <label class="text-danger"><input type="checkbox" name="remove_images[]" value="{{ $image->id }}" @checked(in_array($image->id, (array)old('remove_images', [])))> Xóa</label>
                    </div>
                    <label class="small w-100 mt-2">Thứ tự
                        <input class="form-control form-control-sm" type="number" name="image_order[{{ $key }}]" min="1" max="999" required value="{{ old('image_order.'.$key, max(1,$image->sort_order)) }}">
                    </label>
                </div>
            </div>
        @endforeach
    </div>
    <small class="d-block mt-2 text-muted">Nếu xóa ảnh bìa, ảnh đầu tiên còn lại sẽ được chọn. Thay đổi chỉ áp dụng khi lưu.</small>
</fieldset>
<template id="new-photo">
    <div class="col-6 col-md-4 col-xl-3" data-photo data-new>
        <div class="border rounded p-2">
            <img class="rounded w-100 object-fit-cover mb-2" style="aspect-ratio: 3/2" alt="Xem trước">
            <label><input type="radio" name="cover"> Ảnh bìa</label>
            <label class="small w-100 mt-2">Thứ tự
                <input type="number" min="1" max="999" class="form-control form-control-sm" required>
            </label>
        </div>
    </div>
</template>
<script>
(() => {
    const list = document.getElementById('gallery-items');
    const input = document.getElementById('images');
    function refresh() {
        let count = 0;
        list.querySelectorAll('[data-photo]').forEach(card => {
            const removed = !!card.querySelector('[type=checkbox]:checked');
            const radio = card.querySelector('[type=radio]');
            card.classList.toggle('opacity-50', removed);
            radio.disabled = removed;
            if (removed) radio.checked = false;
            else count++;
        });
        if (!list.querySelector('[type=radio]:checked')) {
            const first = list.querySelector('[type=radio]:enabled');
            if (first) first.checked = true;
        }
        input.setCustomValidity(count > 12 ? 'Chỉ được lưu tối đa 12 ảnh.' : '');
    }
    input.addEventListener('change', () => {
        list.querySelectorAll('[data-new]').forEach(card => {
            URL.revokeObjectURL(card.querySelector('img').src);
            card.remove();
        });
        Array.from(input.files).forEach((file, i) => {
            const card = document.getElementById('new-photo').content.cloneNode(true);
            card.querySelector('img').src = URL.createObjectURL(file);
            card.querySelector('[type=radio]').value = 'new-' + i;
            const rank = card.querySelector('[type=number]');
            rank.name = 'image_order[new-' + i + ']';
            rank.value = list.children.length + 1;
            list.appendChild(card);
        });
        refresh();
    });
    list.addEventListener('change', refresh);
    refresh();
})();
</script>
