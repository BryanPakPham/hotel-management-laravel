<?php

namespace Database\Seeders;

use App\Models\RoomImage;
use App\Models\RoomType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class RoomImageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoomType::query()->get() as $roomType) {
            foreach (range(1, 4) as $imageNumber) {
                $path = 'room-images/'.$roomType->slug.'-'.$imageNumber.'.jpg';
                $sourcePath = database_path('seeders/assets/'.$path);

                if (! is_file($sourcePath)) {
                    throw new RuntimeException("Seed image not found: {$sourcePath}");
                }

                $contents = file_get_contents($sourcePath);

                if ($contents === false || ! Storage::disk('public')->put($path, $contents)) {
                    throw new RuntimeException("Unable to copy seed image: {$sourcePath}");
                }

                RoomImage::updateOrCreate(
                    [
                        'room_type_id' => $roomType->id,
                        'path' => $path,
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
