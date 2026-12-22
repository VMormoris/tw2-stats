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

    public function test_show_looks_up_name(): void
    {
        $service = $this->spyService(TribeService::class);
        $service->shouldReceive('name')
            ->andReturn('');

        $this->get('/en109/tribe?id=7')
            ->assertOk()
            ->assertViewIs('tribe');

        $service->shouldHaveReceived('name')
            ->once()
            ->with('en109', 7);
    }

    #[DataProvider('paging')]
    public function test_leaderboard_calls_service(string $query, string $filter, int $page, int $items): void
    {
        $service = $this->spyService(TribeService::class);

        $this->get("/api/en109/tribes$query")
            ->assertOk();

        $service->shouldHaveReceived('leaderboard')
            ->once()
            ->with('en109', $filter, $page, $items);
    }

    #[DataProvider('views')]
    public function test_details_calls_service_for_view(string $query, string $method, array $args): void
    {
        $service = $this->spyService(TribeService::class);

        $this->get("/api/en109/tribe?$query")
            ->assertOk();

        $service->shouldHaveReceived($method)
            ->once()
            ->with('en109', ...$args);
    }

    public static function views(): array
    {
        return [
            'default' => ['id=7', 'overview', [7]],
            'overview' => ['id=7&view=overview', 'overview', [7]],
            'id zero' => ['id=0&view=overview', 'overview', [0]],
            'history' => ['id=7&view=history', 'history', [7, 1, 12]],
            'history third page' => ['id=7&view=history&page=3', 'history', [7, 3, 12]],
            'history second page of 25' => ['id=7&view=history&page=2&items=25', 'history', [7, 2, 25]],
            'conquers' => ['id=7&view=conquers', 'conquers', [7, 'all', '', 1, 12]],
            'conquers gains' => ['id=7&view=conquers&show=gains', 'conquers', [7, 'gains', '', 1, 12]],
            'conquers losses second page of 50 with filter' => ['id=7&view=conquers&show=losses&page=2&items=50&filter=ab', 'conquers', [7, 'losses', 'ab', 2, 50]],
            'conquers internals' => ['id=7&view=conquers&show=internals', 'conquers', [7, 'internals', '', 1, 12]],
            'members' => ['id=7&view=members', 'members', [7, '', 1, 12]],
            'members third page with filter' => ['id=7&view=members&page=3&filter=ab', 'members', [7, 'ab', 3, 12]],
            'changes' => ['id=7&view=changes', 'changes', [7, 1, 12]],
            'changes second page of 100' => ['id=7&view=changes&page=2&items=100', 'changes', [7, 2, 100]],
            'stats' => ['id=7&view=stats&spec=lvp', 'stats', [7, 'lvp']],
        ];
    }

    public function test_details_answers_with_the_name(): void
    {
        $this->mock(TribeService::class)->shouldReceive('name')->once()->with('en109', 7)->andReturn('Alpha');

        $this->get('/api/en109/tribe?id=7&view=name')
            ->assertOk()
            ->assertExactJson(['name' => 'Alpha']);
    }

    #[DataProvider('invalid')]
    public function test_details_rejects_invalid_arguments(string $query, string $field): void
    {
        // Strict mock: any call to the service fails the request
        $this->mock(TribeService::class);

        $this->get("/api/en109/tribe?$query")
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($field);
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
            'zero page' => ['id=7&view=history&page=0', 'page'],
            'too many items' => ['id=7&view=history&items=101', 'items'],
        ];
    }
}
