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
        $this->mock(PlayerService::class)->shouldReceive('leaderboard')->once()->andReturn([]);

        $this->get('/api/en109/players')->assertOk();
    }

    public function test_privacy_page_is_not_a_world(): void
    {
        $this->mock(WorldService::class);

        $this->get('/privacy')->assertOk()->assertViewIs('privacy');
    }
}
