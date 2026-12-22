<?php

namespace Tests\Feature\Http;

use App\Services\VillageService;
use PHPUnit\Framework\Attributes\DataProvider;

class VillagesControllerTest extends HttpTestCase
{
    public function test_index_renders_page(): void
    {
        $this->get('/en109/villages')
            ->assertOk()
            ->assertViewIs('villages')
            ->assertViewHas(['world' => 'en109', 'page' => 'Villages']);
    }

    public function test_show_looks_up_name(): void
    {
        $service = $this->spyService(VillageService::class);
        $service->shouldReceive('name')
            ->andReturn('');

        $this->get('/en109/village?id=7')
            ->assertOk()
            ->assertViewIs('village');

        $service->shouldHaveReceived('name')
            ->once()
            ->with('en109', 7);
    }

    #[DataProvider('paging')]
    public function test_global_conquers_calls_service(string $query, string $filter, int $page, int $items): void
    {
        $service = $this->spyService(VillageService::class);

        $this->get("/api/en109/villages$query")
            ->assertOk();

        $service->shouldHaveReceived('global_conquers')
            ->once()
            ->with('en109', $filter, $page, $items);
    }

    #[DataProvider('views')]
    public function test_details_calls_service_for_view(string $query, string $method, array $args): void
    {
        $service = $this->spyService(VillageService::class);

        $this->get("/api/en109/village?$query")->assertOk();

        $service->shouldHaveReceived($method)
            ->once()
            ->with('en109', ...$args);
    }

    public static function views(): array
    {
        return [
            'default' => ['id=7', 'overview', [7]],
            'overview' => ['id=7&view=overview', 'overview', [7]],
            'history' => ['id=7&view=history', 'history', [7, 1, 12]],
            'history second page of 25' => ['id=7&view=history&page=2&items=25', 'history', [7, 2, 25]],
            'conquers' => ['id=7&view=conquers', 'conquers', [7, '', 1, 12]],
            'conquers third page with filter' => ['id=7&view=conquers&page=3&filter=ab', 'conquers', [7, 'ab', 3, 12]],
        ];
    }

    public function test_details_answers_with_the_name(): void
    {
        $this->mock(VillageService::class)->shouldReceive('name')->once()->with('en109', 7)->andReturn('Alpha');

        $this->get('/api/en109/village?id=7&view=name')
            ->assertOk()
            ->assertExactJson(['name' => 'Alpha']);
    }

    #[DataProvider('invalid')]
    public function test_details_rejects_invalid_arguments(string $query, string $field): void
    {
        // Strict mock: any call to the service fails the request
        $this->mock(VillageService::class);

        $this->get("/api/en109/village?$query")
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($field);
    }

    public static function invalid(): array
    {
        return [
            'missing id' => ['view=overview', 'id'],
            'negative id' => ['id=-1', 'id'],
            'unknown view' => ['id=7&view=stats&spec=gvt', 'view'],
            'zero page' => ['id=7&view=history&page=0', 'page'],
            'too many items' => ['id=7&view=history&items=101', 'items'],
        ];
    }
}
