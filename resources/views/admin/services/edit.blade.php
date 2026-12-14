@extends('layouts.admin')

@section('title', 'Sửa dịch vụ')
@section('page-heading', 'Sửa dịch vụ')

@section('content')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <h4 class="fw-bold mb-1">Sửa dịch vụ</h4>
            <p class="text-secondary mb-0">SUBSửa dịch vụ</p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ route('admin.services.update', $service->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('admin.services._form')

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                        <a href="{{ route('admin.services.index') }}" class="btn btn-outline-secondary">Quay lại</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
