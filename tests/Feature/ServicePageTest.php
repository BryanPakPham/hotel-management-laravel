<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_services_and_services_menu_targets_the_page(): void
    {
        Service::query()->create([
            'name' => 'Bữa sáng buffet',
            'description' => 'Phục vụ tại nhà hàng',
            'price' => 120000,
            'unit' => 'suất',
            'is_active' => true,
        ]);

        $response = $this->get('/services');

        $response
            ->assertOk()
            ->assertSee('Bữa sáng buffet')
            ->assertSee(route('customer.services.index'), false);
    }
}
