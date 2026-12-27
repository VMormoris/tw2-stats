<?php

namespace Tests\Feature\Http;

use App\Services\WorldService;
use PHPUnit\Framework\Attributes\DataProvider;

class WorldsControllerTest extends HttpTestCase
{
    public function test_directory_lists_worlds_without_a_world_parameter(): void
    {
        $service = $this->spyService(WorldService::class);
        $service->shouldReceive('directory')->once()->andReturn([['wid' => 'us1', 'server' => 'us']]);

        $this->getJson('/api/worlds/directory')
            ->assertOk()
            ->assertExactJson(['worlds' => [['wid' => 'us1', 'server' => 'us']]]);
    }

    #[DataProvider('views')]
    public function test_details_calls_service_for_view(string $query, string $method): void
    {
        $service = $this->spyService(WorldService::class);

        $this->get("/api/en109$query")->assertOk();

        $service->shouldHaveReceived($method)->once()->with('en109');
    }

    public static function views(): array
    {
        return [
            'default' => ['', 'overview'],
            'overview' => ['?view=overview', 'overview'],
            'tribes' => ['?view=tribes', 'tribes'],
            'players' => ['?view=players', 'players'],
            'villages' => ['?view=villages', 'villages'],
        ];
    }

    public function test_details_rejects_unknown_view(): void
    {
        // Strict mock: any call to the service fails the request
        $this->mock(WorldService::class);

        $this->get('/api/en109?view=members')->assertUnprocessable()->assertOnlyJsonValidationErrors('view');
    }
}
