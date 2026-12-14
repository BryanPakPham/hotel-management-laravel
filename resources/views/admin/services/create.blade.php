@extends('layouts.admin')

@section('title', 'Thêm dịch vụ')
@section('page-heading', 'Thêm dịch vụ')

@section('content')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <h4 class="fw-bold mb-1">Thêm dịch vụ</h4>
            <p class="text-secondary mb-0">SUBThêm dịch vụ</p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ route('admin.services.store') }}" method="POST">
                    @csrf
                    @include('admin.services._form')

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">Thêm dịch vụ</button>
                        <a href="{{ route('admin.services.index') }}" class="btn btn-outline-secondary">Quay lại</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
