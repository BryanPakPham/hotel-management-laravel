@extends('layouts.admin')

@section('title', 'Quản lý mã giảm giá')
@section('page-heading', 'Quản lý mã giảm giá')

@section('content')
<div class="container-fluid px-0">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Danh sách mã giảm giá</h4>
            <p class="text-secondary mb-0">
                Quản lý các chương trình khuyến mãi của khách sạn.
            </p>
        </div>

        <a href="{{ route('admin.coupons.create') }}"
            class="btn btn-primary">
            + Thêm mã giảm giá
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close"
                data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close"
                data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('admin.coupons.index') }}"
                method="GET" class="row g-2">

                <div class="col-md-6">
                    <input type="text" name="search"
                        class="form-control"
                        placeholder="Nhập mã giảm giá cần tìm..."
                        value="{{ request('search') }}">
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        Tìm kiếm
                    </button>

                    <a href="{{ route('admin.coupons.index') }}"
                        class="btn btn-outline-secondary">
                        Làm mới
                    </a>
                </div>

            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Mã giảm giá</th>
                            <th>Mức giảm</th>
                            <th>Đơn tối thiểu</th>
                            <th>Thời gian áp dụng</th>
                            <th>Trạng thái</th>
                            <th class="text-center">Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($coupons as $coupon)
                            <tr>
                                <td class="ps-4">
                                    {{ $coupon->id }}
                                </td>

                                <td class="fw-bold text-primary">
                                    {{ $coupon->code }}
                                    <div class="small fw-normal text-secondary">
                                        Đã dùng {{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }} lượt
                                        @if ($coupon->per_customer_limit) · {{ $coupon->per_customer_limit }} lượt/khách @endif
                                        @if ($coupon->first_booking_only) · Đơn đầu tiên @endif
                                    </div>
                                </td>

                                <td>
                                    @if ($coupon->discount_type == 'percent')
                                        {{ number_format($coupon->discount_value, 2, ',', '.') }}%
                                    @else
                                        {{ number_format($coupon->discount_value, 0, ',', '.') }} đ
                                    @endif
                                </td>

                                <td>
                                    {{ number_format($coupon->min_amount, 0, ',', '.') }} đ
                                </td>

                                <td class="small">
                                    Từ: {{ $coupon->starts_at?->format('d/m/Y') ?? 'Không giới hạn' }}

                                    <br>

                                    Đến: {{ $coupon->expires_at?->format('d/m/Y') ?? 'Không giới hạn' }}
                                </td>

                                <td>
                                    @if (!$coupon->is_active)
                                        <span class="badge bg-secondary">
                                            Ngừng hoạt động
                                        </span>
                                    @elseif ($coupon->expires_at && $coupon->expires_at->toDateString() < today()->toDateString())
                                        <span class="badge bg-danger">
                                            Hết hạn
                                        </span>
                                    @elseif ($coupon->starts_at && $coupon->starts_at->toDateString() > today()->toDateString())
                                        <span class="badge bg-warning text-dark">
                                            Chưa bắt đầu
                                        </span>
                                    @else
                                        <span class="badge bg-success">
                                            Hoạt động
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <div class="d-flex justify-content-center gap-2">

                                        <a href="{{ route('admin.coupons.edit', $coupon->id) }}"
                                            class="btn btn-sm btn-outline-primary">
                                            Sửa
                                        </a>

                                        <form action="{{ route('admin.coupons.destroy', $coupon->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Bạn có chắc muốn xóa mã giảm giá này không?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                class="btn btn-sm btn-outline-danger">
                                                Xóa
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-secondary">
                                    Không tìm thấy mã giảm giá.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            </div>
        </div>

        @if ($coupons->hasPages())
            <div class="card-footer bg-white">
                {{ $coupons->links('pagination::bootstrap-5') }}
            </div>
        @endif

    </div>
</div>
@endsection