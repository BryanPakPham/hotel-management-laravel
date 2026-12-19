
@extends('layouts.receptionist')

@section('title', 'Quản lý lưu trú')
@section('page-heading', 'Quản lý lưu trú')
@section('breadcrumb', 'Trang chủ / Lưu trú')

@section('sidebar')
    <a href="{{ route('receptionist.dashboard') }}"
       class="receptionist-menu-link active">
        <i class="bi bi-grid"></i>
        <span>Tổng quan</span>
    </a>

    <a href="{{ route('receptionist.bookings.index') }}"
       class="receptionist-menu-link">
        <i class="bi bi-calendar-check"></i>
        <span>Quản lý đặt phòng</span>
    </a>

    <a href="{{ route('receptionist.stays.index') }}"
       class="receptionist-menu-link">
        <i class="bi bi-door-open"></i>
        <span>Quản lý lưu trú</span>
    </a>

    <a href="{{ route('receptionist.services.index') }}"
       class="receptionist-menu-link">
        <i class="bi bi-bell"></i>
        <span>Quản lý dịch vụ</span>
    </a>

    <a href="{{ route('receptionist.invoices.index') }}"
       class="receptionist-menu-link">
        <i class="bi bi-receipt"></i>
        <span>Quản lý hóa đơn</span>
    </a>
@endsection

