@extends('layouts.admin')
@section('title', 'Tài khoản lễ tân')
@section('page-heading', 'Quản lý nhân viên')
@section('content')
    <div class="card shadow-sm border-0 p-4">
        <h4 class="fw-bold mb-4">{{ $employee->exists ? 'Cập nhật' : 'Tạo' }} tài khoản lễ tân</h4>
        @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
        <form method="POST" class="row g-3" action="{{ $employee->exists ? route('admin.staff.update',$employee) : route('admin.staff.store') }}">
            @csrf
            @if ($employee->exists) @method('PUT') @endif
            @foreach (['name'=>'Họ tên', 'email'=>'Email', 'phone'=>'Điện thoại','address'=>'Địa chỉ'] as $key=>$label)
                <div class="col-md-6">
                    <label class="w-100">{{ $label }}
                        <input class="form-control mt-1" name="{{ $key }}" type="{{ $key === 'email' ? 'email' : 'text' }}"
                            value="{{ old($key,$employee->$key) }}" @required(in_array($key,['name','email']))>
                    </label>
                </div>
            @endforeach
            <div class="col-md-6"><label class="w-100">Mật khẩu {{ $employee->exists ? '(bỏ trống nếu giữ nguyên)' : '' }}
                <input class="form-control mt-1" type="password" autocomplete="new-password" name="password" minlength="8" @required(!$employee->exists)>
            </label></div>
            <div class="col-md-6"><label class="w-100">Nhập lại mật khẩu
                <input class="form-control mt-1" type="password" autocomplete="new-password" name="password_confirmation" @required(!$employee->exists)>
            </label></div>
            <div class="col-md-6"><label class="w-100">Trạng thái
                <select class="form-select mt-1" name="is_active">
                    <option value="1" @selected(old('is_active',$employee->is_active ?? true))>Hoạt động</option>
                    <option value="0" @selected(!old('is_active',$employee->is_active ?? true))>Khóa tài khoản</option>
                </select>
            </label></div>
            <div class="col-12"><a href="{{ route('admin.staff.index') }}" class="btn btn-outline-secondary">Quay lại</a>
            <button class="btn btn-primary">Lưu nhân viên</button></div>
        </form>
    </div>
@endsection
