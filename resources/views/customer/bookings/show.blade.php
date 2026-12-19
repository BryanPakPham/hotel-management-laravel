@extends('layouts.customer')

@section('title', 'Chi tiết đặt phòng | Vinpearl')

@section('content')
    <section class="customer-page">
        <div class="container">
            @if (session('success'))
                <div class="alert alert-success">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="section-heading">
                <span class="section-eyebrow">BOOKING CONFIRMED</span>
                <h1>Chi tiết đặt phòng</h1>
                <p>Mã đặt phòng <strong>{{ $booking->booking_code }}</strong></p>
            </div>

            <div class="booking-detail-card">
                <div class="booking-detail-card__header">
                    <div>
                        <span class="muted">Trạng thái</span>
                        <span class="status status--{{ $booking->status }}">
                            {{ ['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','checked_in'=>'Đang lưu trú','checked_out'=>'Đã trả phòng','no_show'=>'Không đến','cancelled'=>'Đã hủy'][$booking->status] ?? $booking->status }}
                        </span>
                    </div>
                    <div class="booking-total">
                        {{ number_format($booking->total_amount, 0, ',', '.') }} đ
                    </div>
                </div>

                <div class="detail-grid">
                    <div>
                        <span>Khách hàng</span>
                        <strong>{{ $booking->guest_name }}</strong>
                    </div>
                    <div>
                        <span>Liên hệ</span>
                        <strong>{{ $booking->guest_phone }}</strong>
                        <small>{{ $booking->guest_email }}</small>
                    </div>
                    <div>
                        <span>Nhận phòng</span>
                        <strong>{{ $booking->check_in_date->format('d/m/Y') }}</strong>
                    </div>
                    <div>
                        <span>Trả phòng</span>
                        <strong>{{ $booking->check_out_date->format('d/m/Y') }}</strong>
                    </div>
                </div>

                @if ($booking->coupon_code)
                    <div class="alert alert-success mt-3">

                        <div class="d-flex justify-content-between mb-2">
                            <span>Tiền phòng ban đầu</span>

                            <strong>
                                {{ number_format($booking->total_amount + $booking->discount_amount, 0, ',', '.') }}
                                đ
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span>
                                Mã giảm giá: {{ $booking->coupon_code }}
                            </span>

                            <strong class="text-success">
                                -{{ number_format($booking->discount_amount, 0, ',', '.') }} đ
                            </strong>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between">
                            <strong>Tiền phòng sau giảm giá</strong>

                            <strong>
                                {{ number_format($booking->total_amount, 0, ',', '.') }} đ
                            </strong>
                        </div>

                    </div>
                @endif

                <h2>Phòng đã đặt</h2>

                @foreach ($booking->bookingRooms as $bookingRoom)
                    <div class="reserved-room">
                        <div>
                            <strong>{{ optional($bookingRoom->roomType)->name }}</strong>
                            <span>
                                @if ($bookingRoom->room && in_array($booking->status, ['confirmed', 'checked_in', 'checked_out']))
                                    Số phòng: {{ $bookingRoom->room->room_number }}
                                @else
                                    Phòng sẽ được bố trí sau khi xác nhận đặt phòng.
                                @endif
                            </span>
                        </div>
                        <strong>
                            {{ number_format($bookingRoom->price_per_night, 0, ',', '.') }} đ/đêm
                        </strong>
                    </div>
                @endforeach

                <div class="booking-detail-actions">
                    <a href="{{ route('customer.bookings.index') }}" class="back-link">
                        <i class="bi bi-arrow-left"></i>
                        Về danh sách đặt phòng
                    </a>

                    @if (in_array($booking->status, ['pending', 'confirmed'], true) &&
                            $booking->check_in_date->toDateString() >= \Illuminate\Support\Carbon::today()->toDateString())
                        <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}"
                            onsubmit="return confirm('Bạn có chắc muốn hủy đặt phòng {{ $booking->booking_code }} không?')">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-outline-danger" type="submit">
                                <i class="bi bi-x-circle me-1"></i> Hủy đặt phòng
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
