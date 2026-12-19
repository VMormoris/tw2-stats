<?php

namespace App\Repositories;

use App\Models\TribeChange;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Queries on the tribe_changes table
 */
class TribeChangeRepository
{
    /**
     * @param string $world Name of the world (in game ID)
     * @param int $pid Player's id
     * @param int $page Number of the page
     * @param int $items Number of changes per page
     * @return LengthAwarePaginator The player's changes, newest first, with the old and new tribe's names
     */
    public function ofPlayer(string $world, int $pid, int $page, int $items): LengthAwarePaginator
    {
        return TribeChange::where('tribe_changes.wid', $world)->select(
            'tribe_changes.prevtid', 'tr1.name AS old tribe',
            'tribe_changes.nexttid', 'tr2.name AS new tribe',
            'tribe_changes.villages',
            'tribe_changes.points',
            'tribe_changes.offbash', 'tribe_changes.defbash', 'tribe_changes.totalbash',
            'tribe_changes.rankno',
            'tribe_changes.vp',
            'tribe_changes.timestamp'
        )->join('tribes AS tr1', fn ($join) => $join->on('tribe_changes.prevtid', '=', 'tr1.id')->where('tr1.wid', '=', $world))
            ->join('tribes AS tr2', fn ($join) => $join->on('tribe_changes.nexttid', '=', 'tr2.id')->where('tr2.wid', '=', $world))
            ->where('tribe_changes.pid', '=', $pid)
            ->orderBy('tribe_changes.timestamp', 'DESC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $tid Tribe's id
     * @param int $page Number of the page
     * @param int $items Number of changes per page
     * @return LengthAwarePaginator Changes that left or joined the tribe, newest first, with the player's and the new tribe's names
     */
    public function ofTribe(string $world, int $tid, int $page, int $items): LengthAwarePaginator
    {
        return TribeChange::where('tribe_changes.wid', $world)->select(
            'tribe_changes.pid', 'pl.name AS player',
            'tribe_changes.nexttid', 'tr.name AS new tribe',
            'tribe_changes.villages',
            'tribe_changes.points',
            'tribe_changes.offbash', 'tribe_changes.defbash', 'tribe_changes.totalbash',
            'tribe_changes.rankno',
            'tribe_changes.vp',
            'tribe_changes.timestamp'
        )->join('players AS pl', fn ($join) => $join->on('tribe_changes.pid', '=', 'pl.id')->where('pl.wid', '=', $world))
            ->join('tribes AS tr', fn ($join) => $join->on('tribe_changes.nexttid', '=', 'tr.id')->where('tr.wid', '=', $world))
            ->where(function($query) use ($tid){
                $query->where('tribe_changes.prevtid', '=', $tid)
                    ->orWhere('tribe_changes.nexttid', '=', $tid);
            })
            ->orderBy('tribe_changes.timestamp', 'DESC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $pid Player's id
     * @return int Number of the player's changes to another tribe
     */
    public function countMovesOfPlayer(string $world, int $pid): int
    {
        return TribeChange::where('tribe_changes.wid', $world)->where('pid', '=', $pid)->whereColumn('prevtid', '<>', 'nexttid')->count();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $tid Tribe's id
     * @return int Number of changes to another tribe that left or joined the tribe
     */
    public function countMovesOfTribe(string $world, int $tid): int
    {
        return TribeChange::where('tribe_changes.wid', $world)->whereColumn('prevtid', '<>', 'nexttid')
            ->where(function($query) use ($tid){
                $query->where('prevtid', '=', $tid)
                ->orWhere('nexttid', '=', $tid);
            })->count();
    }
}
