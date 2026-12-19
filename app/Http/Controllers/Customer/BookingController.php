<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use App\Services\CouponService;
use App\Services\RoomAvailabilityService;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = $request->user()->bookings()
            ->with(['bookingRooms.roomType', 'bookingRooms.room'])
            ->latest()
            ->paginate(8);

        return view('customer.bookings.index', compact('bookings'));
    }

    public function create(Request $request)
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'checkin' => ['required', 'date', 'after_or_equal:today'],
            'checkout' => ['required', 'date', 'after:checkin'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
        ]);

        $roomType = RoomType::with('amenities')->where('is_active', true)
            ->findOrFail($validated['room_type_id']);

        // Kiểm tra sức chứa
        if (
            $validated['adults'] > $roomType->max_adults
            || ($validated['children'] ?? 0) > $roomType->max_children
        ) {
            return redirect()->route('rooms.index', $validated)
                ->withErrors([
                    'room_type_id' => 'Loại phòng này không đủ sức chứa.'
                ]);
        }

        // Kiểm tra số lượng phòng còn có thể đặt
        $availableCount = app(RoomAvailabilityService::class)
            ->availableCount(
                $roomType->id,
                $validated['checkin'],
                $validated['checkout']
            );

        if ($availableCount <= 0) {
            return redirect()->route('rooms.index', $validated)
                ->withErrors([
                    'room_type_id' => 'Loại phòng này đã hết chỗ trong thời gian đã chọn.'
                ]);
        }

        return view('customer.bookings.create', compact(
            'roomType',
            'availableCount',
            'validated'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'checkin' => ['required', 'date', 'after_or_equal:today'],
            'checkout' => ['required', 'date', 'after:checkin'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_phone' => ['required', 'string', 'max:20'],
            'guest_email' => ['required', 'email', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
        ]);

        $booking = DB::transaction(function () use ($request, $validated) {

            $roomType = RoomType::lockForUpdate()
                ->findOrFail($validated['room_type_id']);

            app(CouponService::class)->lockForUse($request->user()->id, $validated['coupon_code'] ?? null);
            if (!$roomType->is_active) {
                throw ValidationException::withMessages(['room_type_id' => 'Loại phòng đã ngừng nhận đặt mới.']);
            }

            // Kiểm tra sức chứa của phòng
            if (
                $validated['adults'] > $roomType->max_adults
                || ($validated['children'] ?? 0) > $roomType->max_children
            ) {
                throw ValidationException::withMessages([
                    'room_type_id' => 'Loại phòng này không đủ sức chứa cho số khách đã chọn.',
                ]);
            }

            // Kiểm tra phòng còn trống
            $availableCount = app(RoomAvailabilityService::class)
                ->availableCount(
                    $roomType->id,
                    $validated['checkin'],
                    $validated['checkout']
                );

            if ($availableCount <= 0) {
                throw ValidationException::withMessages([
                    'room_type_id' => 'Loại phòng này đã hết chỗ. Vui lòng chọn thời gian khác.',
                ]);
            }

            // Tính tiền phòng ban đầu
            $nights = Carbon::parse($validated['checkin'])
                ->diffInDays(Carbon::parse($validated['checkout']));

            $total = $nights * (float) $roomType->base_price;

            // Kiểm tra và tính tiền giảm giá
            $coupon = app(CouponService::class)->calculate(
                $validated['coupon_code'] ?? null,
                $total,
                $request->user()->id
            );

            // Tính tổng tiền sau giảm giá
            $finalTotal = round(
                max(0, $total - $coupon['discount_amount']),
                2
            );

            // Tạo đơn đặt phòng
            $booking = Booking::create([
                'booking_code' => 'BK-' . Str::upper(Str::random(8)),
                'user_id' => $request->user()->id,
                'guest_name' => $validated['guest_name'],
                'guest_phone' => $validated['guest_phone'],
                'guest_email' => $validated['guest_email'],
                'note' => $validated['note'] ?? null,
                'check_in_date' => $validated['checkin'],
                'check_out_date' => $validated['checkout'],
                'num_adults' => $validated['adults'],
                'num_children' => $validated['children'] ?? 0,
                'status' => 'pending',

                'coupon_id' => $coupon['coupon_id'],
                'coupon_code' => $coupon['coupon_code'],
                'discount_amount' => $coupon['discount_amount'],

                'total_amount' => $finalTotal,
            ]);

            // Lưu thông tin phòng được đặt
            $booking->bookingRooms()->create([
                'room_type_id' => $roomType->id,
                'room_id' => null,
                'price_per_night' => $roomType->base_price,
            ]);

            return $booking;
        });

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with(
                'success',
                'Đặt phòng thành công. Mã đặt phòng của bạn là '
                    . $booking->booking_code . '.'
            );
    }

    public function show(Request $request, Booking $booking)
    {
        abort_unless($booking->getAttribute('user_id') === $request->user()->id, 403);
        $booking->load(['bookingRooms.roomType.amenities', 'bookingRooms.room']);

        return view('customer.bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->getAttribute('user_id') === $request->user()->id, Response::HTTP_FORBIDDEN);

        if (! \in_array($booking->getAttribute('status'), ['pending', 'confirmed'], true)) {
            return back()->withErrors(['booking' => 'Đặt phòng này không thể hủy ở trạng thái hiện tại.']);
        }

        if (Carbon::parse($booking->check_in_date)->isPast() && ! Carbon::parse($booking->check_in_date)->isToday()) {
            return back()->withErrors(['booking' => 'Không thể hủy đặt phòng sau khi đã qua ngày nhận phòng.']);
        }

        app(\App\Services\RoomAssignmentService::class)->cancel(
            $booking->id, 'Khách hàng hủy đặt phòng.', $request->user()->id
        );

        return redirect()->route('customer.bookings.show', $booking)
            ->with('success', 'Đặt phòng đã được hủy thành công.');
    }
}
