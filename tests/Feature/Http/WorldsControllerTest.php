<?php

namespace Tests\Feature\Http;

use App\Services\WorldService;
use PHPUnit\Framework\Attributes\DataProvider;

class WorldsControllerTest extends HttpTestCase
{
    public function test_index_renders_world_name(): void
    {
        $this->mock(WorldService::class)->shouldReceive('name')->once()->with('en109')->andReturn('Alnwick');

        $this->get('/en109')
            ->assertOk()
            ->assertViewIs('world')
            ->assertViewHas(['world' => 'en109', 'page' => 'en109', 'name' => 'Alnwick']);
    }

    #[DataProvider('views')]
    public function test_details_calls_service_for_view(string $query, string $method): void
    {
        $this->mock(WorldService::class)->shouldReceive($method)->once()->with('en109')->andReturn(['view' => $method]);

        $this->get("/api/en109$query")->assertOk()->assertExactJson(['view' => $method]);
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
        $this->mock(WorldService::class);

        $this->get('/api/en109?view=members')->assertUnprocessable()->assertOnlyJsonValidationErrors('view');
    }
}
