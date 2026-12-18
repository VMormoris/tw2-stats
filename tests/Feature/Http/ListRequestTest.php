<?php

namespace Tests\Feature\Http;

use App\Http\Requests\ListRequest;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ListRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/api/test/list', fn (ListRequest $req) => []);
    }

    public function test_accepts_longest_name(): void
    {
        $this->get('/api/test/list?filter=' . str_repeat('a', 49))->assertOk();
    }

    #[DataProvider('invalid')]
    public function test_rejects_invalid_arguments(string $query, string $field): void
    {
        $this->get("/api/test/list?$query")
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($field);
    }

    public static function invalid(): array
    {
        return [
            'page zero' => ['page=0', 'page'],
            'negative page' => ['page=-1', 'page'],
            'non numeric page' => ['page=abc', 'page'],
            'fractional page' => ['page=1.5', 'page'],
            'zero items' => ['items=0', 'items'],
            'too many items' => ['items=101', 'items'],
            'non numeric items' => ['items=abc', 'items'],
            'filter longer than any name' => ['filter=' . str_repeat('a', 50), 'filter'],
            'filter array' => ['filter[]=a', 'filter'],
        ];
    }
}
