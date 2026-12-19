<div class="mb-3" id="room-preview" aria-live="polite">
    @foreach ($roomTypes as $type)
        <div class="border rounded p-3 bg-light" data-type="{{ $type->id }}" hidden>
            <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                <strong>Ảnh chung của {{ $type->name }}</strong>
                <a class="ms-auto" href="{{ route('admin.room-types.edit', $type->id) }}#type-gallery" target="_blank" rel="noopener">Quản lý bộ ảnh</a>
            </div>
            <div class="d-flex gap-2 overflow-auto mb-2">
                @forelse ($type->images as $photo)
                    <img src="{{ $photo->url }}" alt="{{ $type->name }} · {{ $loop->iteration }}" loading="lazy"
                         width="144" height="96" class="object-fit-cover rounded flex-shrink-0">
                @empty
                    <span class="text-secondary">Loại phòng chưa có ảnh.</span>
                @endforelse
            </div>
            <div class="small text-secondary">{{ $type->bed_type }} · {{ $type->area }} m² · {{ $type->max_adults }} người lớn, {{ $type->max_children }} trẻ em</div>
            <div class="small">{{ $type->amenities->pluck('name')->join(' · ') }}</div>
            @unless ($type->is_active)
                <div class="text-warning-emphasis">Loại phòng đang ngừng nhận đặt mới.</div>
            @endunless
        </div>
    @endforeach
</div>
<script>
(() => {
    const select = document.querySelector('select[name=room_type_id]');
    const update = () => document.querySelectorAll('#room-preview [data-type]').forEach(panel => {
        panel.hidden = panel.dataset.type !== select.value;
    });
    select.addEventListener('change',update);
    update();
})();
</script>
