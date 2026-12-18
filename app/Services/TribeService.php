<?php

namespace App\Services;

use App\Repositories\ConquerRepository;
use App\Repositories\PlayerRepository;
use App\Repositories\TribeRepository;
use App\Repositories\VillageRepository;
use App\Repositories\TribeChangeRepository;

/**
 * Class for handling tribe logic on our app
 */
class TribeService
{
    public function __construct(private TribeRepository $tribes, private PlayerRepository $players, private TribeChangeRepository $tribeChanges, private VillageRepository $villages, private ConquerRepository $conquers) {}

    /**
     * Getter for a subset of tribes' leaderboard
     * @param string $world Name of the world we are intrested
     * @param string $filter The filter that will be use to check for matching name
     * @param int $page Number of the page that will be returned
     * @param int $items Number of tribes that will be showned on the leaderboard
     * @return array json object containing the leaderboards records
     */
    public function leaderboard(string $world, string $filter, int $page, int $items): array
    {
        $tribes = $this->tribes->leaderboard($world, $filter, $page, $items);

        //Yesterday's comparison values, from 00:00 to 23:00
        $start = now()->subDays(1)->format('Y-m-d 00:00:00');
        $end = now()->subDays(1)->format('Y-m-d 23:00:00');
        $details = $this->tribes->leaderboardYesterday($world, $filter, $page, $items, $start, $end);

        return $tribes->toArray() + ['details' => $details];
    }

    /**
     * Getter for all the data need it for tribe's overview page
     * @param string $world Name of the world that we are intrested
     * @param int $id Tribe's id
     * @return array json object containing tribe's overview
     */
    public function overview(string $world, int $id): array
    {
        //Basic tribe's information
        $tribe = $this->tribes->overview($world, $id);

        //Extra information
        $tribe['tchanges'] = $this->tribeChanges->countMovesOfTribe($world, $id);

        $losses = $this->conquers->countLostByTribe($world, $id);
        $gains = $this->conquers->countGainedByTribe($world, $id);
        $internals = $this->conquers->countInternalOfTribe($world, $id);
        
        //AUB = A+B-(A^B)
        $all = $gains + $losses - $internals;
        
        //History data for graphs: the values at every hour of the past 3 days
        $history = $this->tribes->hourly($world, $id, now()->subDays(3));

        //The villages at the last 8 midnights
        $villages = $this->tribes->dailyVillages($world, $id);
        
        $tribe['conquers'] = array(
            'all' => $all,
            'losses' => $losses,
            'gains' => $gains,
            'internals' => $internals
        );
        
        return array(
            'details' => $tribe,
            'graphs_data' => array(
                'general' => $history,
                'villages' => $villages
            )
        );
    }

    /**
     * Getter for a subset of tribes's history
     * @param string $world Name of the world we are intrested
     * @param int $id Tribe's id
     * @param int $page Number of the page that will be returned
     * @param int $items Number of history records that will be returned
     * @return array json object containing records of tribe's history
     */
    public function history(string $world, int $id, int $page, int $items): array
    {
        $count = $this->tribes->countHistory($world, $id);
        $history = $this->tribes->history($world, $id, ($page - 1) * $items, $items + 1);

        return array('total' => $count, 'data' => $history);
    }

    /**
     * Getter for tribe's conquers
     * @param string $world Name of the world that we are intrested for
     * @param int $id Tribe's id
     * @param string $show Type of conquers that must be returned
     * @param string $filter Filter for to check for matching village's or player's name
     * @param int $page Number of the page that will be returned
     * @param int $items Number of records that will be returned
     * @return array json object containing tribe's conquers
     */
    public function conquers(string $world, int $id, string $show, string $filter, int $page, int $items): array
    {
        if($show === 'all')
            return array('all' => $this->conquers->ofTribe($world, $id, $filter, $page, $items)->toArray());
        else if($show === 'losses')
            return array('losses' => $this->conquers->lossesOfTribe($world, $id, $filter, $page, $items)->toArray());
        else if($show === 'gains')
            return array('gains' => $this->conquers->gainsOfTribe($world, $id, $filter, $page, $items)->toArray());
        else if($show === 'internals')
            return array('internals' => $this->conquers->internalsOfTribe($world, $id, $filter, $page, $items)->toArray());
        else
            return array('error' => 'Use of unrecognized show parameter');
    }

    /**
     * Getter for a subset of tribe's members
     * @param string $world Name of the world we are intrested
     * @param int $id Tribe's id
     * @param int $page Number of the page that will be returned
     * @param int $items Number of members records that will be returned
     * @return array json object containing records of tribe's members
     */
    public function members(string $world, int $id, string $filter, int $page, int $items): array
    {
        $members = $this->players->ofTribe($world, $id, $filter, $page, $items);

        //Yesterday's comparison values, from the leaderboard's page
        $start = now()->subDays(1)->format('Y-m-d 00:00:00');
        $end = now()->subDays(1)->format('Y-m-d 23:00:00');
        $details = $this->players->leaderboardYesterday($world, $filter, $page, $items, $start, $end);

        return $members->toArray() + ['details' => $details];
    }

    /**
     * Getter for a subset of tribes's villages
     * @param string $world Name of the world we are intrested
     * @param int $id Tribes's id
     * @param string $filter Filter that will be use to check for matching village name
     * @param int $page Number of the page that will be returned
     * @param int $items Number of villages that will be returned
     * @return array json object containing villages records
     */
    public function villages(string $world, int $id, string $filter, int $page, int $items) : array
    {
        return $this->villages->ofTribe($world, $id, $filter, $page, $items)->toArray();
    }

    /**
     * Getter for member changes
     * @param string $world Name of the world we are intrested
     * @param int $id Tribe's id
     * @param int $page Number of the page that will be returned
     * @param int $items Number of records that will be returned
     * @return array json object containing members "history"
     */
    public function changes(string $world, int $id, int $page, int $items)
    {
        return $this->tribeChanges->ofTribe($world, $id, $page, $items)->toArray();
    }

    /**
     * Getter for tribe's conquers stats
     * @param string $world Name of the world we intrested
     * @param int $id Tribe's id
     * @param string $spec Specification for the stats we are intrested
     * @return array json object containing stats
     */
    public function stats(string $world, int $id, string $spec)
    {
        if($spec === 'gvt')
            return array('gvt' => $this->conquers->tribeVsTribeGains($world, $id));
        else if($spec === 'lvt')
            return array('lvt' => $this->conquers->tribeVsTribeLosses($world, $id));
        else if($spec === 'gvp')
            return array('gvp' => $this->conquers->tribeVsPlayerGains($world, $id));
        else if($spec === 'lvp')
            return array('lvp' => $this->conquers->tribeVsPlayerLosses($world, $id));
        else
            return array('error' => 'Use of unrecognized stats specification');
    }
    

    /**
     * Getter for tribe's name
     * @param string $world Name of the world we are intrested
     * @param int $id Tribe's id
     * @return array json object containing tribe's name
     */
    public function name(string $world, int $id)
    {
        return array('name' => $this->tribes->name($world, $id));
    }
}