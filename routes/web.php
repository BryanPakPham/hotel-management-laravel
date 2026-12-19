<?php

use App\Http\Controllers\BookingActionController;

use Illuminate\Support\Facades\Route;

// Controller Admin
use App\Http\Controllers\Admin\AmenityController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\RoomTypeController as AdminRoomTypeController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\UserController;

// Controller xác thực
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;

// Controller khách hàng
use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\RoomController;
use App\Http\Controllers\Customer\ServiceController as CustomerServiceController;

// Controller lễ tân
use App\Http\Controllers\Receptionist\BookingController as ReceptionistBookingController;
use App\Http\Controllers\Receptionist\InvoiceController as ReceptionistInvoiceController;
use App\Http\Controllers\Receptionist\ServiceController as ReceptionistServiceController;
use App\Http\Controllers\Receptionist\StayController as ReceptionistStayController;

// ==================================================
// 1. KHU VỰC CÔNG KHAI
// ==================================================

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

Route::get('/highlights', [HomeController::class, 'highlights'])
    ->name('highlights');

Route::view('/about', 'customer.about')
    ->name('about');

Route::get('/rooms', [RoomController::class, 'index'])
    ->name('rooms.index');

Route::get('/rooms/{roomType:slug}', [RoomController::class, 'show'])
    ->name('rooms.show');

Route::get('/services', [CustomerServiceController::class, 'index'])
    ->name('customer.services.index');


// ==================================================
// 2. XÁC THỰC TÀI KHOẢN
// ==================================================

