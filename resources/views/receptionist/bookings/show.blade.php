@extends('layouts.receptionist')

@section('title', 'Chi tiết đặt phòng')
@section('page-heading', 'Chi tiết đặt phòng')
@section('breadcrumb', 'Trang chủ / Đặt phòng / Chi tiết')

@section('sidebar')
    <a href="{{ route('receptionist.dashboard') }}" class="receptionist-menu-link active">
        <i class="bi bi-grid"></i>
        <span>Tổng quan</span>
    </a>

    <a href="{{ route('receptionist.bookings.index') }}" class="receptionist-menu-link">
        <i class="bi bi-calendar-check"></i>
        <span>Quản lý đặt phòng</span>
    </a>

    <a href="{{ route('receptionist.stays.index') }}" class="receptionist-menu-link">
        <i class="bi bi-door-open"></i>
        <span>Quản lý lưu trú</span>
    </a>

    <a href="{{ route('receptionist.services.index') }}" class="receptionist-menu-link">
        <i class="bi bi-bell"></i>
        <span>Quản lý dịch vụ</span>
    </a>

    <a href="{{ route('receptionist.invoices.index') }}" class="receptionist-menu-link">
        <i class="bi bi-receipt"></i>
        <span>Quản lý hóa đơn</span>
    </a>
@endsection

