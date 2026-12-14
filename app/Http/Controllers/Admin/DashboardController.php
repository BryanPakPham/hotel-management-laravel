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

        return view('admin.dashboard', compact(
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