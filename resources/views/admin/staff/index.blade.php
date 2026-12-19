@extends('layouts.admin')
@section('title', 'Nhân viên lễ tân')
@section('page-heading', 'Quản lý nhân viên')
@section('content')
    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
        <div><h4 class="fw-bold">Nhân viên lễ tân</h4>
        <div class="text-secondary">Khóa tài khoản khi nhân viên nghỉ việc để giữ lịch sử giao dịch.</div></div>
        <div><a class="btn btn-primary" href="{{ route('admin.staff.create') }}">+ Thêm nhân viên</a></div>
    </div>
    <form class="d-flex gap-2 mb-3" method="GET">
        <input class="form-control" type="search" name="q" placeholder="Tên hoặc email" value="{{ $q }}" maxlength="120">
        <button class="btn btn-outline-primary">Tìm</button>
    </form>
    <div class="card shadow-sm border-0 p-3"><div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Nhân viên</th><th>Điện thoại</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
                @forelse ($staff as $employee)
                    <tr><td><strong>{{ $employee->name }}</strong><br>{{ $employee->email }}</td>
                        <td>{{ $employee->phone ?: '—' }}</td>
                        <td><span class="badge text-bg-{{ $employee->is_active ? 'success' : 'secondary' }}">{{ $employee->is_active ? 'Hoạt động' : 'Đã khóa' }}</span></td>
                        <td><a href="{{ route('admin.staff.edit', $employee) }}" class="btn btn-outline-primary btn-sm">Sửa / Khóa</a></td></tr>
                @empty
                    <tr><td colspan="4" class="text-center py-4">Không tìm thấy nhân viên.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>{{ $staff->links('pagination::bootstrap-5') }}</div>
@endsection
