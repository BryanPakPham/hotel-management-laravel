@extends('layouts.admin')

@section('title', 'Sửa mã giảm giá')
@section('page-heading', 'Sửa mã giảm giá')

@section('content')
<div class="container-fluid px-0">

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Sửa mã giảm giá</h4>
        <p class="text-secondary mb-0">
            Cập nhật thông tin mã {{ $coupon->code }}.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="{{ route('admin.coupons.update', $coupon->id) }}"
                method="POST">

                @csrf
                @method('PUT')

                @include('admin.coupons.form')

                <div class="d-flex gap-2 mt-4">

                    <button type="submit" class="btn btn-primary">
                        Lưu thay đổi
                    </button>

                    <a href="{{ route('admin.coupons.index') }}"
                        class="btn btn-outline-secondary">
                        Quay lại
                    </a>

                </div>
            </form>

        </div>
    </div>

</div>
@endsection