@push('styles')
<style>
    .stay-page {
        color: #344054;
    }

    .stay-page .page-description {
        color: #7a8491;
        font-size: 14px;
        margin-bottom: 28px;
    }

    .stay-page .summary-card {
        height: 100%;
        padding: 20px;
        background: white;
        border: 1px solid #e7e9ed;
        border-radius: 12px;
        box-shadow: 0 3px 12px rgba(23, 50, 77, .03);
    }

    .stay-page .summary-label {
        color: #7a8491;
        font-size: 13px;
        margin-bottom: 10px;
    }

    .stay-page .summary-value {
        color: #17324d;
        font-size: 26px;
        font-weight: 700;
    }

    .stay-page .summary-icon {
        width: 45px;
        height: 45px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f4efe4;
        color: #b49a65;
        border-radius: 10px;
        font-size: 21px;
    }

    .stay-page .data-card {
        margin-top: 25px;
        background: white;
        border: 1px solid #e7e9ed;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 3px 12px rgba(23, 50, 77, .03);
    }

    .stay-page .data-card-header {
        padding: 22px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        border-bottom: 1px solid #e7e9ed;
    }

    .stay-page .data-card-header h2 {
        font-size: 17px;
        font-weight: 700;
        color: #17324d;
        margin: 0;
    }

    .stay-page .card-subtitle {
        color: #7a8491;
        font-size: 12px;
        margin-top: 5px;
    }

    .stay-page .record-count {
        color: #927640;
        background: #f7f2e8;
        border-radius: 20px;
        padding: 7px 12px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .stay-page .stay-filter {
        width: 280px;
        max-width: 100%;
        border: 1px solid #e7e9ed;
        border-radius: 6px;
        padding: 9px 12px;
        font-size: 13px;
    }

    .stay-page .stay-filter:focus {
        border-color: #b49a65;
        box-shadow: 0 0 0 .2rem rgba(180, 154, 101, .12);
    }

    .stay-page .stay-table {
        margin: 0;
        vertical-align: middle;
    }

    .stay-page .stay-table thead th {
        background: #f8f9fb;
        color: #647084;
        font-size: 11px;
        letter-spacing: .4px;
        font-weight: 700;
        padding: 16px;
        white-space: nowrap;
        border-bottom: 1px solid #e7e9ed;
    }

    .stay-page .stay-table tbody td {
        padding: 16px;
        font-size: 13px;
        white-space: nowrap;
        border-color: #eef0f3;
    }

    .stay-page .stay-table tbody tr:hover td {
        background: #fcfaf5;
    }

    .stay-page .stay-code {
        color: #17324d;
        font-weight: 700;
    }

    .stay-page .guest-name {
        color: #344054;
        font-weight: 600;
    }

    .stay-page .stay-muted {
        color: #7a8491;
        font-size: 12px;
    }

    .stay-page .status-label {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .stay-page .status-confirmed {
        color: #927640;
        background: #f4efe4;
    }

    .stay-page .status-checked-in {
        color: #0f6848;
        background: #d8f3e7;
    }

    .stay-page .status-checked-out {
        color: #495057;
        background: #e9ecef;
    }

    .stay-page .status-other {
        color: #0d6efd;
        background: #e7f1ff;
    }

    .stay-page .btn-stay {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        transition: .2s;
    }

    .stay-page .btn-check-in {
        color: white;
        background: #17324d;
        border: 1px solid #17324d;
    }

    .stay-page .btn-check-in:hover {
        color: white;
        background: #b49a65;
        border-color: #b49a65;
    }

    .stay-page .btn-check-out {
        color: white;
        background: #b49a65;
        border: 1px solid #b49a65;
    }

    .stay-page .btn-check-out:hover {
        color: white;
        background: #927640;
        border-color: #927640;
    }

    .stay-page .empty-state {
        text-align: center;
        padding: 45px 20px !important;
        color: #7a8491;
        white-space: normal !important;
    }

    .stay-page .empty-state i {
        display: block;
        font-size: 35px;
        color: #b49a65;
        margin-bottom: 10px;
    }

    .stay-page .pagination-area {
        padding: 20px 24px;
        border-top: 1px solid #e7e9ed;
        color: #8a929e;
        font-size: 12px;
    }

    .stay-modal .modal-content {
        border: 1px solid #e7e9ed;
        border-radius: 12px;
        overflow: hidden;
    }

    .stay-modal .modal-header {
        padding: 20px 24px;
        color: white;
        background: #17324d;
    }

    .stay-modal .modal-title {
        font-size: 17px;
        font-weight: 700;
    }

    .stay-modal .modal-body {
        padding: 24px;
    }

    .stay-modal .form-label {
        color: #344054;
        font-size: 13px;
        font-weight: 600;
    }

    .stay-modal .form-control,
    .stay-modal .form-select {
        font-size: 13px;
        border-color: #e7e9ed;
        border-radius: 6px;
        padding: 10px 12px;
    }

    .stay-modal .form-control:focus,
    .stay-modal .form-select:focus {
        border-color: #b49a65;
        box-shadow: 0 0 0 .2rem rgba(180, 154, 101, .12);
    }

    .stay-modal .modal-footer {
        padding: 16px 24px;
        border-top: 1px solid #e7e9ed;
    }

    @media (max-width: 767px) {
        .stay-page .data-card-header {
            padding: 18px;
        }

        .stay-page .stay-filter {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
@if ($cleaning->isNotEmpty())
    <section class="card border-0 shadow-sm p-3 mb-4">
        <h5 class="fw-bold">Phòng chờ dọn ({{ $cleaning->count() }})</h5>
        <div class="small text-secondary mb-2">Chỉ xác nhận sau khi bộ phận buồng phòng đã hoàn tất vệ sinh.</div>
        <div class="d-flex flex-wrap gap-2">
            @foreach ($cleaning as $room)
                <form action="{{ route('receptionist.rooms.cleaned', $room->id) }}" method="POST"
                      onsubmit="return confirm('Đã vệ sinh và kiểm tra phòng này?')">
                    @csrf
                    <button class="btn btn-sm btn-outline-success">Phòng {{ $room->room_number }} · Đã dọn xong</button>
                </form>
            @endforeach
        </div>
    </section>
@endif
<div class="stay-page">

    <div class="mb-4">
        <p class="page-description">
            Theo dõi, kiểm tra và thực hiện thủ tục nhận phòng, trả phòng của khách hàng.
        </p>
    </div>

    {{-- THỐNG KÊ --}}
    @php
        $tongDatPhong = $datPhong->count();

        $choNhanPhong = $datPhong->filter(function ($item) {
            return $item->stay_id == null;
        })->count();

        $dangLuuTru = $datPhong->filter(function ($item) {
            return $item->stay_id != null && $item->actual_check_out == null;
        })->count();
    @endphp

    <div class="row g-3">
        <div class="col-md-6 col-lg-4">
            <div class="summary-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="summary-label">Tổng lượt đặt phòng</div>
                        <div class="summary-value">{{ $tongDatPhong }}</div>
                    </div>
                    <div class="summary-icon">
                        <i class="bi bi-calendar2-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="summary-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="summary-label">Chờ nhận phòng</div>
                        <div class="summary-value">{{ $choNhanPhong }}</div>
                    </div>
                    <div class="summary-icon">
                        <i class="bi bi-box-arrow-in-right"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="summary-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="summary-label">Đang lưu trú</div>
                        <div class="summary-value">{{ $dangLuuTru }}</div>
                    </div>
                    <div class="summary-icon">
                        <i class="bi bi-house-check"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- DANH SÁCH LƯU TRÚ --}}
    <div class="data-card">
        <div class="data-card-header">
            <div>
                <h2>
                    <i class="bi bi-list-ul me-2" style="color: #b49a65;"></i>
                    Danh sách phòng lưu trú
                </h2>
                <div class="card-subtitle">
                    Quản lý trạng thái nhận phòng và trả phòng
                </div>
            </div>

            <div class="d-flex align-items-center flex-wrap gap-2">
                <span class="record-count">
                    {{ $tongDatPhong }} lượt đặt phòng
                </span>

                <input type="text" id="staySearch"
                    class="form-control stay-filter"
                    placeholder="Tìm mã đặt phòng, khách, số phòng..."
                    aria-label="Tìm kiếm lưu trú">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table stay-table" id="stayTable">
                <thead>
                    <tr>
                        <th>MÃ ĐẶT PHÒNG</th>
                        <th>KHÁCH HÀNG</th>
                        <th>LOẠI PHÒNG</th>
                        <th>SỐ PHÒNG</th>
                        <th>THỜI GIAN</th>
                        <th>TRẠNG THÁI</th>
                        <th>THAO TÁC</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($datPhong as $item)
                        <tr>
                            <td>
                                <span class="stay-code">{{ $item->booking_code }}</span>
                                <div class="stay-muted">
                                    Chi tiết #{{ $item->booking_room_id }}
                                </div>
                            </td>

                            <td>
                                <span class="guest-name">{{ $item->guest_name }}</span>
                                <div class="stay-muted">{{ $item->guest_phone }}</div>

                                @if($item->tenTaiKhoan)
                                    <div class="stay-muted">
                                        Tài khoản: {{ $item->tenTaiKhoan }}
                                    </div>
                                @endif
                            </td>

                            <td>{{ $item->room_type_name }}</td>

                            <td>
                                @if($item->room_number)
                                    <span class="fw-semibold">{{ $item->room_number }}</span>
                                @else
                                    <span class="text-muted">Chưa xếp phòng</span>
                                @endif
                            </td>

                            <td>
                                <div>
                                    <i class="bi bi-calendar-check me-1"></i>
                                    {{ $item->check_in_date }}
                                </div>
                                <div class="stay-muted mt-1">
                                    <i class="bi bi-calendar2-check me-1"></i>
                                    {{ $item->check_out_date }}
                                </div>
                            </td>

                            <td>
                                @if($item->actual_check_out != null)
                                    <span class="status-label status-checked-out">
                                        Đã trả phòng
                                    </span>
                                @elseif($item->stay_id != null)
                                    <span class="status-label status-checked-in">
                                        Đang lưu trú
                                    </span>
                                @elseif($item->booking_status == 'confirmed')
                                    <span class="status-label status-confirmed">
                                        Chờ nhận phòng
                                    </span>
                                @else
                                    <span class="status-label status-other">
                                        {{ $item->booking_status }}
                                    </span>
                                @endif
                            </td>

                            <td>
                                @if($item->stay_id == null)
                                    @if(!$item->room_id)
                                        <span class="text-danger small">Chưa phân phòng</span>
                                    @elseif(today()->toDateString() < $item->check_in_date)
                                        <span class="text-muted small">Chưa đến ngày nhận phòng</span>
                                    @elseif(today()->toDateString() >= $item->check_out_date)
                                        <span class="text-danger small">Đã qua thời gian lưu trú</span>
                                    @elseif($item->room_status !== 'available')
                                        <span class="text-danger small">Phòng chưa sẵn sàng</span>
                                    @else
                                        <button type="button"
                                            class="btn btn-stay btn-check-in"
                                            data-bs-toggle="modal"
                                            data-bs-target="#checkInModal"
                                            data-check-in-url="{{ route('receptionist.stays.checkIn', $item->booking_room_id) }}"
                                            data-guest-name="{{ $item->guest_name }}"
                                            data-room-type="{{ $item->room_type_name }}"
                                            data-room-number="{{ $item->room_number }}">

                                            <i class="bi bi-box-arrow-in-right"></i>
                                            Nhận phòng
                                        </button>
                                    @endif

                                @elseif($item->actual_check_out == null)
                                    <form method="POST"
                                        action="{{ route('receptionist.stays.checkOut', $item->stay_id) }}"
                                        onsubmit="return confirm('Xác nhận trả phòng này?');">

                                        @csrf

                                        <button type="submit" class="btn btn-stay btn-check-out">
                                            <i class="bi bi-box-arrow-right"></i>
                                            Trả phòng
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted small">Hoàn tất</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state">
                                <i class="bi bi-calendar-x"></i>
                                <strong class="d-block mb-2">
                                    Chưa có dữ liệu lưu trú
                                </strong>
                                <span>
                                    Các đặt phòng đã xác nhận sẽ xuất hiện tại đây.
                                </span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-area">
            Hiển thị {{ $datPhong->count() }} dòng dữ liệu.
        </div>
    </div>

    {{-- MODAL NHẬN PHÒNG --}}
    <div class="modal fade stay-modal" id="checkInModal" tabindex="-1"
        aria-labelledby="checkInModalLabel" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="checkInForm">
                    @csrf

                    <div class="modal-header">
                        <h2 class="modal-title" id="checkInModalLabel">
                            <i class="bi bi-door-open me-2"></i>
                            Thực hiện nhận phòng
                        </h2>

                        <button type="button" class="btn-close btn-close-white"
                            data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>

                    <div class="modal-body">
                        <p class="text-muted small mb-4">
                            Vui lòng kiểm tra thông tin và xác nhận nhận phòng đã được phân.
                        </p>

                        <div class="mb-3">
                            <label class="form-label">Khách hàng</label>
                            <input type="text" id="checkInGuest"
                                class="form-control" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Loại phòng đã đặt</label>
                            <input type="text" id="checkInRoomType"
                                class="form-control" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="checkInRoomNumber" class="form-label">
                                Số phòng đã phân
                            </label>
                            <input type="text" id="checkInRoomNumber"
                                class="form-control" readonly>
                            <div class="form-text">
                                Phòng đã được phân khi xác nhận đơn đặt phòng.
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">
                            Hủy
                        </button>

                        <button type="submit" class="btn btn-stay btn-check-in">
                            <i class="bi bi-check-circle"></i>
                            Xác nhận nhận phòng
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Tìm kiếm trong danh sách lưu trú
    document.getElementById('staySearch').addEventListener('input', function () {
        var tuKhoa = this.value.toLowerCase().trim();
        var cacDong = document.querySelectorAll('#stayTable tbody tr');

        cacDong.forEach(function (dong) {
            var noiDung = dong.textContent.toLowerCase();
            dong.style.display = noiDung.includes(tuKhoa) ? '' : 'none';
        });
    });

    // Chuẩn bị thông tin cho modal nhận phòng
    var checkInModal = document.getElementById('checkInModal');

    checkInModal.addEventListener('show.bs.modal', function (event) {
        var nut = event.relatedTarget;

        if (!nut) return;

        document.getElementById('checkInGuest').value = nut.getAttribute('data-guest-name');
        document.getElementById('checkInRoomType').value = nut.getAttribute('data-room-type');
        document.getElementById('checkInRoomNumber').value = nut.getAttribute('data-room-number');
        document.getElementById('checkInForm').action = nut.getAttribute('data-check-in-url');
    });
</script>
@endsection
