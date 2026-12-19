<?php

namespace App\Http\Controllers;

use App\Services\RoomAssignmentService;
use Illuminate\Http\Request;

class BookingActionController extends Controller
{
    public function move(Request $request, $id, RoomAssignmentService $service)
    {
        $data = $request->validate([
            'booking_room_id' => 'required|integer',
            'room_id' => 'required|integer|exists:rooms,id',
        ]);
        $service->move($id, $data['booking_room_id'], $data['room_id']);
        return back()->with('success', 'Đã đổi phòng và giữ nguyên đơn giá đã đặt.');
    }

    public function noShow($id, RoomAssignmentService $service)
    {
        $service->noShow($id);
        return back()->with('success', 'Đã ghi nhận khách không đến và giải phóng lịch đặt.');
    }
}
