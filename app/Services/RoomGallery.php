<?php

namespace App\Services;

use App\Models\RoomImage;
use App\Models\RoomType;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RoomGallery
{
    // Tất cả ảnh thuộc loại phòng. Phòng vật lý chỉ lưu room_type_id.
    public function sync(RoomType $type, array $data, array $paths): array
    {
        $items = [];
        $removed = [];
        $existing = $type->images()->orderByDesc('is_primary')->orderBy('sort_order')->lockForUpdate()->get();
        $drop = $data['remove_images'] ?? [];
        if (array_diff($drop, $existing->modelKeys())) {
            throw ValidationException::withMessages(['images' => 'Danh sách ảnh đã thay đổi. Vui lòng tải lại trang.']);
        }
        foreach ($existing as $image) {
            if (in_array($image->id, $drop)) {
                $removed[] = $image->path;
                $image->delete();
                continue;
            }
            $items['old-'.$image->id] = $image;
        }
        foreach ($paths as $i => $path) {
            $items['new-'.$i] = $type->images()->make(['path' => $path]);
        }
        if (count($items) > 12) {
            throw ValidationException::withMessages(['images' => 'Mỗi loại phòng được lưu tối đa 12 ảnh.']);
        }
        if (!$items) {
            return $removed;
        }
        $order = $data['image_order'] ?? [];
        uksort($items, fn ($a, $b) => ($order[$a] ?? 999) <=> ($order[$b] ?? 999));
        $key = $data['cover'] ?? '';
        $primary = isset($items[$key]) ? $key : array_key_first($items);
        $rank = 1;
        foreach ($items as $key => $image) {
            $image->is_primary = $key === $primary;
            $image->sort_order = $rank++;
            $image->save();
        }
        return $removed;
    }

    public function cleanup(array $paths): void
    {
        foreach ($paths as $path) {
            if (preg_match('~^room-images/uploads/[A-Za-z0-9]+\.(jpg|jpeg|png|webp)$~i', $path)
                && !RoomImage::where('path', $path)->exists()) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
