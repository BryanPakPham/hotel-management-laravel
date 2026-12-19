@if ($order->status === 'pending' && $order->check_out_date <= today()->toDateString())
    <div class="alert alert-warning">Đơn đã hết thời gian lưu trú. Hãy kiểm tra và hủy đơn chờ quá hạn.</div>
@endif
@if ($order->status === 'confirmed')
    <section class="card border-0 shadow-sm p-3 mb-4">
        @if ($order->check_out_date > today()->toDateString())
            <h5 class="fw-bold">Đổi phòng trước khi nhận</h5>
            <p class="small text-secondary">Chỉ được đổi sang phòng trống cùng loại. Đơn giá đã đặt được giữ nguyên.</p>
            @foreach ($lines as $line)
                @php($options = $line->available_rooms->where('id', '!=', $line->room_id))
                <form method="POST" action="{{ route($role.'.bookings.move', $order->id) }}" class="row g-2 mb-2 align-items-center">
                    @csrf
                    <input type="hidden" name="booking_room_id" value="{{ $line->booking_room_id ?? $line->id }}">
                    <div class="col-md-4">{{ $line->room_type_name }} · {{ $line->room_number ?? 'Chưa phân' }}</div>
                    <div class="col-md-5">
                        <select name="room_id" class="form-select" required aria-label="Phòng thay thế">
                            <option value="">{{ $options->isEmpty() ? 'Chưa có phòng thay thế' : 'Chọn phòng mới' }}</option>
                            @foreach ($options as $option)
                                <option value="{{ $option->id }}">Phòng {{ $option->room_number }} · Tầng {{ $option->floor }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><button class="btn btn-outline-primary" @disabled($options->isEmpty())>Đổi phòng</button></div>
                </form>
            @endforeach
        @endif
        @if ($order->check_in_date < today()->toDateString())
            <form class="mt-2" method="POST" action="{{ route($role.'.bookings.no-show', $order->id) }}"
                  onsubmit="return confirm('Xác nhận khách chưa nhận phòng và không đến? Lịch giữ phòng sẽ được giải phóng.')">
                @csrf
                <button class="btn btn-outline-danger">Khách không đến</button>
            </form>
        @endif
    </section>
@endif
