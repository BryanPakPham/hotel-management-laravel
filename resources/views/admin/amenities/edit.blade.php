@extends('layouts.admin')

@section('title', 'Sửa tiện nghi')
@section('page-heading', 'Sửa tiện nghi')

@section('content')
    <div class="container-fluid px-0">

        <div class="mb-4">
            <h4 class="fw-bold mb-1">Sửa tiện nghi</h4>
            <p class="text-secondary mb-0">
                Cập nhật thông tin tiện nghi của khách sạn.
            </p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <form action="{{ route('admin.amenities.update', $amenity->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    {{-- Tên tiện nghi --}}
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">
                            Tên tiện nghi <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="name" id="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name', $amenity->name) }}" required>

                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Mô tả --}}
                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold">
                            Mô tả
                        </label>

                        <textarea name="description" id="description" rows="4"
                            class="form-control @error('description') is-invalid @enderror" placeholder="Nhập mô tả tiện nghi...">{{ old('description', $amenity->description) }}</textarea>

                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="icon" class="form-label fw-semibold">Biểu tượng</label>
                        <select id="icon" name="icon" class="form-select">
                            @foreach ($icons as $value => $text)
                                <option value="{{ $value }}" @selected(old('icon', $amenity->icon) === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                        @error('icon')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    @include('admin.partials.room-amenities', [
                        'field' => 'room_types', 'items' => $roomTypes,
                        'label' => 'Loại phòng áp dụng',
                        'hint' => 'Chọn một hoặc nhiều loại phòng. Nếu bỏ trống, tiện nghi chỉ được lưu trong danh mục.',
                        'emptyText' => 'Chưa có loại phòng. Bạn có thể gán tiện nghi khi thêm loại phòng.',
                    ])

                    {{-- Nút thao tác --}}
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            Lưu thay đổi
                        </button>

                        <a href="{{ route('admin.amenities.index') }}" class="btn btn-outline-secondary">
                            Quay lại
                        </a>
                    </div>

                </form>

            </div>
        </div>

    </div>
@endsection
