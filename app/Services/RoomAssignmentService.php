<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RoomAssignmentService
{
    private function requireState(bool $ok, string $message): void
    {
        if (!$ok) {
            throw ValidationException::withMessages(['booking' => $message]);
        }
    }

    private function beforeStay($id, array $states): object
    {
        $booking = DB::table('bookings')->where('id', $id)->lockForUpdate()->first();
        abort_unless($booking, 404);
        $this->requireState(in_array($booking->status, $states, true), 'Trạng thái đơn đã thay đổi. Hãy tải lại trang.');
        $checked = DB::table('booking_rooms as br')->join('stay_records as s', 's.booking_room_id', '=', 'br.id')
            ->where('br.booking_id', $id)->lockForUpdate()->first();
        $this->requireState(!$checked, 'Khách đã nhận phòng, không thể thực hiện thao tác này.');
        return $booking;
    }

    public function confirm($bookingId, $roomIds): void
    {
        Validator::make(['room_ids' => $roomIds], [
            'room_ids' => ['required','array'],
            'room_ids.*' => ['required','integer','distinct','exists:rooms,id'],
        ], ['room_ids.*.distinct' => 'Không thể phân trùng phòng.'])->validate();

        DB::transaction(function () use ($bookingId, $roomIds) {
            $booking = $this->beforeStay($bookingId, ['pending']);
            $this->requireState($booking->check_out_date > today()->toDateString(), 'Đơn đã hết thời gian lưu trú.');
            $rows = DB::table('booking_rooms')->where('booking_id', $bookingId)->lockForUpdate()->get();
            $this->requireState($rows->isNotEmpty() && count($roomIds) === $rows->count(), 'Hãy chọn đủ phòng.');
            DB::table('room_types')->whereIn('id', $rows->pluck('room_type_id'))->orderBy('id')->lockForUpdate()->get();
            DB::table('rooms')->whereIn('id', array_values($roomIds))->orderBy('id')->lockForUpdate()->get();
            foreach ($rows as $row) {
                $this->assign($booking, $row, (int) ($roomIds[$row->id] ?? 0));
            }
            DB::table('bookings')->where('id', $bookingId)->update(['status'=>'confirmed','updated_at'=>now()]);
        }, 3);
    }

    private function assign(object $booking, object $row, int $roomId): void
    {
        $rooms = app(RoomAvailabilityService::class)->availableRooms(
            $row->room_type_id, $booking->check_in_date, $booking->check_out_date, $row->id
        );
        $this->requireState($rooms->contains('id', $roomId), 'Phòng sai loại, trùng lịch hoặc không đủ chỗ cho các đơn đã nhận.');
        DB::table('booking_rooms')->where('id',$row->id)->update(['room_id'=>$roomId,'updated_at'=>now()]);
    }

    public function move($id, int $line, int $roomId): void
    {
        DB::transaction(function () use ($id, $line, $roomId) {
            $booking = $this->beforeStay($id, ['confirmed']);
            $this->requireState($booking->check_out_date > today()->toDateString(), 'Đã hết thời gian lưu trú.');
            $row = DB::table('booking_rooms')->where('booking_id',$id)->where('id',$line)->lockForUpdate()->first();
            $this->requireState($row && $row->room_id != $roomId, 'Chọn phòng khác cho đúng đơn.');
            DB::table('room_types')->where('id',$row->room_type_id)->lockForUpdate()->first();
            DB::table('rooms')->whereIn('id',[$row->room_id,$roomId])->orderBy('id')->lockForUpdate()->get();
            $this->assign($booking, $row, $roomId);
        }, 3);
    }

    public function noShow($id): void
    {
        DB::transaction(function () use ($id) {
            $booking = $this->beforeStay($id, ['confirmed']);
            $this->requireState($booking->check_in_date < today()->toDateString(), 'Chưa qua ngày nhận phòng.');
            DB::table('bookings')->where('id',$id)->update(['status'=>'no_show','updated_at'=>now()]);
        }, 3);
    }

    public function cancel($id, string $reason, ?int $customerId = null): void
    {
        DB::transaction(function () use ($id, $reason, $customerId) {
            $booking = $this->beforeStay($id, ['pending','confirmed']);
            if ($customerId !== null) {
                abort_unless($customerId === (int)$booking->user_id, 403);
                $this->requireState($booking->check_in_date >= today()->toDateString(), 'Đã qua ngày nhận phòng.');
            }
            DB::table('bookings')->where('id',$id)->update([
                'status'=>'cancelled','cancel_reason'=>$reason,'cancelled_at'=>now(),'updated_at'=>now(),
            ]);
        }, 3);
    }
}
