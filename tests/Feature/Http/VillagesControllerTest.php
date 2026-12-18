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

    public function test_show_renders_village_name(): void
    {
        $this->mock(VillageService::class)->shouldReceive('name')->once()->with('en109', 7)->andReturn(['name' => 'Barbarian village']);

        $this->get('/en109/village?id=7')
            ->assertOk()
            ->assertViewIs('village')
            ->assertViewHas(['world' => 'en109', 'page' => 'Villages', 'name' => 'Barbarian village']);
    }

    public function test_global_conquers_passes_paging_and_filter(): void
    {
        $this->mock(VillageService::class)->shouldReceive('global_conquers')->once()->with('en109', '%ab%', 25, 25)->andReturn(['total' => 1]);

        $this->get('/api/en109/villages?page=2&items=25&filter=ab')->assertOk()->assertExactJson(['total' => 1]);
    }

    public function test_global_conquers_rejects_invalid_page(): void
    {
        $this->mock(VillageService::class);

        $this->get('/api/en109/villages?page=0')->assertUnprocessable()->assertOnlyJsonValidationErrors('page');
    }

    #[DataProvider('views')]
    public function test_details_calls_service_for_view(string $query, string $method, array $args): void
    {
        $this->mock(VillageService::class)->shouldReceive($method)->once()->with('en109', ...$args)->andReturn(['view' => $method]);

        $this->get("/api/en109/village?$query")->assertOk()->assertExactJson(['view' => $method]);
    }

    public static function views(): array
    {
        return [
            'default' => ['id=7', 'overview', [7]],
            'overview' => ['id=7&view=overview', 'overview', [7]],
            'history' => ['id=7&view=history&page=2&items=25', 'history', [7, 25, 25]],
            'conquers' => ['id=7&view=conquers&filter=ab', 'conquers', [7, '%ab%', 0, 12]],
            'name' => ['id=7&view=name', 'name', [7]],
        ];
    }

    #[DataProvider('invalid')]
    public function test_details_rejects_invalid_arguments(string $query, string $field): void
    {
        $this->mock(VillageService::class);

        $this->get("/api/en109/village?$query")->assertUnprocessable()->assertOnlyJsonValidationErrors($field);
    }

    public static function invalid(): array
    {
        return [
            'missing id' => ['view=overview', 'id'],
            'negative id' => ['id=-1', 'id'],
            'unknown view' => ['id=7&view=stats&spec=gvt', 'view'],
            'too many items' => ['id=7&view=history&items=101', 'items'],
        ];
    }
}
