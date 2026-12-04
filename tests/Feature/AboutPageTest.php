<?php

namespace Tests\Feature;

use Tests\TestCase;

class AboutPageTest extends TestCase
{
    public function test_about_page_is_public_and_links_to_room_search(): void
    {
        $response = $this->get(route('about'));

        $response
            ->assertOk()
            ->assertSee('Một nơi để nghỉ ngơi')
            ->assertSee(route('rooms.index'), false)
            ->assertSee(route('about'), false);
    }
}
