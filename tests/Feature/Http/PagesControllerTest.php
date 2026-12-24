<?php

namespace Tests\Feature\Http;

use App\Services\PlayerService;
use App\Services\TribeService;
use App\Services\VillageService;
use App\Services\WorldService;
use PHPUnit\Framework\Attributes\DataProvider;

class PagesControllerTest extends HttpTestCase
{
    private const ABOUT = 'An open source tool that provides statistics for the online browser game Tribal Wars 2.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(WorldService::class)->shouldReceive('name')->with('en109')->andReturn('Alpha');
        foreach ([TribeService::class, PlayerService::class, VillageService::class] as $class) {
            $service = $this->mock($class);
            $service->shouldReceive('name')->with('en109', 7)->andReturn('<b>Beta</b>');
            $service->shouldReceive('name')->with('en109', 0)->andReturn('Zero');
            $service->shouldReceive('name')->with('en109', 8)->andReturnUsing(fn () => abort(404));
        }
    }

    #[DataProvider('pages')]
    public function test_every_page_gets_the_app_with_its_title_and_preview(string $url, string $title, string $description): void
    {
        $this->get($url)
            ->assertOk()
            ->assertViewIs('app')
            ->assertSee('<title>' . e($title) . '</title>', false)
            ->assertSee('<meta name="og:title" content="' . e($title) . '"', false)
            ->assertSee('<meta name="og:description" content="' . e($description) . '"', false)
            ->assertSee('<div id="app"', false);
    }

    public static function pages(): array
    {
        return [
            'home' => ['/', 'Home - tw2 stats', self::ABOUT],
            'worlds' => ['/worlds', 'World Statistics - tw2 stats', 'Every Tribal Wars 2 world that tw2-stats has statistics for.'],
            'privacy' => ['/privacy', 'Privacy Policy - tw2 stats', 'The privacy policy document that contains essential information about the collection of your data and use of cookies by tw2-stats.'],
            'world' => ['/en109', 'en109 - tw2 stats', 'Overview of the world: [en109] Alpha'],
            'tribes' => ['/en109/tribes?page=2', 'Tribes - tw2 stats', "Tribes' leaderboard on world: [en109]"],
            'players' => ['/en109/players', 'Players - tw2 stats', "Players' leaderboard on world: [en109]"],
            'villages' => ['/en109/villages', 'Villages - tw2 stats', 'Latest conquers on world: [en109]'],
            'tribe' => ['/en109/tribe?id=7&view=members', 'Tribes - tw2 stats', "Checkout <b>Beta</b>'s information on world: [en109]"],
            'player' => ['/en109/player?id=7', 'Players - tw2 stats', "Checkout <b>Beta</b>'s information on world: [en109]"],
            'village' => ['/en109/village?id=7', 'Villages - tw2 stats', "Checkout <b>Beta</b>'s information on world: [en109]"],
            'player without an id' => ['/en109/player', 'Players - tw2 stats', "Checkout Zero's information on world: [en109]"],
            // Vue decides whether a page exists
            'unknown id' => ['/en109/player?id=8', 'tw2 stats', self::ABOUT],
            'unknown world' => ['/xx1', 'tw2 stats', self::ABOUT],
            'list of an unknown world' => ['/xx1/players', 'tw2 stats', self::ABOUT],
            'unknown page' => ['/en109/nope', 'tw2 stats', self::ABOUT],
            'unknown deep page' => ['/en109/a/b', 'tw2 stats', self::ABOUT],
            'world that starts like the api' => ['/apis', 'tw2 stats', self::ABOUT],
        ];
    }

    #[DataProvider('missing')]
    public function test_wrong_api_paths_and_missing_assets_are_not_pages(string $url): void
    {
        $this->get($url)->assertNotFound();
    }

    public static function missing(): array
    {
        return [
            'api' => ['/api'],
            'api path' => ['/api/en109/nope'],
            'build' => ['/build'],
            'asset' => ['/build/assets/nope.js'],
        ];
    }
}
