<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        User::updateOrCreate(['email' => 'customer@example.com'], [
            'name' => 'Khách hàng mẫu',
            'phone' => '0901234567',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $amenities = collect([
            ['name' => 'Wi-Fi miễn phí', 'icon' => 'bi bi-wifi'],
            ['name' => 'Điều hòa', 'icon' => 'bi bi-snow'],
            ['name' => 'Bữa sáng', 'icon' => 'bi bi-cup-hot'],
            ['name' => 'TV thông minh', 'icon' => 'bi bi-tv'],
            ['name' => 'Minibar', 'icon' => 'bi bi-cup-straw'],
            ['name' => 'Ban công riêng', 'icon' => 'bi bi-door-open'],
        ])->mapWithKeys(function (array $amenity) {
            $model = Amenity::updateOrCreate(['name' => $amenity['name']], $amenity);

            return [$model->name => $model];
        });

        $roomTypes = [
            [
                'name' => 'Standard',
                'description' => 'Phòng tiêu chuẩn gọn gàng, đầy đủ tiện nghi cơ bản, phù hợp khách đi công tác hoặc đi một mình.',
                'base_price' => 600000,
                'max_adults' => 2,
                'max_children' => 1,
                'bed_type' => '1 giường đôi',
                'area' => 22,
                'amenities' => ['Wi-Fi miễn phí', 'Điều hòa'],
                'rooms' => ['101', '102'],
            ],
            [
                'name' => 'Superior',
                'description' => 'Phòng rộng rãi và thoải mái hơn, phù hợp cho các chuyến nghỉ dưỡng ngắn ngày.',
                'base_price' => 850000,
                'max_adults' => 2,
                'max_children' => 1,
                'bed_type' => '1 giường đôi hoặc 2 giường đơn',
                'area' => 28,
                'amenities' => ['Wi-Fi miễn phí', 'Điều hòa', 'Bữa sáng'],
                'rooms' => ['201', '202'],
            ],
            [
                'name' => 'Deluxe',
                'description' => 'Phòng cao cấp với giường king, ban công riêng và tầm nhìn thành phố.',
                'base_price' => 1200000,
                'max_adults' => 2,
                'max_children' => 2,
                'bed_type' => '2 giường king',
                'area' => 35,
                'amenities' => ['Wi-Fi miễn phí', 'Điều hòa', 'TV thông minh', 'Minibar', 'Ban công riêng'],
                'rooms' => ['301', '302'],
            ],
            [
                'name' => 'Family',
                'description' => 'Phòng gia đình rộng rãi, phù hợp nhóm 4-6 người, có khu vực sinh hoạt chung.',
                'base_price' => 1600000,
                'max_adults' => 4,
                'max_children' => 2,
                'bed_type' => '2 giường đôi',
                'area' => 45,
                'amenities' => ['Wi-Fi miễn phí', 'Điều hòa', 'Bữa sáng', 'Ban công riêng'],
                'rooms' => ['401', '402'],
            ],
            [
                'name' => 'Suite',
                'description' => 'Căn hộ hạng sang gồm phòng ngủ và phòng khách riêng, bồn tắm lớn, dịch vụ ưu tiên.',
                'base_price' => 2500000,
                'max_adults' => 3,
                'max_children' => 2,
                'bed_type' => '1 giường king + sofa bed',
                'area' => 60,
                'amenities' => ['Wi-Fi miễn phí', 'Điều hòa', 'Bữa sáng', 'TV thông minh', 'Minibar', 'Ban công riêng'],
                'rooms' => ['501', '502'],
            ],
            [
                'name' => 'Deluxe Ocean View',
                'description' => 'Phòng nghỉ thanh lịch với tầm nhìn hướng biển, phù hợp cho kỳ nghỉ thư giãn.',
                'base_price' => 1850000,
                'max_adults' => 2,
                'max_children' => 1,
                'bed_type' => '1 giường đôi lớn',
                'area' => 42,
                'amenities' => ['Wi-Fi miễn phí', 'Điều hòa', 'Bữa sáng', 'TV thông minh'],
                'rooms' => ['601', '602'],
            ],
            [
                'name' => 'Premier Garden View',
                'description' => 'Không gian rộng rãi, yên tĩnh với khung cảnh khu vườn xanh mát.',
                'base_price' => 2350000,
                'max_adults' => 2,
                'max_children' => 2,
                'bed_type' => '1 giường king',
                'area' => 55,
                'amenities' => ['Wi-Fi miễn phí', 'Điều hòa', 'Bữa sáng', 'Minibar'],
                'rooms' => ['701', '702'],
            ],
            [
                'name' => 'Family Suite',
                'description' => 'Suite tiện nghi dành cho gia đình, có không gian sinh hoạt thoải mái.',
                'base_price' => 3200000,
                'max_adults' => 4,
                'max_children' => 2,
                'bed_type' => '2 giường đôi',
                'area' => 78,
                'amenities' => ['Wi-Fi miễn phí', 'Điều hòa', 'Bữa sáng', 'TV thông minh', 'Ban công riêng'],
                'rooms' => ['801', '802'],
            ],
        ];

        foreach ($roomTypes as $roomTypeData) {
            $roomType = RoomType::updateOrCreate(
                ['slug' => Str::slug($roomTypeData['name'])],
                collect($roomTypeData)->except(['amenities', 'rooms'])->all()
            );

            $roomType->amenities()->sync(
                collect($roomTypeData['amenities'])
                    ->map(fn (string $name) => $amenities[$name]->id)
                    ->all()
            );

            foreach ($roomTypeData['rooms'] as $roomNumber) {
                Room::updateOrCreate(
                    ['room_number' => $roomNumber],
                    [
                        'room_type_id' => $roomType->id,
                        'floor' => (int) substr($roomNumber, 0, 1),
                        'status' => 'available',
                    ]
                );
            }

        }

        $this->call(RoomImageSeeder::class);
    }
}
