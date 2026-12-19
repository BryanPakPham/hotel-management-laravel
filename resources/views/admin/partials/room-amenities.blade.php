@php
    $checkedIds = session()->hasOldInput('links_present') ? (array) old($field, []) : $selectedIds;
@endphp
<fieldset class="mb-4 border rounded p-3">
    <legend class="float-none w-auto px-1 fs-6 fw-semibold mb-1">{{ $label }}</legend>
    <p class="small text-secondary mb-3">{{ $hint }}</p>
    <input type="hidden" name="links_present" value="1">
    <div class="row g-2">
        @forelse ($items as $item)
            <div class="col-12 col-md-6 col-xl-4">
                <label class="d-flex align-items-center gap-2 border rounded p-2 h-100">
                    <input type="checkbox" class="form-check-input mt-0 flex-shrink-0"
                        name="{{ $field }}[]" value="{{ $item->id }}"
                        @checked(in_array($item->id, $checkedIds))>
                    <span class="text-break">{{ $item->name }}</span>
                </label>
            </div>
        @empty
            <div class="col text-muted">{{ $emptyText }}</div>
        @endforelse
    </div>
    @foreach (array_merge($errors->get($field), $errors->get($field . '.*')) as $message)
        <div class="text-danger small mt-2">{{ is_array($message) ? implode(' ', $message) : $message }}</div>
    @endforeach
</fieldset>
