<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\CouponService;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    public function index()
    {
        $invoices = DB::table('invoices')
            ->join('bookings', 'invoices.booking_id', '=', 'bookings.id')
            ->leftJoin('users', 'invoices.issued_by', '=', 'users.id')
            ->select(
                'invoices.*',
                'bookings.booking_code',
                'bookings.guest_name',
                'bookings.guest_phone',
                'users.name as issuer_name'
            )
            ->orderByDesc('invoices.issued_at')
            ->get();

        $invoices = $invoices->map(function ($invoice) {
            $invoice->paid_amount = DB::table('payments')
                ->where('invoice_id', $invoice->id)
                ->where('status', 'success')
                ->sum('amount');

            $invoice->remaining_amount = max(
                0,
                (float) $invoice->total_amount
                - (float) $invoice->paid_amount
            );

            return $invoice;
        });

        // Cac booking da tra phong va chua co hoa don
        $bookings = DB::table('bookings')
            ->where('bookings.status', 'checked_out')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('invoices')
                    ->whereColumn(
                        'invoices.booking_id',
                        'bookings.id'
                    );
            })
            ->select(
                'bookings.id',
                'bookings.booking_code',
                'bookings.guest_name',
                'bookings.guest_phone',
                'bookings.coupon_id',
                'bookings.coupon_code',
                'bookings.discount_amount'
            )
            ->orderByDesc('bookings.id')
            ->get();

        return view(
            'receptionist.invoices.index',
            compact('invoices', 'bookings')
        );
    }

    /**
     * Lap hoa don cho booking da checkout.
     */
    public function store(Request $request)
    {
        $request->validate([
            'booking_id' => [
                'required',
                'integer',
                'exists:bookings,id',
            ],
            'coupon_code' => ['nullable', 'string', 'max:40'],
        ]);

        $nhanVienId = auth()->id();

        if (!$nhanVienId) {
            return back()->with(
                'error',
                'Vui lòng đăng nhập bằng tài khoản lễ tân.'
            );
        }

        try {
            $invoiceId = DB::transaction(function () use (
                $request,
                $nhanVienId
            ) {
                $booking = DB::table('bookings')
                    ->where('id', $request->booking_id)
                    ->lockForUpdate()
                    ->first();

                if (!$booking || $booking->status !== 'checked_out') {
                    throw new \RuntimeException(
                        'Chỉ có thể lập hóa đơn cho booking đã trả phòng.'
                    );
                }

                if (!$booking->coupon_id && !$booking->coupon_code && $request->filled('coupon_code')) {
                    app(CouponService::class)->lockForUse($booking->user_id, $request->input('coupon_code'));
                }
                $daCoHoaDon = DB::table('invoices')
                    ->where('booking_id', $booking->id)
                    ->exists();

                if ($daCoHoaDon) {
                    throw new \RuntimeException(
                        'Booking này đã có hóa đơn.'
                    );
                }

                $bookingRooms = DB::table('booking_rooms')
                    ->where('booking_id', $booking->id)
                    ->get();

                if ($bookingRooms->isEmpty()) {
                    throw new \RuntimeException(
                        'Booking không có phòng nào.'
                    );
                }

                $roomCharge = 0;

                foreach ($bookingRooms as $bookingRoom) {
                    $stay = DB::table('stay_records')
                        ->where(
                            'booking_room_id',
                            $bookingRoom->id
                        )
                        ->first();

                    if (
                        !$stay ||
                        !$stay->actual_check_in ||
                        !$stay->actual_check_out
                    ) {
                        throw new \RuntimeException(
                            'Tất cả phòng phải check-out trước khi lập hóa đơn.'
                        );
                    }

                    $checkIn = \Carbon\Carbon::parse(
                        $stay->actual_check_in
                    )->startOfDay();

                    $checkOut = \Carbon\Carbon::parse(
                        $stay->actual_check_out
                    )->startOfDay();

                    if ($checkOut->lt($checkIn)) {
                        throw new \RuntimeException(
                            'Thời gian check-out không hợp lệ.'
                        );
                    }

                    // Toi thieu tinh 1 dem cho moi phong.
                    $soDem = max(
                        1,
                        (int) $checkIn->diffInDays($checkOut)
                    );

                    $roomCharge +=
                        $soDem * (float) $bookingRoom->price_per_night;
                }

                $serviceCharge = DB::table('booking_services')
                    ->join(
                        'stay_records',
                        'booking_services.stay_record_id',
                        '=',
                        'stay_records.id'
                    )
                    ->join(
                        'booking_rooms',
                        'stay_records.booking_room_id',
                        '=',
                        'booking_rooms.id'
                    )
                    ->where(
                        'booking_rooms.booking_id',
                        $booking->id
                    )
                    ->sum('booking_services.total_price');

                $roomCharge = round($roomCharge, 2);
                $serviceCharge = round((float) $serviceCharge, 2);
                $enteredCode = strtoupper(
                    trim($request->input('coupon_code') ?? '')
                );

                // Kế thừa mã giảm giá đã áp dụng khi đặt phòng.
                if ($booking->coupon_id || $booking->coupon_code) {
                    if (
                        $enteredCode !== '' &&
                        $enteredCode !== $booking->coupon_code
                    ) {
                        throw ValidationException::withMessages([
                            'coupon_code' => 'Khách hàng đã sử dụng mã giảm giá '
                                . $booking->coupon_code
                                . '. Không thể áp dụng thêm mã khác.',
                        ]);
                    }

                    $couponId = $booking->coupon_id;
                    $couponCode = $booking->coupon_code;
                    $discount = round(
                        max(0, min((float) $booking->discount_amount, $roomCharge)),
                        2
                    );
                } else {
                    // Lễ tân có thể nhập mã nếu khách chưa sử dụng mã.
                    $coupon = app(CouponService::class)->calculate(
                        $enteredCode,
                        $roomCharge,
                        $booking->user_id,
                        $booking->id
                    );

                    $couponId = $coupon['coupon_id'];
                    $couponCode = $coupon['coupon_code'];
                    $discount = $coupon['discount_amount'];
                }

                $tax = 0;

                $totalAmount = max(
                    0,
                    round(
                        $roomCharge + $serviceCharge - $discount + $tax,
                        2
                    )
                );

                do {
                    $invoiceNumber = 'HD'
                        . now()->format('YmdHis')
                        . strtoupper(Str::random(4));
                } while (
                    DB::table('invoices')
                        ->where('invoice_number', $invoiceNumber)
                        ->exists()
                );

                return DB::table('invoices')->insertGetId([
                    'invoice_number' => $invoiceNumber,
                    'booking_id' => $booking->id,
                    'issued_by' => $nhanVienId,
                    'room_charge' => $roomCharge,
                    'service_charge' => $serviceCharge,
                    'coupon_id' => $couponId,
                    'coupon_code' => $couponCode,
                    'discount' => $discount,
                    'tax' => $tax,
                    'total_amount' => $totalAmount,
                    'status' => $totalAmount == 0 ? 'paid' : 'unpaid',
                    'issued_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            return redirect()
                ->route('receptionist.invoices.show', $invoiceId)
                ->with('success', 'Lập hóa đơn thành công.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with(
                'error',
                get_class($e) === \RuntimeException::class
                    ? $e->getMessage()
                    : 'Không thể lập hóa đơn. Vui lòng kiểm tra dữ liệu.'
            );
        }
    }

    /**
     * Chi tiet hoa don.
     */
    public function show($id)
    {
        $invoice = DB::table('invoices')
            ->join('bookings', 'invoices.booking_id', '=', 'bookings.id')
            ->leftJoin('users', 'invoices.issued_by', '=', 'users.id')
            ->where('invoices.id', $id)
            ->select(
                'invoices.*',
                'bookings.booking_code',
                'bookings.guest_name',
                'bookings.guest_phone',
                'users.name as issuer_name'
            )
            ->first();

        abort_if(!$invoice, 404, 'Không tìm thấy hóa đơn.');

        $invoice->paid_amount = DB::table('payments')
            ->where('invoice_id', $invoice->id)
            ->where('status', 'success')
            ->sum('amount');

        $invoice->remaining_amount = max(
            0,
            (float) $invoice->total_amount
            - (float) $invoice->paid_amount
        );

        $rooms = DB::table('booking_rooms')
            ->join(
                'rooms',
                'booking_rooms.room_id',
                '=',
                'rooms.id'
            )
            ->leftJoin(
                'stay_records',
                'booking_rooms.id',
                '=',
                'stay_records.booking_room_id'
            )
            ->where('booking_rooms.booking_id', $invoice->booking_id)
            ->select(
                'booking_rooms.id',
                'booking_rooms.price_per_night',
                'rooms.room_number',
                'stay_records.actual_check_in',
                'stay_records.actual_check_out'
            )
            ->get()
            ->map(function ($room) {
                $room->nights = 0;
                $room->subtotal = 0;

                if (
                    $room->actual_check_in &&
                    $room->actual_check_out
                ) {
                    $start = \Carbon\Carbon::parse(
                        $room->actual_check_in
                    )->startOfDay();

                    $end = \Carbon\Carbon::parse(
                        $room->actual_check_out
                    )->startOfDay();

                    $room->nights = max(
                        1,
                        (int) $start->diffInDays($end)
                    );

                    $room->subtotal = round(
                        $room->nights * (float) $room->price_per_night,
                        2
                    );
                }

                return $room;
            });

        $services = DB::table('booking_services')
            ->join(
                'services',
                'booking_services.service_id',
                '=',
                'services.id'
            )
            ->join(
                'stay_records',
                'booking_services.stay_record_id',
                '=',
                'stay_records.id'
            )
            ->join(
                'booking_rooms',
                'stay_records.booking_room_id',
                '=',
                'booking_rooms.id'
            )
            ->leftJoin(
                'rooms',
                'booking_rooms.room_id',
                '=',
                'rooms.id'
            )
            ->where('booking_rooms.booking_id', $invoice->booking_id)
            ->select(
                'booking_services.*',
                'services.name as service_name',
                'services.unit',
                'rooms.room_number'
            )
            ->orderBy('booking_services.used_at')
            ->get();

        $payments = DB::table('payments')
            ->leftJoin('users', 'payments.received_by', '=', 'users.id')
            ->where('payments.invoice_id', $invoice->id)
            ->select(
                'payments.*',
                'users.name as receiver_name'
            )
            ->orderByDesc('payments.paid_at')
            ->get();

        return view(
            'receptionist.invoices.show',
            compact('invoice', 'rooms', 'services', 'payments')
        );
    }

    /**
     * Ghi nhan mot khoan thanh toan thanh cong.
     */
    public function storePayment(Request $request, $id)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => [
                'required',
                \Illuminate\Validation\Rule::in([
                    'cash',
                    'bank_transfer',
                    'card',
                    'vnpay',
                    'momo',
                ]),
            ],
            'transaction_ref' => 'nullable|string|max:100',
        ]);

        $nhanVienId = auth()->id();

        if (!$nhanVienId) {
            return back()->with(
                'error',
                'Vui lòng đăng nhập trước khi ghi nhận thanh toán.'
            );
        }

        try {
            DB::transaction(function () use (
                $validated,
                $id,
                $nhanVienId
            ) {
                $invoice = DB::table('invoices')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$invoice) {
                    throw new \RuntimeException(
                        'Không tìm thấy hóa đơn.'
                    );
                }

                if ($invoice->status === 'refunded') {
                    throw new \RuntimeException(
                        'Hóa đơn đã hoàn tiền, không thể thanh toán.'
                    );
                }

                $paidAmount = (float) DB::table('payments')
                    ->where('invoice_id', $invoice->id)
                    ->where('status', 'success')
                    ->sum('amount');

                $remaining = round(
                    (float) $invoice->total_amount - $paidAmount,
                    2
                );

                $amount = round((float) $validated['amount'], 2);

                if ($remaining <= 0) {
                    throw new \RuntimeException(
                        'Hóa đơn đã được thanh toán đủ.'
                    );
                }

                if ($amount > $remaining) {
                    throw new \RuntimeException(
                        'Số tiền thanh toán vượt quá số tiền còn nợ.'
                    );
                }

                DB::table('payments')->insert([
                    'invoice_id' => $invoice->id,
                    'received_by' => $nhanVienId,
                    'amount' => $amount,
                    'method' => $validated['method'],
                    'transaction_ref' =>
                        $validated['transaction_ref'] ?? null,
                    'status' => 'success',
                    'paid_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $newPaidAmount = round($paidAmount + $amount, 2);

                $newStatus = $newPaidAmount >= (float) $invoice->total_amount
                    ? 'paid'
                    : 'partial';

                DB::table('invoices')
                    ->where('id', $invoice->id)
                    ->update([
                        'status' => $newStatus,
                        'updated_at' => now(),
                    ]);
            });

            return redirect()
                ->route('receptionist.invoices.show', $id)
                ->with('success', 'Ghi nhận thanh toán thành công.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with(
                'error',
                $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'Không thể ghi nhận thanh toán. Vui lòng thử lại.'
            );
        }
    }
}
