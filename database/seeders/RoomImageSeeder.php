<?php

namespace Database\Seeders;

use App\Models\RoomImage;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

class RoomImageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoomType::query()->get() as $roomType) {
            foreach (range(1, 4) as $imageNumber) {
                RoomImage::updateOrCreate(
                    [
                        'room_type_id' => $roomType->id,
                        'path' => 'room-images/'.$roomType->slug.'-'.$imageNumber.'.jpg',
                    ],
                    [
                        'is_primary' => $imageNumber === 1,
                        'sort_order' => $imageNumber,
                    ]
                );
            }
        }
    }
}
