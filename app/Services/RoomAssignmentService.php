<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RoomAssignmentService
{
    public function confirm($bookingId, $roomIds): void
    {
        $validated = Validator::make([
            'room_ids' => $roomIds,
        ], [
            'room_ids' => ['required', 'array'],
            'room_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:rooms,id'
            ],
        ], [
            'room_ids.required' => 'Vui lòng chọn phòng cho khách.',
            'room_ids.*.required' => 'Vui lòng chọn đầy đủ phòng.',
            'room_ids.*.distinct' => 'Không thể phân trùng một phòng.',
            'room_ids.*.exists' => 'Phòng được chọn không tồn tại.',
        ])->validate();

        DB::transaction(function () use ($bookingId, $validated) {

            // Kiểm tra đơn đặt phòng
            $booking = DB::table('bookings')
                ->where('id', $bookingId)
                ->lockForUpdate()
                ->first();

            abort_if(!$booking, 404, 'Không tìm thấy đơn đặt phòng.');

            if ($booking->status !== 'pending') {
                throw ValidationException::withMessages([
                    'booking' => 'Chỉ có thể xác nhận đơn đang chờ xử lý.'
                ]);
            }

            // Lấy chi tiết đặt phòng
            $bookingRooms = DB::table('booking_rooms')
                ->where('booking_id', $bookingId)
                ->lockForUpdate()
                ->get();

            $roomIds = $validated['room_ids'];

            if (
                $bookingRooms->isEmpty() ||
                count($roomIds) !== $bookingRooms->count()
            ) {
                throw ValidationException::withMessages([
                    'room_ids' => 'Vui lòng phân đầy đủ phòng cho khách.'
                ]);
            }

            // Khóa các loại phòng liên quan
            DB::table('room_types')
                ->whereIn('id', $bookingRooms->pluck('room_type_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Khóa các phòng được chọn
            DB::table('rooms')
                ->whereIn('id', array_values($roomIds))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $availability = app(RoomAvailabilityService::class);

            foreach ($bookingRooms as $bookingRoom) {

                $roomId = $roomIds[$bookingRoom->id] ?? null;

                // Lấy danh sách phòng phù hợp
                $availableRooms = $availability->availableRooms(
                    $bookingRoom->room_type_id,
                    $booking->check_in_date,
                    $booking->check_out_date,
                    $bookingRoom->id
                );

                // Kiểm tra phòng được chọn
                if (
                    !$roomId ||
                    !$availableRooms->contains('id', (int) $roomId)
                ) {
                    throw ValidationException::withMessages([
                        'room_ids' => 'Phòng không phù hợp hoặc đã có khách đặt.'
                    ]);
                }

                // Phân phòng cho khách
                DB::table('booking_rooms')
                    ->where('id', $bookingRoom->id)
                    ->update([
                        'room_id' => $roomId,
                        'updated_at' => now(),
                    ]);
            }

            // Xác nhận đơn đặt phòng
            DB::table('bookings')
                ->where('id', $bookingId)
                ->update([
                    'status' => 'confirmed',
                    'updated_at' => now(),
                ]);

        }, 3);
    }
}