@push('styles')
    <style>
        .booking-detail-card {
            background: white;
            border: 1px solid #e7e9ed;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(23, 50, 77, .04);
        }

        .booking-detail-header {
            padding: 25px 28px;
            background: #17324d;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .booking-detail-header h5 {
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .booking-detail-code {
            font-size: 13px;
            color: #d6c49b;
        }

        .booking-detail-status {
            display: inline-block;
            background: #f4efe4;
            color: #80652e;
            border-radius: 20px;
            padding: 8px 13px;
            font-size: 12px;
            font-weight: 700;
        }

        .booking-detail-body {
            padding: 28px;
        }

        .booking-section-title {
            color: #17324d;
            font-size: 16px;
            font-weight: 700;
            padding-bottom: 15px;
            margin-bottom: 8px;
            border-bottom: 1px solid #e7e9ed;
        }

        .booking-section-title i {
            color: #b49a65;
            margin-right: 8px;
        }

        .booking-info-row {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            padding: 15px 0;
            border-bottom: 1px solid #eef0f3;
        }

        .booking-info-label {
            color: #7a8491;
            font-size: 13px;
        }

        .booking-info-value {
            color: #344054;
            font-size: 13px;
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .booking-price-box {
            margin-top: 28px;
            padding: 22px;
            border: 1px solid #e9e0ce;
            background: #f8f5ed;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .booking-price-label {
            color: #667085;
            font-size: 13px;
        }

        .booking-price-value {
            color: #927640;
            font-size: 25px;
            font-weight: 800;
            text-align: right;
        }

        .booking-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 17px;
            border: 1px solid #17324d;
            border-radius: 6px;
            background: #17324d;
            color: white;
            text-decoration: none;
            font-size: 13px;
            transition: .2s;
        }

        .booking-back-btn:hover {
            background: #b49a65;
            border-color: #b49a65;
            color: white;
        }

        .booking-internal-note {
            color: #8a929e;
            font-size: 12px;
            margin-top: 20px;
            margin-bottom: 0;
        }

        @media (max-width: 576px) {

            .booking-detail-header,
            .booking-detail-body {
                padding: 20px;
            }

            .booking-price-box {
                align-items: flex-start;
                flex-direction: column;
            }

            .booking-price-value {
                text-align: left;
                font-size: 22px;
            }
        }
    </style>
@endpush

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold mb-1" style="color: #17324d;">
            Chi tiết đặt phòng
        </h4>

        <p class="text-secondary mb-0">
            Kiểm tra thông tin khách hàng và lịch trình để phục vụ công tác lễ tân.
        </p>
    </div>

    <div class="booking-detail-card">

        {{-- Header thông tin đơn --}}
        <div class="booking-detail-header">
            <div>
                <h5>
                    <i class="bi bi-calendar2-check me-2"></i>
                    Thông tin lượt đặt phòng
                </h5>

                <div class="booking-detail-code">
                    Mã đặt phòng: {{ $dat->booking_code }}
                </div>
            </div>

            <span class="booking-detail-status">
                {{ ['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','checked_in'=>'Đang lưu trú','checked_out'=>'Đã trả phòng','cancelled'=>'Đã hủy','no_show'=>'Không đến'][$dat->status] ?? $dat->status }}
            </span>
        </div>

        <div class="booking-detail-body">

            <div class="row g-4">

                {{-- Thông tin khách hàng --}}
                <div class="col-lg-6">
                    <h6 class="booking-section-title">
                        <i class="bi bi-person-vcard"></i>
                        Thông tin khách hàng
                    </h6>

                    <div class="booking-info-row">
                        <span class="booking-info-label">Họ và tên</span>
                        <span class="booking-info-value">
                            {{ $dat->guest_name }}
                        </span>
                    </div>

                    <div class="booking-info-row">
                        <span class="booking-info-label">Số điện thoại</span>
                        <span class="booking-info-value">
                            {{ $dat->guest_phone }}
                        </span>
                    </div>

                    <div class="booking-info-row">
                        <span class="booking-info-label">Tài khoản đặt phòng</span>
                        <span class="booking-info-value">
                            {{ $dat->tenTaiKhoan ?? 'Khách vãng lai' }}
                        </span>
                    </div>
                </div>

                {{-- Thông tin lưu trú --}}
                <div class="col-lg-6">
                    <h6 class="booking-section-title">
                        <i class="bi bi-calendar-week"></i>
                        Thông tin lưu trú
                    </h6>

                    <div class="booking-info-row">
                        <span class="booking-info-label">Ngày nhận phòng</span>
                        <span class="booking-info-value">
                            {{ $dat->check_in_date }}
                        </span>
                    </div>

                    <div class="booking-info-row">
                        <span class="booking-info-label">Ngày trả phòng</span>
                        <span class="booking-info-value">
                            {{ $dat->check_out_date }}
                        </span>
                    </div>

                    <div class="booking-info-row">
                        <span class="booking-info-label">Số người lớn</span>
                        <span class="booking-info-value">
                            {{ $dat->num_adults }} người
                        </span>
                    </div>

                    <div class="booking-info-row">
                        <span class="booking-info-label">Số trẻ em</span>
                        <span class="booking-info-value">
                            {{ $dat->num_children }} trẻ
                        </span>
                    </div>

                    <div class="booking-info-row">
                        <span class="booking-info-label">Trạng thái hiện tại</span>
                        <span class="booking-info-value">
                            {{ ['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','checked_in'=>'Đang lưu trú','checked_out'=>'Đã trả phòng','cancelled'=>'Đã hủy','no_show'=>'Không đến'][$dat->status] ?? $dat->status }}
                        </span>
                    </div>
                </div>

            </div>

            {{-- Tổng tiền --}}
            @if ($dat->coupon_code)
                <div class="card border-0 bg-light mb-3">
                    <div class="card-body">

                        <div class="d-flex justify-content-between mb-3">
                            <span>Tiền phòng ban đầu</span>
                            <strong>
                                {{ number_format($dat->total_amount + $dat->discount_amount, 0, ',', '.') }} VNĐ
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Mã giảm giá</span>

                            <span class="badge bg-success">
                                {{ $dat->coupon_code }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>Số tiền giảm giá</span>

                            <strong class="text-success">
                                -{{ number_format($dat->discount_amount, 0, ',', '.') }} VNĐ
                            </strong>
                        </div>

                    </div>
                </div>
            @endif

            <div class="booking-price-box">
                <div>
                    <div class="booking-price-label">
                        <i class="bi bi-wallet2 me-2"></i>
                        Tổng giá trị đơn đặt phòng
                    </div>

                    <small class="text-secondary">
                        Tiền phòng dự kiến sau giảm giá
                    </small>
                </div>

                <div class="booking-price-value">
                    {{ number_format($dat->total_amount, 0, ',', '.') }} VNĐ
                </div>
            </div>

            <div class="mt-4">

                <h6 class="booking-section-title">
                    <i class="bi bi-door-open"></i>
                    Thông tin phân phòng
                </h6>

                @if ($dat->status === 'pending')

                    <div class="alert alert-info small">
                        Vui lòng lựa chọn phòng đúng với loại phòng
                        khách hàng đã đặt và còn trống trong thời gian lưu trú.
                    </div>

                    <form action="{{ route('receptionist.bookings.confirm', $dat->id) }}" method="POST"
                        onsubmit="return confirm('Bạn có chắc chắn muốn phân phòng và xác nhận đơn này?');">

                        @csrf

                        @forelse ($cacPhong as $phong)
                            <div class="card border mb-3">
                                <div class="card-body">

                                    <div class="row g-3 align-items-center">

                                        <div class="col-md-5">

                                            <div class="text-secondary small">
                                                Loại phòng khách đã đặt
                                            </div>

                                            <div class="fw-bold" style="color: #17324d;">

                                                {{ $phong->room_type_name }}

                                            </div>

                                            <div class="small text-secondary mt-1">

                                                {{ number_format($phong->price_per_night, 0, ',', '.') }}
                                                VNĐ / đêm

                                            </div>

                                        </div>

                                        <div class="col-md-7">

                                            <label class="form-label fw-semibold">
                                                Chọn phòng
                                            </label>

                                            <select name="room_ids[{{ $phong->booking_room_id }}]" class="form-select"
                                                required>

                                                <option value="">
                                                    -- Chọn phòng phù hợp --
                                                </option>

                                                @foreach ($phong->available_rooms as $room)
                                                    <option value="{{ $room->id }}" @selected(old('room_ids.' . $phong->booking_room_id, $phong->room_id) == $room->id)>

                                                        Phòng {{ $room->room_number }}
                                                        - Tầng {{ $room->floor }}

                                                    </option>
                                                @endforeach

                                            </select>

                                            @if ($phong->available_rooms->isEmpty())
                                                <div class="text-danger small mt-2">
                                                    Không còn phòng phù hợp trong
                                                    thời gian khách đã đặt.
                                                </div>
                                            @else
                                                <div class="text-success small mt-2">
                                                    Có {{ $phong->available_rooms->count() }}
                                                    phòng phù hợp.
                                                </div>
                                            @endif

                                        </div>

                                    </div>

                                </div>
                            </div>

                        @empty

                            <div class="alert alert-warning">
                                Không tìm thấy thông tin phòng đã đặt.
                            </div>
                        @endforelse

                        @if ($cacPhong->isNotEmpty())
                            <button type="submit" class="btn btn-success" @disabled($cacPhong->contains(fn($phong) => $phong->available_rooms->isEmpty()))>

                                <i class="bi bi-check-circle me-1"></i>
                                Phân phòng và xác nhận

                            </button>
                        @endif

                    </form>
                @else
                    <div class="table-responsive">

                        <table class="table table-bordered align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>Loại phòng</th>
                                    <th>Số phòng</th>
                                    <th>Đơn giá / đêm</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach ($cacPhong as $phong)
                                    <tr>
                                        <td>{{ $phong->room_type_name }}</td>

                                        <td>
                                            {{ $phong->room_number ?? 'Chưa phân phòng' }}
                                        </td>

                                        <td>
                                            {{ number_format($phong->price_per_night, 0, ',', '.') }}
                                            VNĐ
                                        </td>
                                    </tr>
                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @endif

            </div>

    @include('shared.booking-actions', ['role' => 'receptionist', 'order' => $dat, 'lines' => $cacPhong])
            {{-- Nút quay lại --}}
            <div class="mt-4">
                <a href="{{ route('receptionist.bookings.index') }}" class="booking-back-btn">
                    <i class="bi bi-arrow-left"></i>
                    Quay lại danh sách
                </a>
            </div>

            <p class="booking-internal-note">
                Giao diện quản lý nội bộ dành cho nhân viên lễ tân.
            </p>

        </div>
    </div>

@endsection
