<?php

namespace App\Services;

use App\Repositories\ConquerRepository;
use App\Repositories\PlayerRepository;
use App\Repositories\TribeRepository;
use App\Repositories\VillageRepository;
use App\Repositories\WorldRepository;

/**
 * Class for handling player logic on our app
 */
class WorldService
{
    public function __construct(private WorldRepository $worlds, private TribeRepository $tribes, private PlayerRepository $players, private VillageRepository $villages, private ConquerRepository $conquers) {}

    /**
     * Getter for the list of worlds
     * @return array The worlds, those with the most players first, with how many of the
     *  players are active: null when the world has no players to count
     */
    public function directory(): array
    {
        $active = $this->players->active();

        return array_map(
            fn (array $world) => [...$world, 'active' => $active->get($world['wid'])],
            $this->worlds->directory()
        );
    }

    /**
     * Getter for all data that need from tw2-stats Db for world Overview
     * @param string $world Name of the world that we are intrested
     * @return array json object containing world's overview information
     */
    public function overview(string $world): array
    {
        return array('world' => $this->worlds->overview($world));
    }

    /**
     * Getter for world's overview information from tribes
     * @param string $world Name of the world that we are intrested
     * @return array json object containing world's overview info from tribes
     */
    public function tribes(string $world): array
    {
        //Top 5 tribes
        $best5 = $this->tribes->top5($world);
        //History data for graphs: the rank at every hour of the 7 days before the
        //world's last update of the same tribes
        $history = $this->tribes->rankHistory($world, $best5->pluck('id')->all(), $this->worlds->lastUpdate($world)->subDays(7));

        return array(
            'top5' => $best5,
            'history' => $history,
            'count' => $this->villages->countOwnedByTop10Tribes($world)
        );
    }

    /**
     * Getter for world's overview information from players
     * @param string $world Name of the world that we are intrested
     * @return array json object containing world's overview info from players
     */
    public function players(string $world): array
    {
        $best5 = $this->players->top5($world);
        $history = $this->players->rankHistory($world, $best5->pluck('id')->all(), $this->worlds->lastUpdate($world)->subDays(7));

        return array(
            'top5' => $best5,
            'history' => $history,
            'count' => $this->villages->countOwnedByTop10Tribes($world)
        );
    }

    /**
     * Getter for world's overview information from villages
     * @param string $world Name of the world that we are intrested
     * @return array json object containing world's overview info from villages
     */
    public function villages(string $world): array
    {
        //Last 5 conquers
        $best5 = $this->conquers->latest5($world);

        return array(
            'top5' => $best5
        );
    }

    /**
     * Getter for actual world name
     * @param string $world Name of the world (in game ID)
     * @return string object containing the actual world name
     */
    public function name(string $world): string { return $this->worlds->name($world); }
}