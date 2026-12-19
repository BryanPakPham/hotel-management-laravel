<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('hotel:first-admin', function () {
    if (!app()->environment('local') || \App\Models\User::where('role','admin')->exists()) {
        $this->error('Chỉ dùng cho bản cài mới ở môi trường local chưa có quản trị viên.');
        return 1;
    }
    $data = [
        'name' => $this->ask('Họ tên quản trị viên'),
        'email' => $this->ask('Email đăng nhập'),
        'password' => $this->secret('Mật khẩu, tối thiểu 10 ký tự'),
        'password_confirmation' => $this->secret('Nhập lại mật khẩu'),
    ];
    $validator = validator($data, [
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255|unique:users,email',
        'password' => 'required|string|min:10|max:72|confirmed',
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());
        return 1;
    }
    \App\Models\User::create($validator->validated() + ['role'=>'admin', 'is_active'=>true]);
    $this->info('Đã tạo quản trị viên. Hãy đăng nhập để thêm nhân viên lễ tân.');
    return 0;
})->purpose('Tạo quản trị viên đầu tiên trên cơ sở dữ liệu local mới');
