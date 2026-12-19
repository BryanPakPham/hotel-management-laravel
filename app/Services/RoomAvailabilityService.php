<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoomAvailabilityService
{
    // Mỗi phòng chứa các khoảng [ngày nhận, ngày trả). Hai lượt nối tiếp được phép dùng chung phòng.
    private function calendar($type, $ignore = null): array
    {
        $today = today()->toDateString();
        $rooms = DB::table('rooms')->where('room_type_id', $type)
            ->where('status', '!=', 'maintenance')
            ->orderBy('room_number')->get()->keyBy('id');
        $busy = array_fill_keys($rooms->keys()->all(), []);
        $waiting = [];
        $active = [];
        $reservations = DB::table('booking_rooms as br')
            ->join('bookings as b', 'b.id', '=', 'br.booking_id')
            ->leftJoin('stay_records as s', 's.booking_room_id', '=', 'br.id')
            ->where('br.room_type_id', $type)
            ->whereIn('b.status', ['pending', 'confirmed', 'checked_in'])
            ->whereNull('s.actual_check_out')
            ->where(fn ($q) => $q->where('b.check_out_date', '>', $today)->orWhereNotNull('s.actual_check_in'))
            ->when($ignore, fn ($q) => $q->where('br.id', '!=', $ignore))
            ->get(['br.room_id', 'b.check_in_date', 'b.check_out_date', 's.actual_check_in']);
        foreach ($reservations as $row) {
            $slot = [max($today, $row->check_in_date), $row->check_out_date];
            if (!$row->room_id) {
                $waiting[] = $slot;
            } elseif (isset($busy[$row->room_id])) {
                if ($row->actual_check_in) {
                    $active[$row->room_id] = true;
                    if ($slot[1] <= $today) {
                        $slot[1] = today()->addDay()->toDateString();
                    }
                }
                $busy[$row->room_id][] = $slot;
            }
        }
        foreach ($rooms as $id => $room) {
            if ($room->status === 'cleaning') {
                $busy[$id][] = [$today, today()->addDay()->toDateString()];
            } elseif ($room->status === 'occupied' && !isset($active[$id])) {
                // Không có thông tin trả phòng đáng tin cậy.
                unset($busy[$id]);
            }
        }
        return [$rooms, $busy, $waiting];
    }

    private function free(array $calendar, array $slot): bool
    {
        foreach ($calendar as [$start, $end]) {
            if ($start < $slot[1] && $end > $slot[0]) {
                return false;
            }
        }
        return true;
    }

    // Thử phân tạm các đơn chưa có số phòng, không ghi DB. Một đơn phải ở cùng một phòng suốt kỳ.
    private function fits(array $busy, array $waiting): bool
    {
        if (!$waiting) {
            return true;
        }
        $events = [];
        foreach ($waiting as [$from, $to]) {
            $events[$from] = ($events[$from] ?? 0) + 1;
            $events[$to] = ($events[$to] ?? 0) - 1;
        }
        ksort($events);
        $count = 0;
        foreach ($events as $date => $delta) {
            $count += $delta;
            if ($delta <= 0) {
                continue;
            }
            $available = count($busy);
            foreach ($busy as $slots) {
                foreach ($slots as [$a, $b]) {
                    if ($a <= $date && $date < $b) {
                        $available--;
                        break;
                    }
                }
            }
            if ($count > $available) {
                return false;
            }
        }
        sort($waiting);
        return $this->place($busy, $waiting, 0);
    }

    private function place(array &$busy, array &$waiting, int $index): bool
    {
        if (!isset($waiting[$index])) {
            return true;
        }
        $slot = $waiting[$index];
        $seen = [];
        foreach (array_keys($busy) as $id) {
            if (!$this->free($busy[$id], $slot)) {
                continue;
            }
            $key = serialize(array_values(array_filter($busy[$id], fn ($s) => $s[1] > $slot[0])));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $busy[$id][] = $slot;
            if ($this->place($busy, $waiting, $index + 1)) {
                return true;
            }
            array_pop($busy[$id]);
        }
        return false;
    }

    // Chỉ xét các đơn chờ có liên quan trực tiếp hoặc gián tiếp đến khoảng đang tìm.
    private function connected(array $waiting, array $slot): array
    {
        $found = [];
        do {
            $changed = false;
            foreach ($waiting as $i => [$a, $b]) {
                if ($a < $slot[1] && $b > $slot[0]) {
                    $found[] = [$a, $b];
                    unset($waiting[$i]);
                    $slot = [min($a, $slot[0]), max($b, $slot[1])];
                    $changed = true;
                }
            }
        } while ($changed);
        return $found;
    }

    public function availableRooms($roomTypeId, $checkIn, $checkOut, $ignoreBookingRoomId = null)
    {
        $slot = [max(today()->toDateString(), $checkIn), $checkOut];
        if ($slot[0] >= $slot[1]) {
            return collect();
        }
        [$rooms, $busy, $waiting] = $this->calendar($roomTypeId, $ignoreBookingRoomId);
        $waiting = $this->connected($waiting, $slot);
        $options = collect();
        foreach ($busy as $id => $calendar) {
            if ($this->free($calendar, $slot)) {
                $busy[$id][] = $slot;
                if ($this->fits($busy, $waiting)) {
                    $options->push($rooms[$id]);
                }
                array_pop($busy[$id]);
            }
        }
        return $options;
    }

    public function availableCount($roomTypeId, $checkIn, $checkOut)
    {
        $slot = [max(today()->toDateString(), $checkIn), $checkOut];
        if ($slot[0] >= $slot[1]) {
            return 0;
        }
        [, $busy, $waiting] = $this->calendar($roomTypeId);
        $waiting = $this->connected($waiting, $slot);
        $low = 0;
        $high = count(array_filter($busy, fn ($calendar) => $this->free($calendar, $slot)));
        while ($low < $high) {
            $n = intdiv($high + $low + 1, 2);
            if ($this->fits($busy, array_merge($waiting, array_fill(0, $n, $slot)))) {
                $low = $n;
            } else {
                $high = $n - 1;
            }
        }
        return $low;
    }

    public function checkCapacity($type): void
    {
        [, $busy, $waiting] = $this->calendar($type);
        if (!$this->fits($busy, $waiting)) {
            throw ValidationException::withMessages(['room' => 'Thay đổi này làm thiếu phòng cho đơn chưa phân. Vui lòng kiểm tra lịch đặt.']);
        }
    }
}
