<section class="mb-4" aria-label="Tình hình hoạt động">
    <h5 class="fw-bold mb-3">Hoạt động trong kỳ · {{ $periodLabel }}</h5>
    <div class="row g-3">
        @foreach ([
            ['Còn phải thu', number_format($outstanding, 0, ',', '.').' đ','Số dư hiện tại của các hóa đơn lập trong kỳ'],
            ['Đơn bị hủy', $cancelledCount, 'Theo ngày hủy đơn'],
            ['Khách không đến', $noShowCount, 'Theo ngày dự kiến nhận phòng'],
            ['Lấp đầy hiện tại', number_format($occupancy, 1, ',', '.').'%', $occupiedRooms.' phòng có khách / '.$totalRooms.' phòng']
        ] as [$label, $value, $hint])
            <div class="col-md-6 col-xl-3">
                <div class="card border-0 shadow-sm p-3 h-100">
                    <div class="text-secondary">{{ $label }}</div>
                    <h4 class="fw-bold mt-2">{{ $value }}</h4>
                    <div class="small text-secondary">{{ $hint }}</div>
                </div>
            </div>
        @endforeach
        @foreach ([['Loại phòng được đặt nhiều', $topTypes, 'Theo ngày nhận dự kiến, trừ đơn hủy và khách không đến'], ['Dịch vụ dùng nhiều', $topServices, 'Theo số lượng ghi nhận trong kỳ']] as [$title,$items,$detail])
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm p-3 h-100">
                    <h6 class="fw-bold">{{ $title }}</h6>
                    <p class="text-secondary small">{{ $detail }}</p>
                    @forelse ($items as $row)
                        <div class="border-top py-2 d-flex justify-content-between gap-2">
                            <span>{{ $loop->iteration }}. {{ $row->name }}</span>
                            <strong>{{ $row->qty }} {{ $row->unit ?? 'lượt' }}</strong>
                        </div>
                    @empty
                        <div class="text-secondary">Chưa phát sinh trong kỳ này.</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</section>
