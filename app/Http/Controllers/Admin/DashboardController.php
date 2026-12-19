<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Thống kê phòng
        $totalRooms = DB::table('rooms')->count();

        $availableRooms = DB::table('rooms')
            ->where('status', 'available')
            ->count();

        $occupiedRooms = DB::table('rooms')
            ->where('status', 'occupied')
            ->count();

        $maintenanceRooms = DB::table('rooms')
            ->whereIn('status', ['cleaning', 'maintenance'])
            ->count();

        // Thống kê đặt phòng
        $totalBookings = DB::table('bookings')->count();

        $pendingBookings = DB::table('bookings')
            ->where('status', 'pending')
            ->count();

        // Thống kê khách hàng
        $totalCustomers = DB::table('users')
            ->where('role', 'customer')
            ->count();

        // 5 đơn đặt phòng mới nhất
        $recentBookings = DB::table('bookings')
            ->select(
                'id',
                'booking_code',
                'guest_name',
                'guest_phone',
                'check_in_date',
                'check_out_date',
                'status',
                'total_amount',
                'created_at'
            )
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // Thống kê theo ngày thanh toán và ngày lập hóa đơn
        $validated = $request->validate([
            'period' => 'nullable|in:week,month',
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $period = $validated['period'] ?? 'week';
        $selectedDate = $validated['date'] ?? now()->toDateString();
        $anchor = CarbonImmutable::parse($selectedDate)->startOfDay();

        $weekStart = $anchor->startOfWeek(CarbonImmutable::MONDAY);
        $weekEnd = $weekStart->addWeek();
        $monthStart = $anchor->startOfMonth();
        $monthEnd = $monthStart->addMonth();

        $start = $period === 'week' ? $weekStart : $monthStart;
        $end = $period === 'week' ? $weekEnd : $monthEnd;
        $periodLabel = $start->format('d/m/Y') . ' - ' . $end->subDay()->format('d/m/Y');

        $successfulPayments = DB::table('payments')->where('status', 'success');

        $weeklyRevenue = (clone $successfulPayments)
            ->where('paid_at', '>=', $weekStart)
            ->where('paid_at', '<', $weekEnd)
            ->sum('amount');

        $monthlyRevenue = (clone $successfulPayments)
            ->where('paid_at', '>=', $monthStart)
            ->where('paid_at', '<', $monthEnd)
            ->sum('amount');

        $revenueByDay = (clone $successfulPayments)
            ->where('paid_at', '>=', $start)
            ->where('paid_at', '<', $end)
            ->selectRaw('DATE(paid_at) as payment_date, SUM(amount) as revenue, COUNT(*) as payment_count')
            ->groupByRaw('DATE(paid_at)')
            ->get()
            ->keyBy('payment_date');

        // Bổ sung các ngày chưa có thanh toán để biểu đồ luôn đủ ngày
        $dailyRevenue = [];
        for ($day = $start; $day->lt($end); $day = $day->addDay()) {
            $row = $revenueByDay->get($day->toDateString());
            $dailyRevenue[] = [
                'label' => $day->format('d/m'),
                'amount' => (float) ($row->revenue ?? 0),
                'count' => (int) ($row->payment_count ?? 0),
            ];
        }

        $totalRevenue = round(array_sum(array_column($dailyRevenue, 'amount')), 2);
        $paymentCount = array_sum(array_column($dailyRevenue, 'count'));
        $maxDailyRevenue = max(1, ...array_column($dailyRevenue, 'amount'));

        // Giá trị hóa đơn phát sinh trong kỳ, khác với số tiền đã thu
        $invoiceSummary = DB::table('invoices')
            ->where('status', '!=', 'refunded')
            ->where('issued_at', '>=', $start)
            ->where('issued_at', '<', $end)
            ->selectRaw('COUNT(*) as invoice_count,
                COALESCE(SUM(room_charge), 0) as room_total,
                COALESCE(SUM(service_charge), 0) as service_total,
                COALESCE(SUM(discount), 0) as discount_total,
                COALESCE(SUM(tax), 0) as tax_total,
                COALESCE(SUM(total_amount), 0) as invoice_total')
            ->first();

        $occupancy = $totalRooms ? round(100 * $occupiedRooms / $totalRooms, 1) : 0;
        $cancelledCount = DB::table('bookings')->where('status','cancelled')
            ->where('cancelled_at','>=',$start)->where('cancelled_at','<',$end)->count();
        $noShowCount = DB::table('bookings')->where('status','no_show')
            ->where('check_in_date','>=',$start->toDateString())->where('check_in_date','<',$end->toDateString())->count();
        $collected = DB::table('payments')->where('status','success')->groupBy('invoice_id')
            ->selectRaw('invoice_id, SUM(amount) as received');
        $outstanding = DB::table('invoices as i')->leftJoinSub($collected, 'p','p.invoice_id','=','i.id')
            ->whereIn('i.status',['unpaid','partial'])->where('i.issued_at','>=',$start)->where('i.issued_at','<',$end)
            ->selectRaw('SUM(CASE WHEN i.total_amount > COALESCE(p.received,0) THEN i.total_amount - COALESCE(p.received,0) ELSE 0 END) as balance')
            ->value('balance') ?? 0;
        $topTypes = DB::table('booking_rooms as br')->join('bookings as b','b.id','=','br.booking_id')
            ->join('room_types as t','t.id','=','br.room_type_id')->whereNotIn('b.status',['cancelled','no_show'])
            ->where('b.check_in_date','>=',$start->toDateString())->where('b.check_in_date','<',$end->toDateString())
            ->groupBy('t.id','t.name')->selectRaw('t.name, COUNT(*) as qty')
            ->orderByDesc('qty')->orderBy('t.name')->limit(5)->get();
        $topServices = DB::table('booking_services as bs')->join('services as s','s.id','=','bs.service_id')
            ->where('bs.used_at','>=',$start)->where('bs.used_at','<',$end)
            ->groupBy('s.id','s.name','s.unit')->selectRaw('s.name, s.unit, SUM(bs.quantity) as qty')
            ->orderByDesc('qty')->orderBy('s.name')->limit(5)->get();

        return view('admin.dashboard', compact(
            'occupancy', 'outstanding', 'cancelledCount', 'noShowCount', 'topTypes', 'topServices',
            'totalRooms',
            'availableRooms',
            'occupiedRooms',
            'maintenanceRooms',
            'totalBookings',
            'pendingBookings',
            'totalCustomers',
            'recentBookings',
            'period',
            'selectedDate',
            'periodLabel',
            'weekStart',
            'weekEnd',
            'monthStart',
            'weeklyRevenue',
            'monthlyRevenue',
            'dailyRevenue',
            'totalRevenue',
            'paymentCount',
            'maxDailyRevenue',
            'invoiceSummary'
        ));
    }
}