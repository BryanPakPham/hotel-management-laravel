@extends('layouts.admin')

@section('title', 'Thêm mã giảm giá')
@section('page-heading', 'Thêm mã giảm giá')

@section('content')
<div class="container-fluid px-0">

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Thêm mã giảm giá</h4>
        <p class="text-secondary mb-0">
            Tạo chương trình khuyến mãi mới cho khách hàng.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="{{ route('admin.coupons.store') }}"
                method="POST">

                @csrf

                @include('admin.coupons.form')

                <div class="d-flex gap-2 mt-4">

                    <button type="submit" class="btn btn-primary">
                        Thêm mã giảm giá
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