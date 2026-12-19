<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class StayController extends Controller
{
    public function index()
    {
        
        $datPhong = DB::table('bookings')
            ->join('booking_rooms', 'bookings.id', '=', 'booking_rooms.booking_id')
            ->join('room_types', 'booking_rooms.room_type_id', '=', 'room_types.id')
            ->leftJoin('rooms', 'booking_rooms.room_id', '=', 'rooms.id')
            ->leftJoin('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('stay_records', 'booking_rooms.id', '=', 'stay_records.booking_room_id')
            ->select(
                'bookings.id as booking_id',
                'bookings.booking_code',
                'bookings.guest_name',
                'bookings.guest_phone',
                'users.name as tenTaiKhoan',
                'bookings.check_in_date',
                'bookings.check_out_date',
                'bookings.status as booking_status',
                'booking_rooms.id as booking_room_id',
                'booking_rooms.room_id',
                'booking_rooms.room_type_id',
                'room_types.name as room_type_name',
                'rooms.room_number',
                'rooms.status as room_status',
                'stay_records.id as stay_id',
                'stay_records.actual_check_out'
            )
            ->whereIn('bookings.status', ['confirmed', 'checked_in'])
            ->orderBy('bookings.check_in_date')
            ->get();

        $cleaning = DB::table('rooms')->where('status','cleaning')->orderBy('room_number')->get();
        return view(
            'receptionist.stays.index',
            compact('datPhong','cleaning')
        );
    }

    public function cleaned($id)
    {
        DB::transaction(function () use ($id) {
            $room = DB::table('rooms')->where('id',$id)->lockForUpdate()->first();
            abort_unless($room, 404);
            $inUse = DB::table('booking_rooms as br')->join('stay_records as s','s.booking_room_id','=','br.id')
                ->where('br.room_id',$id)->whereNull('s.actual_check_out')->exists();
            if ($room->status !== 'cleaning' || $inUse) {
                throw ValidationException::withMessages(['room'=>'Phòng không còn chờ dọn hoặc vẫn đang có khách.']);
            }
            DB::table('rooms')->where('id',$id)->update(['status'=>'available','updated_at'=>now()]);
        }, 3);
        return back()->with('success','Đã xác nhận dọn xong. Phòng sẵn sàng nhận khách.');
    }

    // Nhận phòng theo số phòng đã được phân khi xác nhận đơn.
    public function checkIn($bookingRoomId)
    {
        $nhanVienId = auth()->id();

        if (!$nhanVienId) {
            return back()->with('error', 'Vui lòng đăng nhập trước khi nhận phòng.');
        }

        try {
            DB::transaction(function () use ($bookingRoomId, $nhanVienId) {
                $chiTietDatPhong = DB::table('booking_rooms')
                    ->join('bookings', 'booking_rooms.booking_id', '=', 'bookings.id')
                    ->where('booking_rooms.id', $bookingRoomId)
                    ->select(
                        'booking_rooms.*',
                        'bookings.status as booking_status',
                        'bookings.check_in_date',
                        'bookings.check_out_date'
                    )
                    ->lockForUpdate()
                    ->first();

                if (!$chiTietDatPhong) {
                    throw ValidationException::withMessages([
                        'booking' => 'Không tìm thấy chi tiết đặt phòng.'
                    ]);
                }

                if (!in_array($chiTietDatPhong->booking_status, ['confirmed', 'checked_in'], true)) {
                    throw ValidationException::withMessages([
                        'booking' => 'Đơn đặt phòng chưa đủ điều kiện nhận phòng.'
                    ]);
                }

                if (!$chiTietDatPhong->room_id) {
                    throw ValidationException::withMessages([
                        'room' => 'Đơn chưa được phân phòng. Vui lòng xử lý phân phòng trước.'
                    ]);
                }

                $today = today()->toDateString();

                if ($today < $chiTietDatPhong->check_in_date || $today >= $chiTietDatPhong->check_out_date) {
                    throw ValidationException::withMessages([
                        'booking' => 'Chỉ được nhận phòng trong khoảng ngày lưu trú đã đặt.'
                    ]);
                }

                if (DB::table('stay_records')->where('booking_room_id', $bookingRoomId)->exists()) {
                    throw ValidationException::withMessages([
                        'booking' => 'Chi tiết đặt phòng này đã được làm thủ tục nhận phòng.'
                    ]);
                }

                // Không lấy room_id từ request và không ghi đè phòng đã phân.
                $roomId = $chiTietDatPhong->room_id;
                $phong = DB::table('rooms')->where('id', $roomId)->lockForUpdate()->first();

                if (!$phong || $phong->room_type_id != $chiTietDatPhong->room_type_id) {
                    throw ValidationException::withMessages([
                        'room' => 'Phòng đã phân không tồn tại hoặc không đúng loại phòng.'
                    ]);
                }

                if ($phong->status !== 'available') {
                    throw ValidationException::withMessages([
                        'room' => 'Phòng đã phân chưa sẵn sàng để nhận khách.'
                    ]);
                }

                $dangLuuTru = DB::table('stay_records')
                    ->join('booking_rooms', 'stay_records.booking_room_id', '=', 'booking_rooms.id')
                    ->where('booking_rooms.room_id', $roomId)
                    ->whereNull('stay_records.actual_check_out')
                    ->exists();

                if ($dangLuuTru) {
                    throw ValidationException::withMessages([
                        'room' => 'Phòng này vẫn đang có khách lưu trú.'
                    ]);
                }

                DB::table('stay_records')->insert([
                    'booking_room_id' => $bookingRoomId,
                    'checked_in_by' => $nhanVienId,
                    'actual_check_in' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('rooms')->where('id', $roomId)->update([
                    'status' => 'occupied',
                    'updated_at' => now(),
                ]);

                $soPhongChuaNhan = DB::table('booking_rooms')
                    ->leftJoin('stay_records', 'booking_rooms.id', '=', 'stay_records.booking_room_id')
                    ->where('booking_rooms.booking_id', $chiTietDatPhong->booking_id)
                    ->whereNull('stay_records.id')
                    ->count();

                if ($soPhongChuaNhan == 0) {
                    DB::table('bookings')->where('id', $chiTietDatPhong->booking_id)->update([
                        'status' => 'checked_in',
                        'updated_at' => now(),
                    ]);
                }
            }, 3);

            return back()->with('success', 'Nhận phòng thành công.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        } catch (\Exception $e) {
            report($e);
            return back()->with('error', 'Không thể nhận phòng. Vui lòng thử lại.');
        }
    }

    // Tra phong
    public function checkOut($stayId)
    {
        $nhanVienId = auth()->id();

        if (!$nhanVienId) {
            return back()->with(
                'error',
                'Vui lòng đăng nhập trước khi trả phòng.'
            );
        }

        try {
            DB::transaction(function () use (
                $stayId,
                $nhanVienId
            ) {
                $luuTru = DB::table('stay_records')
                    ->join(
                        'booking_rooms',
                        'stay_records.booking_room_id',
                        '=',
                        'booking_rooms.id'
                    )
                    ->where('stay_records.id', $stayId)
                    ->select(
                        'stay_records.*',
                        'booking_rooms.booking_id',
                        'booking_rooms.room_id'
                    )
                    ->lockForUpdate()
                    ->first();

                if (!$luuTru) {
                    throw new \Exception(
                        'Không tìm thấy thông tin lưu trú.'
                    );
                }

                if ($luuTru->actual_check_out != null) {
                    throw new \Exception(
                        'Phòng này đã được trả trước đó.'
                    );
                }

                DB::table('stay_records')
                    ->where('id', $stayId)
                    ->update([
                        'checked_out_by' => $nhanVienId,
                        'actual_check_out' => now(),
                        'updated_at' => now()
                    ]);

                DB::table('rooms')
                    ->where('id', $luuTru->room_id)
                    ->update([
                        'status' => 'cleaning',
                        'updated_at' => now()
                    ]);

                $soPhongChuaTra = DB::table('booking_rooms')
                    ->leftJoin(
                        'stay_records',
                        'booking_rooms.id',
                        '=',
                        'stay_records.booking_room_id'
                    )
                    ->where(
                        'booking_rooms.booking_id',
                        $luuTru->booking_id
                    )
                    ->whereNull('stay_records.actual_check_out')
                    ->count();

                if ($soPhongChuaTra == 0) {
                    DB::table('bookings')
                        ->where('id', $luuTru->booking_id)
                        ->update([
                            'status' => 'checked_out',
                            'updated_at' => now()
                        ]);
                }
            });

            return back()->with(
                'success',
                'Trả phòng thành công. Phòng đang chờ dọn dẹp.'
            );
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
