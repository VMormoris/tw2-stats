<?php

namespace App\Services;

use App\Repositories\WorldRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Class for describing the pages to link previews, which don't run the scripts that render them
 */
class PageHeadService
{
    private const ABOUT = 'An open source tool that provides statistics for the online browser game Tribal Wars 2.';

    public function __construct(private WorldRepository $known, private WorldService $worlds, private TribeService $tribes, private PlayerService $players, private VillageService $villages) {}

    /**
     * Getter for a page's title and description
     * @param string $path Path of the page
     * @param int $id Id of the tribe, player or village that the page is about
     * @return array{title: string, description: string} General ones for a page that doesn't exist
     */
    public function of(string $path, int $id): array
    {
        try {
            [$page, $description] = $this->page(explode('/', trim($path, '/')), $id);
        } catch (NotFoundHttpException) {
            return ['title' => 'tw2 stats', 'description' => self::ABOUT];
        }
        return ['title' => "$page - tw2 stats", 'description' => $description];
    }

    /**
     * @param string[] $path Segments of the page's path
     * @param int $id Id of the tribe, player or village that the page is about
     * @return string[] Name and description of the page
     */
    private function page(array $path, int $id): array
    {
        if ($path === ['']) {
            return ['Home', self::ABOUT];
        }
        if ($path === ['worlds']) {
            return ['World Statistics', 'Every Tribal Wars 2 world that tw2-stats has statistics for.'];
        }
        if ($path === ['privacy']) {
            return ['Privacy Policy', 'The privacy policy document that contains essential information about the collection of your data and use of cookies by tw2-stats.'];
        }

        $world = $path[0];
        if (!$this->known->exists($world)) {
            abort(404);
        }
        return match (array_slice($path, 1)) {
            [] => [$world, "Overview of the world: [$world] {$this->worlds->name($world)}"],
            ['tribes'] => ['Tribes', "Tribes' leaderboard on world: [$world]"],
            ['players'] => ['Players', "Players' leaderboard on world: [$world]"],
            ['villages'] => ['Villages', "Latest conquers on world: [$world]"],
            ['tribe'] => ['Tribes', $this->checkout($this->tribes->name($world, $id), $world)],
            ['player'] => ['Players', $this->checkout($this->players->name($world, $id), $world)],
            ['village'] => ['Villages', $this->checkout($this->villages->name($world, $id), $world)],
            default => abort(404),
        };
    }

    private function checkout(?string $name, string $world): string { return "Checkout $name's information on world: [$world]"; }
}
