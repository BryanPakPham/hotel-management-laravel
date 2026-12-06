<?php

namespace Tests\Feature;

use App\Models\RoomImage;
use App\Models\RoomType;
use Database\Seeders\RoomImageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoomImageSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_links_four_images_to_each_room_type_idempotently(): void
    {
        Storage::fake('public');

        $roomType = RoomType::query()->create([
            'name' => 'Superior',
            'slug' => 'superior',
            'base_price' => 850000,
            'max_adults' => 2,
            'max_children' => 1,
            'bed_type' => '1 giường đôi',
            'area' => 28,
        ]);

        $seeder = new RoomImageSeeder;
        $seeder->run();
        $seeder->run();

        $this->assertSame(
            [
                'room-images/superior-1.jpg',
                'room-images/superior-2.jpg',
                'room-images/superior-3.jpg',
                'room-images/superior-4.jpg',
            ],
            RoomImage::query()
                ->where('room_type_id', $roomType->id)
                ->orderBy('sort_order')
                ->pluck('path')
                ->all()
        );

        Storage::disk('public')->assertCount('room-images', 4);
    }
}
