<?php

namespace Tests\Feature\Http;

use App\Services\TribeService;
use PHPUnit\Framework\Attributes\DataProvider;

class TribesControllerTest extends HttpTestCase
{
    public function test_index_renders_page(): void
    {
        $this->get('/en109/tribes')
            ->assertOk()
            ->assertViewIs('tribes')
            ->assertViewHas(['world' => 'en109', 'page' => 'Tribes']);
    }

    public function test_show_renders_tribe_name(): void
    {
        $this->mock(TribeService::class)->shouldReceive('name')->once()->with('en109', 7)->andReturn(['name' => 'Pirates']);

        $this->get('/en109/tribe?id=7')
            ->assertOk()
            ->assertViewIs('tribe')
            ->assertViewHas(['world' => 'en109', 'page' => 'Tribes', 'name' => 'Pirates']);
    }

    public function test_leaderboard_passes_paging_and_filter(): void
    {
        $this->mock(TribeService::class)->shouldReceive('leaderboard')->once()->with('en109', '%ab%', 25, 25)->andReturn(['total' => 1]);

        $this->get('/api/en109/tribes?page=2&items=25&filter=ab')->assertOk()->assertExactJson(['total' => 1]);
    }

    public function test_leaderboard_rejects_invalid_page(): void
    {
        $this->mock(TribeService::class);

        $this->get('/api/en109/tribes?page=0')->assertUnprocessable()->assertOnlyJsonValidationErrors('page');
    }

    #[DataProvider('views')]
    public function test_details_calls_service_for_view(string $query, string $method, array $args): void
    {
        $this->mock(TribeService::class)->shouldReceive($method)->once()->with('en109', ...$args)->andReturn(['view' => $method]);

        $this->get("/api/en109/tribe?$query")->assertOk()->assertExactJson(['view' => $method]);
    }

    public static function views(): array
    {
        return [
            'default' => ['id=7', 'overview', [7]],
            'overview' => ['id=7&view=overview', 'overview', [7]],
            'id zero' => ['id=0&view=overview', 'overview', [0]],
            'history' => ['id=7&view=history&page=2&items=25', 'history', [7, 25, 25]],
            'conquers' => ['id=7&view=conquers', 'conquers', [7, 'all', '%%', 0, 12]],
            'conquers gains' => ['id=7&view=conquers&show=gains&filter=ab', 'conquers', [7, 'gains', '%ab%', 0, 12]],
            'conquers internals' => ['id=7&view=conquers&show=internals', 'conquers', [7, 'internals', '%%', 0, 12]],
            'members' => ['id=7&view=members&filter=ab', 'members', [7, '%ab%', 0, 12]],
            'changes' => ['id=7&view=changes', 'changes', [7, 0, 12]],
            'stats' => ['id=7&view=stats&spec=lvp', 'stats', [7, 'lvp']],
            'name' => ['id=7&view=name', 'name', [7]],
        ];
    }

    #[DataProvider('invalid')]
    public function test_details_rejects_invalid_arguments(string $query, string $field): void
    {
        $this->mock(TribeService::class);

        $this->get("/api/en109/tribe?$query")->assertUnprocessable()->assertOnlyJsonValidationErrors($field);
    }

    public static function invalid(): array
    {
        return [
            'missing id' => ['view=overview', 'id'],
            'negative id' => ['id=-1', 'id'],
            'unknown view' => ['id=7&view=villages', 'view'],
            'unknown show' => ['id=7&view=conquers&show=none', 'show'],
            'stats without spec' => ['id=7&view=stats', 'spec'],
            'unknown spec' => ['id=7&view=stats&spec=pvt_gains', 'spec'],
            'too many items' => ['id=7&view=history&items=101', 'items'],
        ];
    }
}
