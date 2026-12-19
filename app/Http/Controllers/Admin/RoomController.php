<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use App\Services\RoomAvailabilityService;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('rooms')
            ->join('room_types', 'rooms.room_type_id', '=', 'room_types.id')
            ->select(
                'rooms.id',
                'rooms.room_type_id',
                'rooms.room_number',
                'rooms.floor',
                'rooms.status',
                'rooms.note',
                'room_types.name as room_type_name',
                'room_types.base_price'
            );

        // Tìm kiếm theo số phòng
        if ($request->filled('keyword')) {
            $query->where(
                'rooms.room_number',
                'like',
                '%' . $request->keyword . '%'
            );
        }

        // Lọc theo trạng thái phòng
        if ($request->filled('status')) {
            $query->where('rooms.status', $request->status);
        }

        $rooms = $query
            ->orderBy('rooms.room_number')
            ->paginate(10)
            ->withQueryString();

        $totalRooms = DB::table('rooms')->count();

        $availableRooms = DB::table('rooms')
            ->where('status', 'available')
            ->count();

        $occupiedRooms = DB::table('rooms')
            ->where('status', 'occupied')
            ->count();

        $otherRooms = DB::table('rooms')
            ->whereIn('status', ['cleaning', 'maintenance'])
            ->count();

        $covers = RoomType::whereIn('id', $rooms->pluck('room_type_id'))
            ->with(['images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order')])
            ->get()->mapWithKeys(fn ($type) => [$type->id => $type->images->first()?->url]);

        return view('admin.rooms.index', compact(
            'covers',
            'rooms',
            'totalRooms',
            'availableRooms',
            'occupiedRooms',
            'otherRooms'
        ));
    }

    public function create()
    {
        $roomTypes = RoomType::with(['images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order'), 'amenities'])
            ->orderBy('name')
            ->get();

        return view('admin.rooms.create', compact('roomTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_number' => [
                'required',
                'string',
                'max:10',
                'unique:rooms,room_number',
            ],
            'room_type_id' => [
                'required',
                'integer',
                'exists:room_types,id',
            ],
            'floor' => ['required', 'integer', 'min:0', 'max:255'],
            'status' => [
                'required',
                'in:available,cleaning,maintenance',
            ],
            'note' => ['nullable', 'string','max:255'],
        ], [
            'room_number.required' => 'Vui lòng nhập số phòng.',
            'room_number.unique' => 'Số phòng này đã tồn tại.',
            'room_type_id.required' => 'Vui lòng chọn loại phòng.',
            'room_type_id.exists' => 'Loại phòng được chọn không hợp lệ.',
            'floor.required' => 'Vui lòng nhập tầng.',
            'status.required' => 'Vui lòng chọn trạng thái phòng.',
        ]);

        DB::table('rooms')->insert([
            ...$validated,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', 'Thêm phòng thành công.');
    }

    public function edit(string $id)
    {
        $room = DB::table('rooms')->where('id', $id)->first();

        if (!$room) {
            abort(404);
        }

        $roomTypes = RoomType::with(['images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order'), 'amenities'])
            ->orderBy('name')
            ->get();

        return view('admin.rooms.edit', compact('room', 'roomTypes'));
    }

    public function update(Request $request, string $id)
    {
        $room = DB::table('rooms')->where('id', $id)->first();

        if (!$room) {
            abort(404);
        }

        $validated = $request->validate([
            'room_number' => [
                'required',
                'string',
                'max:10',
                'unique:rooms,room_number,' . $id . ',id',
            ],
            'room_type_id' => [
                'required',
                'integer',
                'exists:room_types,id',
            ],
            'floor' => ['required', 'integer', 'min:0', 'max:255'],
            'status' => [
                'required',
                'in:available,occupied,cleaning,maintenance',
            ],
            'note' => ['nullable', 'string','max:255'],
        ], [
            'room_number.required' => 'Vui lòng nhập số phòng.',
            'room_number.unique' => 'Số phòng này đã được sử dụng.',
            'room_type_id.required' => 'Vui lòng chọn loại phòng.',
            'room_type_id.exists' => 'Loại phòng được chọn không hợp lệ.',
            'floor.required' => 'Vui lòng nhập tầng.',
            'status.required' => 'Vui lòng chọn trạng thái phòng.',
        ]);

        DB::transaction(function () use ($room, $validated, $id) {
            DB::table('room_types')->whereIn('id', [$room->room_type_id, $validated['room_type_id']])
                ->orderBy('id')->lockForUpdate()->get();
            $current = DB::table('rooms')->where('id', $id)->lockForUpdate()->first();
            abort_unless($current, 404);
            $changeType = $current->room_type_id != $validated['room_type_id'];
            $changeStatus = $current->status !== $validated['status'];
            if ($current->room_type_id != $room->room_type_id) {
                throw ValidationException::withMessages(['room' => 'Dữ liệu đã thay đổi. Hãy tải lại trang.']);
            }
            if ($changeStatus && ($validated['status'] === 'occupied' || $current->status === 'occupied')) {
                throw ValidationException::withMessages(['status' => 'Chỉ nghiệp vụ nhận và trả phòng được thay đổi trạng thái có khách.']);
            }
            $assigned = DB::table('booking_rooms as br')->join('bookings as b','b.id','=','br.booking_id')
                ->leftJoin('stay_records as s','s.booking_room_id','=','br.id')->where('br.room_id', $id)
                ->whereNull('s.actual_check_out')
                ->where(fn ($q) => $q->whereNotNull('s.actual_check_in')->orWhere(fn ($q) =>
                    $q->whereIn('b.status', ['pending','confirmed','checked_in'])->where('b.check_out_date','>',today()->toDateString())));
            $inUse = (clone $assigned)->whereNotNull('s.actual_check_in')->exists() || $current->status === 'occupied';
            if ($inUse && ($changeType || $changeStatus || $current->room_number !== $validated['room_number'])) {
                throw ValidationException::withMessages(['room' => 'Phòng đang có khách, chỉ có thể sửa thông tin phụ.']);
            }
            if (($changeType || $current->room_number !== $validated['room_number'] || ($changeStatus && $validated['status'] === 'maintenance')) && $assigned->exists()) {
                throw ValidationException::withMessages(['room' => 'Phòng đã có đơn. Hãy đổi phòng cho khách trước.']);
            }
            if ($changeStatus && $validated['status'] === 'cleaning' && $assigned->where('b.check_in_date','<=',today()->toDateString())->exists()) {
                throw ValidationException::withMessages(['room' => 'Có đơn cần nhận phòng hôm nay.']);
            }
            DB::table('rooms')->where('id', $id)->update([...$validated,'updated_at'=>now()]);
            if ($changeType || ($changeStatus && $validated['status'] !== 'available')) {
                app(RoomAvailabilityService::class)->checkCapacity($current->room_type_id);
            }
        }, 3);

        return redirect()->route('admin.rooms.index')->with('success', 'Đã cập nhật phòng.');
    }

    public function destroy(string $id)
    {
        $typeId = DB::table('rooms')->where('id', $id)->value('room_type_id');
        abort_unless($typeId, 404);
        try {
            DB::transaction(function () use ($typeId, $id) {
                RoomType::lockForUpdate()->findOrFail($typeId);
                $room = DB::table('rooms')->where('id', $id)->lockForUpdate()->first();
                abort_unless($room, 404);
                if ($room->room_type_id != $typeId || $room->status === 'occupied'
                    || DB::table('booking_rooms')->where('room_id', $id)->exists()) {
                    throw ValidationException::withMessages(['room' => 'Không thể xóa phòng đã thay đổi, đang có khách hoặc có lịch sử đặt.']);
                }
                DB::table('rooms')->where('id', $id)->delete();
                app(RoomAvailabilityService::class)->checkCapacity($typeId);
            }, 3);
        } catch (ValidationException $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('admin.rooms.index')->with('success','Đã xóa phòng.');
    }
}
