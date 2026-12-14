<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RoomAvailabilityService
{
    // Danh sách phòng phù hợp còn trống
    public function availableRooms(
        $roomTypeId,
        $checkIn,
        $checkOut,
        $ignoreBookingRoomId = null
    ) {
        return DB::table('rooms')
            ->where('rooms.room_type_id', $roomTypeId)
            ->where('rooms.status', 'available')

            ->whereNotExists(function ($query) use (
                $checkIn,
                $checkOut,
                $ignoreBookingRoomId
            ) {
                $query->select(DB::raw(1))
                    ->from('booking_rooms')
                    ->join(
                        'bookings',
                        'booking_rooms.booking_id',
                        '=',
                        'bookings.id'
                    )
                    ->whereColumn(
                        'booking_rooms.room_id',
                        'rooms.id'
                    )
                    ->whereIn('bookings.status', [
                        'pending',
                        'confirmed',
                        'checked_in'
                    ])
                    ->whereDate(
                        'bookings.check_in_date',
                        '<',
                        $checkOut
                    )
                    ->whereDate(
                        'bookings.check_out_date',
                        '>',
                        $checkIn
                    );

                if ($ignoreBookingRoomId !== null) {
                    $query->where(
                        'booking_rooms.id',
                        '!=',
                        $ignoreBookingRoomId
                    );
                }
            })
            ->orderBy('rooms.room_number')
            ->get();
    }

    // Số lượng phòng khách còn có thể đặt
    public function availableCount(
        $roomTypeId,
        $checkIn,
        $checkOut
    ) {
        $available = $this->availableRooms(
            $roomTypeId,
            $checkIn,
            $checkOut
        )->count();

        // Những đơn đã đặt loại phòng nhưng chưa phân phòng
        $unassigned = DB::table('booking_rooms')
            ->join(
                'bookings',
                'booking_rooms.booking_id',
                '=',
                'bookings.id'
            )
            ->where(
                'booking_rooms.room_type_id',
                $roomTypeId
            )
            ->whereNull('booking_rooms.room_id')
            ->whereIn('bookings.status', [
                'pending',
                'confirmed',
                'checked_in'
            ])
            ->whereDate(
                'bookings.check_in_date',
                '<',
                $checkOut
            )
            ->whereDate(
                'bookings.check_out_date',
                '>',
                $checkIn
            )
            ->count();

        return max(0, $available - $unassigned);
    }
}