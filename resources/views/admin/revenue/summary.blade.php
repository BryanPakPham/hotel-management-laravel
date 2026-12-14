<section class="mb-4" aria-label="Thống kê doanh thu">
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h5 class="fw-bold mb-1">Thống kê doanh thu</h5>
                    <p class="text-secondary small mb-0">{{ $periodLabel }} · Múi giờ: {{ config('app.timezone') }}</p>
                </div>
                <form action="{{ route('admin.dashboard') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-auto">
                        <label for="period" class="form-label small mb-1">Thống kê theo</label>
                        <select name="period" id="period" class="form-select">
                            <option value="week" @selected($period === 'week')>Tuần</option>
                            <option value="month" @selected($period === 'month')>Tháng</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <label for="revenue-date" class="form-label small mb-1">Ngày trong kỳ</label>
                        <input type="date" id="revenue-date" name="date" class="form-control" value="{{ $selectedDate }}" required>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">Xem thống kê</button>
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Hiện tại</a>
                    </div>
                </form>
            </div>
            @if ($errors->any())
                <div class="alert alert-danger mt-3 mb-0">{{ $errors->first() }}</div>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small mb-2">Thực thu trong tuần đã chọn</div>
                    <h4 class="fw-bold text-success text-break">{{ number_format($weeklyRevenue, 0, ',', '.') }} đ</h4>
                    <div class="small text-secondary">{{ $weekStart->format('d/m/Y') }} - {{ $weekEnd->subDay()->format('d/m/Y') }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small mb-2">Thực thu trong tháng đã chọn</div>
                    <h4 class="fw-bold text-success text-break">{{ number_format($monthlyRevenue, 0, ',', '.') }} đ</h4>
                    <div class="small text-secondary">Tháng {{ $monthStart->format('m/Y') }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small mb-2">Lượt thanh toán thành công trong kỳ</div>
                    <h4 class="fw-bold">{{ $paymentCount }}</h4>
                    <div class="small text-secondary">Theo ngày thanh toán, gồm cả thanh toán từng phần.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">Doanh thu theo ngày</h5>
                            <div class="small text-secondary">{{ $period === 'week' ? 'Theo tuần' : 'Theo tháng' }} · VNĐ</div>
                        </div>
                        <div class="text-xl-end">
                            <div class="small text-secondary">Thực thu trong kỳ</div>
                            <div class="fw-bold fs-5 text-success">{{ number_format($totalRevenue, 0, ',', '.') }} đ</div>
                        </div>
                    </div>
                    @if ($paymentCount === 0)
                        <div class="alert alert-light border small">Chưa có giao dịch thanh toán thành công trong khoảng thời gian này.</div>
                    @endif
                    <div style="max-height: 440px; overflow-y: auto;" class="pe-2">
                        @foreach ($dailyRevenue as $day)
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="small text-secondary flex-shrink-0" style="width: 44px;">{{ $day['label'] }}</span>
                                <div class="progress flex-grow-1" style="height: 14px;" role="progressbar" aria-label="Doanh thu ngày {{ $day['label'] }}" aria-valuenow="{{ $day['amount'] }}" aria-valuemin="0" aria-valuemax="{{ $maxDailyRevenue }}">
                                    <div class="progress-bar" style="background: #254966; width: {{ $day['amount'] / $maxDailyRevenue * 100 }}%;"></div>
                                </div>
                                <span class="small fw-semibold text-end flex-shrink-0" style="min-width: 100px;">{{ number_format($day['amount'], 0, ',', '.') }} đ</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="small text-secondary mb-0 mt-2">Mỗi thanh biểu diễn số tiền thanh toán thành công của một ngày.</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Hóa đơn phát sinh trong kỳ</h5>
                    <p class="small text-secondary mb-3">Theo ngày lập hóa đơn, không gồm hóa đơn đã hoàn tiền.</p>
                    <dl class="mb-0">
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom"><dt class="fw-normal text-secondary">Số hóa đơn</dt><dd class="fw-semibold mb-0">{{ $invoiceSummary->invoice_count }}</dd></div>
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom"><dt class="fw-normal text-secondary">Tiền phòng</dt><dd class="fw-semibold mb-0">{{ number_format($invoiceSummary->room_total, 0, ',', '.') }} đ</dd></div>
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom"><dt class="fw-normal text-secondary">Tiền dịch vụ</dt><dd class="fw-semibold mb-0">{{ number_format($invoiceSummary->service_total, 0, ',', '.') }} đ</dd></div>
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom"><dt class="fw-normal text-secondary">Giảm giá</dt><dd class="fw-semibold text-danger mb-0">-{{ number_format($invoiceSummary->discount_total, 0, ',', '.') }} đ</dd></div>
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom"><dt class="fw-normal text-secondary">Thuế</dt><dd class="fw-semibold mb-0">{{ number_format($invoiceSummary->tax_total, 0, ',', '.') }} đ</dd></div>
                        <div class="d-flex justify-content-between gap-2 pt-3"><dt>Tổng giá trị hóa đơn</dt><dd class="fw-bold mb-0" style="color: #12304a;">{{ number_format($invoiceSummary->invoice_total, 0, ',', '.') }} đ</dd></div>
                    </dl>
                    <div class="small text-secondary bg-light rounded p-3 mt-4">Giá trị hóa đơn có thể chưa được thanh toán. Không lấy chênh lệch giữa hai chỉ số này làm công nợ trong kỳ.</div>
                </div>
            </div>
        </div>
    </div>
</section>
