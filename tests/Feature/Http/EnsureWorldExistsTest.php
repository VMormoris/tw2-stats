<?php

namespace Tests\Feature\Http;

use App\Services\PlayerService;

class EnsureWorldExistsTest extends HttpTestCase
{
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
}