// Đăng nhập
Route::get('/login', [LoginController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->name('login.submit');

// Đăng xuất
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Đăng ký
Route::get('/register', [RegisterController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [RegisterController::class, 'register'])
    ->name('register.store');


// ==================================================
// 3. KHU VỰC ADMIN
// ==================================================

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');


        // Quản lý phòng
        Route::get('/rooms', [AdminRoomController::class, 'index'])
            ->name('rooms.index');

        Route::resource('rooms', AdminRoomController::class)
            ->except(['index', 'show']);


        // Quản lý loại phòng
        Route::resource('room-types', AdminRoomTypeController::class)
            ->except(['show'])
            ->parameters(['room-types' => 'roomType']);


        // Quản lý đặt phòng
        Route::post('/bookings/{id}/move', [BookingActionController::class, 'move'])
            ->whereNumber('id')->name('bookings.move');
        Route::post('/bookings/{id}/no-show', [BookingActionController::class, 'noShow'])
            ->whereNumber('id')->name('bookings.no-show');

        Route::get('/bookings', [AdminBookingController::class, 'index'])
            ->name('bookings.index');

        Route::get('/bookings/{id}', [AdminBookingController::class, 'show'])
            ->whereNumber('id')
            ->name('bookings.show');

        Route::patch('/bookings/{id}/confirm', [AdminBookingController::class, 'confirm'])
            ->whereNumber('id')
            ->name('bookings.confirm');

        Route::patch('/bookings/{id}/cancel', [AdminBookingController::class, 'cancel'])
            ->whereNumber('id')
            ->name('bookings.cancel');


        Route::resource('staff', \App\Http\Controllers\Admin\StaffController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);

        // Quản lý người dùng
        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::get('/users/create', [UserController::class, 'create'])
            ->name('users.create');

        Route::post('/users', [UserController::class, 'store'])
            ->name('users.store');

        Route::get('/users/{id}', [UserController::class, 'show'])
            ->whereNumber('id')
            ->name('users.show');

        Route::get('/users/{id}/edit', [UserController::class, 'edit'])
            ->whereNumber('id')
            ->name('users.edit');

        Route::put('/users/{id}', [UserController::class, 'update'])
            ->whereNumber('id')
            ->name('users.update');

        Route::delete('/users/{id}', [UserController::class, 'destroy'])
            ->whereNumber('id')
            ->name('users.destroy');


        // Quản lý tiện nghi
        Route::get('/amenities', [AmenityController::class, 'index'])
            ->name('amenities.index');

        Route::get('/amenities/create', [AmenityController::class, 'create'])
            ->name('amenities.create');

        Route::post('/amenities', [AmenityController::class, 'store'])
            ->name('amenities.store');

        Route::get('/amenities/{id}/edit', [AmenityController::class, 'edit'])
            ->whereNumber('id')
            ->name('amenities.edit');

        Route::put('/amenities/{id}', [AmenityController::class, 'update'])
            ->whereNumber('id')
            ->name('amenities.update');

        Route::delete('/amenities/{id}', [AmenityController::class, 'destroy'])
            ->whereNumber('id')
            ->name('amenities.destroy');


        // Quản lý dịch vụ
        Route::get('/services', [ServiceController::class, 'index'])
            ->name('services.index');

        Route::get('/services/create', [ServiceController::class, 'create'])
            ->name('services.create');

        Route::post('/services', [ServiceController::class, 'store'])
            ->name('services.store');

        Route::get('/services/{id}/edit', [ServiceController::class, 'edit'])
            ->whereNumber('id')
            ->name('services.edit');

        Route::put('/services/{id}', [ServiceController::class, 'update'])
            ->whereNumber('id')
            ->name('services.update');

        Route::delete('/services/{id}', [ServiceController::class, 'destroy'])
            ->whereNumber('id')
            ->name('services.destroy');


        // Quản lý mã giảm giá
        Route::resource('coupons', CouponController::class)
            ->except(['show']);

    });


// ==================================================
// 4. KHU VỰC LỄ TÂN
// ==================================================

Route::middleware(['auth', 'role:receptionist'])
    ->prefix('receptionist')
    ->name('receptionist.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', function () {
            return view('receptionist.dashboard');
        })->name('dashboard');


        // Quản lý đặt phòng
        Route::post('/bookings/{id}/move', [BookingActionController::class, 'move'])
            ->whereNumber('id')->name('bookings.move');
        Route::post('/bookings/{id}/no-show', [BookingActionController::class, 'noShow'])
            ->whereNumber('id')->name('bookings.no-show');

        Route::get('/bookings', [ReceptionistBookingController::class, 'index'])
            ->name('bookings.index');

        Route::get('/bookings/{id}', [ReceptionistBookingController::class, 'show'])
            ->name('bookings.show');

        Route::post('/bookings/{id}/confirm', [ReceptionistBookingController::class, 'confirm'])
            ->name('bookings.confirm');

        Route::post('/bookings/{id}/cancel', [ReceptionistBookingController::class, 'cancel'])
            ->name('bookings.cancel');


        // Quản lý lưu trú
        Route::get('/stays', [ReceptionistStayController::class, 'index'])
            ->name('stays.index');

        Route::post('/stays/{id}/check-in', [ReceptionistStayController::class, 'checkIn'])
            ->name('stays.checkIn');

        Route::post('/stays/{id}/check-out', [ReceptionistStayController::class, 'checkOut'])
            ->name('stays.checkOut');


        Route::post('/rooms/{id}/cleaned', [ReceptionistStayController::class, 'cleaned'])
            ->whereNumber('id')->name('rooms.cleaned');

        // Ghi nhận dịch vụ
        Route::get('/services', [ReceptionistServiceController::class, 'index'])
            ->name('services.index');

        Route::post('/services', [ReceptionistServiceController::class, 'store'])
            ->name('services.store');


        // Quản lý hóa đơn
        Route::get('/invoices', [ReceptionistInvoiceController::class, 'index'])
            ->name('invoices.index');

        Route::post('/invoices', [ReceptionistInvoiceController::class, 'store'])
            ->name('invoices.store');

        Route::get('/invoices/{id}', [ReceptionistInvoiceController::class, 'show'])
            ->name('invoices.show');


        // Ghi nhận thanh toán
        Route::post('/invoices/{id}/payments', [ReceptionistInvoiceController::class, 'storePayment'])
            ->name('invoices.payments.store');

    });


// ==================================================
// 5. KHU VỰC KHÁCH HÀNG
// ==================================================

Route::middleware(['auth', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {

        // Trang chủ khách hàng
        Route::get('/dashboard', [HomeController::class, 'index'])
            ->name('dashboard');


        // Quản lý đặt phòng cá nhân
        Route::get('/bookings', [BookingController::class, 'index'])
            ->name('bookings.index');

        Route::get('/bookings/create', [BookingController::class, 'create'])
            ->name('bookings.create');

        Route::post('/bookings', [BookingController::class, 'store'])
            ->name('bookings.store');

        Route::get('/bookings/{booking}', [BookingController::class, 'show'])
            ->name('bookings.show');

        Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])
            ->name('bookings.cancel');


        // Quản lý tài khoản cá nhân
        Route::get('/account', [AccountController::class, 'edit'])
            ->name('account.edit');

        Route::put('/account', [AccountController::class, 'update'])
            ->name('account.update');

    });