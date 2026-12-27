<?php

namespace App\Services;

use App\Repositories\ConquerRepository;
use App\Repositories\PlayerRepository;
use App\Repositories\VillageRepository;
use App\Repositories\WorldRepository;
use App\Repositories\TribeChangeRepository;
use App\Services\Concerns\ComparesWithYesterday;

/**
 * Class for handling player logic on our app
 */
class PlayerService
{
    use ComparesWithYesterday;

    public function __construct(private PlayerRepository $players, private TribeChangeRepository $tribeChanges, private VillageRepository $villages, private ConquerRepository $conquers, private WorldRepository $worlds) {}

    /**
     * Getter for a subset of players' leaderboard
     * @param string $world Name of the world we are intrested
     * @param string $filter The filter that will be use to check for matching name
     * @param int $page Number of the page that will be returned
     * @param int $items Number of players that will be showned on the leaderboard
     * @return array json object containing the leaderboards records
     */
    public function leaderboard(string $world, string $filter, int $page, int $items): array
    {
        $players = $this->players->leaderboard($world, $filter, $page, $items);

        $details = $this->players->maxBetween($world, $players->pluck('id')->all(), ...$this->yesterday($world));

        return $players->toArray() + ['details' => $details];
    }

    /**
     * Getter for all the data need it for player's overview page
     * @param string $world Name of the world that we are intrested
     * @param int $id Player's id
     * @return array json object containing player's overview
     */
    public function overview(string $world, int $id): array
    {
        $player = $this->players->overview($world, $id) ?? abort(404);
        
        //Extra information
        $player['tchanges'] = $this->tribeChanges->countMovesOfPlayer($world, $id);
        $losses = $this->conquers->countLostByPlayer($world, $id);
        $gains = $this->conquers->countGainedByPlayer($world, $id);
        $player['conquers'] = array('losses' => $losses, 'gains' => $gains);

        //Get history data for graphs: the values at every hour of the last 3 days
        //(the last held value carried forward) and, for the villages, the values at the
        //last 8 midnights, up to the end of the day of the last dump the player was in
        $history = $this->players->hourly($world, $id, 3 * 24);
        $villages = $this->players->dailyVillages($world, $id);

        return array(
            'details' => $player,
            'graphs_data' => array(
                'general' => $history,
                'villages' => $villages
            )
        );
    }

    /**
     * Getter for a subset of player's history
     * @param string $world Name of the world we are intrested
     * @param int $id Player's id
     * @param int $page Number of the page that will be returned
     * @param int $items Number of history records that will be returned
     * @return array json object containing records of player's history
     */
    public function history(string $world, int $id, int $page, int $items): array
    {
        return $this->players->history($world, $id, $page, $items)->toArray();
    }

    /**
     * Getter for player's conquers
     * @param string $world Name of the world that we are intrested for
     * @param int $id Player's id
     * @param string $show Type of conquers that must be returned
     * @param string $filter Filter for to check for matching village's or player's name
     * @param int $page Number of the page that will be returned
     * @param int $items Number of records that will be returned
     * @return array json object containing player's conquers
     */
    public function conquers(string $world, int $id, string $show, string $filter, int $page, int $items): array
    {
        return [$show => (match ($show) {
            'all' => $this->conquers->ofPlayer($world, $id, $filter, $page, $items),
            'losses' => $this->conquers->lossesOfPlayer($world, $id, $filter, $page, $items),
            'gains' => $this->conquers->gainsOfPlayer($world, $id, $filter, $page, $items),
        })->toArray()];
    }

    /**
     * Getter for a subset of player's villages
     * @param string $world Name of the world we are intrested
     * @param int $id Player's id
     * @param string $filter Filter that will be use to check for matching village name
     * @param int $page Number of the page that will be returned
     * @param int $items Number of villages that will be returned
     * @return array json object containing villages records
     */
    public function villages(string $world, int $id, string $filter, int $page, int $items): array
    {
        return $this->villages->ofPlayer($world, $id, $filter, $page, $items)->toArray();
    }

    /**
     * Getter for tribe changes
     * @param string $world Name of the world we are intrested
     * @param int $id Player's id
     * @param int $page Number of the page that will be returned
     * @param int $items Number of records that will be returned
     * @return array json object containing Tribe Change's of players
     */
    public function changes(string $world, int $id, int $page, int $items): array
    {
        return $this->tribeChanges->ofPlayer($world, $id, $page, $items)->toArray();
    }

    /**
     * Getter for player's conquers stats
     * @param string $world Name of the world we intrested
     * @param int $id Player's id
     * @param string $spec Specification for the stats we are intrested
     * @return array json object containing stats
     */
    public function stats(string $world, int $id, string $spec): array
    {
        return [$spec => match ($spec) {
            'gvt' => $this->conquers->playerVsTribeGains($world, $id),
            'lvt' => $this->conquers->playerVsTribeLosses($world, $id),
            'gvp' => $this->conquers->playerVsPlayerGains($world, $id),
            'lvp' => $this->conquers->playerVsPlayerLosses($world, $id),
            'barbarians' => $this->conquers->countBarbariansGainedByPlayer($world, $id),
        }];
    }

    /**
     * Getter for player's name
     * @param string $world Name of the world we are intrested
     * @param int $id Player's id
     * @return ?string Player's name
     */
    public function name(string $world, int $id): ?string
    {
        return ($this->players->overview($world, $id) ?? abort(404))->name;
    }
}