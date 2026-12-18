<?php

namespace Tests\Feature\Http;

use App\Services\PlayerService;
use App\Services\WorldService;

class EnsureWorldExistsTest extends HttpTestCase
{
    public function test_unknown_world_page_is_not_found(): void
    {
        $this->get('/xx1/players')->assertNotFound();
    }

    public function test_unknown_world_api_is_not_found_json(): void
    {
        $this->get('/api/xx1/players')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_known_world_passes(): void
    {
        $service = $this->spyService(PlayerService::class);

        $this->get('/api/en109/players')->assertOk();

        $service->shouldHaveReceived('leaderboard')->once();
    }

    public function test_privacy_page_is_not_a_world(): void
    {
        // Strict mock: any call to the service fails the request
        $this->mock(WorldService::class);

        $this->get('/privacy')->assertOk()->assertViewIs('privacy');
    }
}
