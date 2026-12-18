<?php

namespace App\Repositories;

use App\Models\Conquer;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Queries on the conquers table
 */
class ConquerRepository
{
    /**
     * @param string $world Name of the world (in game ID)
     * @param string $filter LIKE pattern for the village, player and tribe names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator The world's takeovers, newest first
     */
    public function ofWorld(string $world, string $filter, int $page, int $items): LengthAwarePaginator
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name AS name',
            'villages.x', 'villages.y',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid', 'tr1.name AS old tribe',
            'conquers.nexttid', 'tr2.name AS new tribe',
            'conquers.points',
            'conquers.timestamp'
        )->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->join('tribes AS tr1', fn ($join) => $join->on('tr1.id', '=', 'conquers.prevtid')->where('tr1.wid', '=', $world))
            ->join('tribes AS tr2', fn ($join) => $join->on('tr2.id', '=', 'conquers.nexttid')->where('tr2.wid', '=', $world))
            ->whereColumn('conquers.prevpid', '!=', 'conquers.nextpid')
            ->where('conquers.nextpid', '!=', 0)
            ->where(function($query) use ($filter){
                $query->where('conquers.nname', 'like', $filter)
                    ->orWhere('pl1.nname', 'like', $filter)
                    ->orWhere('pl2.nname', 'like', $filter)
                    ->orWhere('tr1.nname', 'like', $filter)
                    ->orWhere('tr2.nname', 'like', $filter);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @param string $filter LIKE pattern for the names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator The player's takeovers, newest first, matched on the village and player names
     */
    public function ofPlayer(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.x', 'villages.y',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid', 'tr1.name AS old tribe',
            'conquers.nexttid', 'tr2.name AS new tribe',
            'conquers.points',
            'conquers.timestamp'
        )->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->join('tribes AS tr1', fn ($join) => $join->on('tr1.id', '=', 'conquers.prevtid')->where('tr1.wid', '=', $world))
            ->join('tribes AS tr2', fn ($join) => $join->on('tr2.id', '=', 'conquers.nexttid')->where('tr2.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->where('conquers.nextpid', '!=', 0)
            ->where(function($query) use ($filter){
                $query->where('conquers.nname', 'like', $filter)
                ->orWhere('pl1.nname', 'like', $filter)
                ->orWhere('pl2.nname', 'like', $filter);
            })
            ->whereColumn('conquers.prevpid', '!=', 'conquers.nextpid')
            ->where(function($query) use ($id){
                $query->where('conquers.nextpid', '=', $id)
                    ->orWhere('conquers.prevpid', '=', $id);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @param string $filter LIKE pattern for the names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator Villages other players took from the player, newest first, matched on the village and new owner names
     */
    public function lossesOfPlayer(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.x', 'villages.y',
            'conquers.prevpid',
            'conquers.nextpid', 'players.name AS new owner',
            'conquers.prevtid', 'tr1.name AS old tribe',
            'conquers.nexttid', 'tr2.name AS new tribe',
            'conquers.points',
            'conquers.timestamp'
        )->join('players', fn ($join) => $join->on('players.id', '=', 'conquers.nextpid')->where('players.wid', '=', $world))
            ->join('tribes AS tr1', fn ($join) => $join->on('tr1.id', '=', 'conquers.prevtid')->where('tr1.wid', '=', $world))
            ->join('tribes AS tr2', fn ($join) => $join->on('tr2.id', '=', 'conquers.nexttid')->where('tr2.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->where('conquers.nextpid', '!=', 0)
            ->where(function($query) use ($filter){
                $query->where('conquers.nname', 'like', $filter)
                    ->orWhere('players.nname', 'like', $filter);
            })
            ->where('conquers.prevpid', '=', $id)
            ->where('conquers.nextpid', '!=', $id)
            ->where('conquers.nextpid', '!=', 0)
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @param string $filter LIKE pattern for the names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator Villages the player took from others, newest first, matched on the village and old owner names
     */
    public function gainsOfPlayer(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.x', 'villages.y',
            'conquers.prevpid', 'players.name AS old owner',
            'conquers.nextpid',
            'conquers.prevtid', 'tr1.name AS old tribe',
            'conquers.nexttid', 'tr2.name AS new tribe',
            'conquers.points',
            'conquers.timestamp'
        )->join('players', fn ($join) => $join->on('players.id', '=', 'conquers.prevpid')->where('players.wid', '=', $world))
            ->join('tribes AS tr1', fn ($join) => $join->on('tr1.id', '=', 'conquers.prevtid')->where('tr1.wid', '=', $world))
            ->join('tribes AS tr2', fn ($join) => $join->on('tr2.id', '=', 'conquers.nexttid')->where('tr2.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->where(function($query) use ($filter){
                $query->where('conquers.nname', 'like', $filter)
                    ->orWhere('players.nname', 'like', $filter);
            })
            ->where('conquers.prevpid', '!=', $id)
            ->where('conquers.nextpid', '=', $id)
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @param string $filter LIKE pattern for the names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator The tribe's takeovers, newest first, matched on the village, player and tribe names
     */
    public function ofTribe(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.x', 'villages.y',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid', 'tr1.name AS old tribe',
            'conquers.nexttid', 'tr2.name AS new tribe',
            'conquers.points',
            'conquers.timestamp'
        )->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->join('tribes AS tr1', fn ($join) => $join->on('tr1.id', '=', 'conquers.prevtid')->where('tr1.wid', '=', $world))
            ->join('tribes AS tr2', fn ($join) => $join->on('tr2.id', '=', 'conquers.nexttid')->where('tr2.wid', '=', $world))
            ->whereColumn('conquers.prevpid', '!=', 'conquers.nextpid')
            ->where('conquers.nextpid', '!=', 0)
            ->where(function($query) use ($id) {
                $query->where('conquers.prevtid', '=', $id)
                    ->orWhere('conquers.nexttid', '=', $id);
            })
            ->where(function($query) use ($filter){
                $query->where('conquers.nname', 'like', $filter)
                    ->orWhere('pl1.nname', 'like', $filter)
                    ->orWhere('pl2.nname', 'like', $filter)
                    ->orWhere('tr1.nname', 'like', $filter)
                    ->orWhere('tr2.nname', 'like', $filter);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @param string $filter LIKE pattern for the names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator Villages taken from the tribe, newest first, matched on the village, player and new tribe names
     */
    public function lossesOfTribe(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.x', 'villages.y',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid',
            'conquers.nexttid', 'tribes.name AS new tribe',
            'conquers.points',
            'conquers.timestamp',
        )->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->join('tribes', fn ($join) => $join->on('tribes.id', '=', 'conquers.nexttid')->where('tribes.wid', '=', $world))
            ->whereColumn('conquers.prevpid', '!=', 'conquers.nextpid')
            ->where('conquers.nextpid', '!=', 0)
            ->where('conquers.prevtid', '=', $id)
            ->where(function($query) use ($filter){
                $query->where('conquers.nname', 'like', $filter)
                    ->orWhere('pl1.nname', 'like', $filter)
                    ->orWhere('pl2.nname', 'like', $filter)
                    ->orWhere('tribes.nname', 'like', $filter);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @param string $filter LIKE pattern for the names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator Villages the tribe took, newest first, matched on the village, player and old tribe names
     */
    public function gainsOfTribe(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.x', 'villages.y',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid', 'tribes.name AS old tribe',
            'conquers.nexttid',
            'conquers.points',
            'conquers.timestamp'
        )->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->join('tribes', fn ($join) => $join->on('tribes.id', '=', 'conquers.prevtid')->where('tribes.wid', '=', $world))
            ->whereColumn('conquers.prevpid', '!=', 'conquers.nextpid')
            ->where('conquers.nextpid', '!=', 0)
            ->where('conquers.nexttid', '=', $id)
            ->where(function($query) use ($filter){
                $query->where('conquers.nname', 'like', $filter)
                    ->orWhere('pl1.nname', 'like', $filter)
                    ->orWhere('pl2.nname', 'like', $filter)
                    ->orWhere('tribes.nname', 'like', $filter);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @param string $filter LIKE pattern for the names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator Takeovers inside the tribe, newest first, matched on the village and player names
     */
    public function internalsOfTribe(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.x', 'villages.y',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid',
            'conquers.nexttid',
            'conquers.points',
            'conquers.timestamp'
        )->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->whereColumn('conquers.prevpid', '!=', 'conquers.nextpid')
            ->where('conquers.nextpid', '!=', 0)
            ->where('conquers.nexttid', '=', $id)
            ->where('conquers.prevtid', '=', $id)
            ->where(function($query) use ($filter){
                $query->where('conquers.nname', 'like', $filter)
                    ->orWhere('pl1.nname', 'like', $filter)
                    ->orWhere('pl2.nname', 'like', $filter);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Village's id
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator The village's takeovers, newest first
     */
    public function ofVillage(string $world, int $id, int $page, int $items): LengthAwarePaginator
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.name',
            'villages.x', 'villages.y',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid', 'tr1.name AS old tribe',
            'conquers.nexttid', 'tr2.name AS new tribe',
            'conquers.points',
            'conquers.timestamp'
        )->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->join('tribes AS tr1', fn ($join) => $join->on('tr1.id', '=', 'conquers.prevtid')->where('tr1.wid', '=', $world))
            ->join('tribes AS tr2', fn ($join) => $join->on('tr2.id', '=', 'conquers.nexttid')->where('tr2.wid', '=', $world))
            ->where('conquers.vid', '=', $id)
            ->whereColumn('conquers.prevpid', '!=', 'conquers.nextpid')
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return int Number of conquers of the player's villages, self-conquers included
     */
    public function countLostByPlayer(string $world, int $id): int
    {
        return Conquer::where('conquers.wid', $world)->where('prevpid', '=', $id)->count();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return int Number of conquers by the player, self-conquers included
     */
    public function countGainedByPlayer(string $world, int $id): int
    {
        return Conquer::where('conquers.wid', $world)->where('nextpid', '=', $id)->count();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return int Number of conquers of the tribe's villages, internals included
     */
    public function countLostByTribe(string $world, int $id): int
    {
        return Conquer::where('conquers.wid', $world)->where('prevtid', '=', $id)->count();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return int Number of conquers by the tribe, internals included
     */
    public function countGainedByTribe(string $world, int $id): int
    {
        return Conquer::where('conquers.wid', $world)->where('nexttid', '=', $id)->count();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return int Number of conquers inside the tribe
     */
    public function countInternalOfTribe(string $world, int $id): int
    {
        return Conquer::where('conquers.wid', $world)->where('prevtid', '=', $id)->where('nexttid', '=', $id)->count();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Village's id
     * @return int Number of times a player took the village from someone else
     */
    public function countTakeoversOfVillage(string $world, int $id): int
    {
        return Conquer::where('conquers.wid', $world)->where('vid', '=', $id)->whereColumn('prevpid', '!=', 'nextpid')->where('nextpid', '!=', 0)->count();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @return Collection The 5 latest conquers
     */
    public function latest5(string $world): Collection
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid', 'villages.name AS vname',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid', 'tr1.name AS old tribe',
            'conquers.nexttid', 'tr2.name AS new tribe',
            'conquers.timestamp',
        )->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->join('tribes AS tr1', fn ($join) => $join->on('tr1.id', '=', 'conquers.prevtid')->where('tr1.wid', '=', $world))
            ->join('tribes AS tr2', fn ($join) => $join->on('tr2.id', '=', 'conquers.nexttid')->where('tr2.wid', '=', $world))
            ->orderBy('timestamp', 'DESC')
            ->take(5)
            ->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return Collection The tribes the player took villages from: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function playerVsTribeGains(string $world, int $id): Collection
    {
        /**
         * Actual queries we want to execute, with :world and :id the bound values.
         * Ranks the tribes the player conquered villages from by number of conquers
         * (one CTE row each):
         *
         *   WITH pvt_gains AS
         *   (
         *       SELECT
         *           ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num,
         *           prevtid AS tid,
         *           COUNT(*) AS gains
         *       FROM conquers
         *       WHERE conquers.wid = :world AND nextpid = :id
         *       GROUP BY prevtid
         *       ORDER BY gains DESC
         *   )
         *
         * A separate "SELECT COUNT(*) FROM pvt_gains" (with the same CTE) gives the number of rows.
         *
         * With 6 rows or fewer, the best 6 are the result:
         *   WITH pvt_gains AS (...)
         *   SELECT pvt_gains.num AS num, tr.id AS id, tr.name AS name, pvt_gains.gains AS gains
         *   FROM pvt_gains
         *   INNER JOIN tribes AS tr ON tr.id = tid AND tr.wid = :world
         *   WHERE num BETWEEN 1 AND 6
         *   ORDER BY num;
         *
         * With more than 6, the remaining rows are summed into an "Other" row,
         * used as the first UNION operand (each side has its own copy of the CTE).
         * The final ORDER BY num puts "Other" after the best 6:
         *   WITH pvt_gains AS (...)
         *   SELECT 7 AS num, 0 AS id, 'Other' AS name, SUM(pvt_gains.gains) AS gains
         *   FROM pvt_gains
         *   WHERE num > 6
         *   UNION
         *   <the best 6 query above, without its ORDER BY>
         *   ORDER BY num;
         */

        $pvt_gains = Conquer::where('conquers.wid', $world)->select(
            DB::raw('ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num'),
            'prevtid AS tid',
            DB::raw('COUNT(*) AS gains')
        )->where('nextpid', '=', $id)
            ->groupBy('prevtid')
            ->orderBy('gains', 'DESC');

        $best6 = DB::table('pvt_gains')
        ->select(
            'pvt_gains.num AS num',
            'tr.id AS id',
            'tr.name AS name',
            'pvt_gains.gains AS gains'
        )->withExpression('pvt_gains', $pvt_gains)
            ->join('tribes AS tr', fn ($join) => $join->on('tr.id', '=', 'tid')->where('tr.wid', '=', $world))
            ->whereBetween('num', [1, 6]);
        
        $total = DB::table('pvt_gains')->withExpression('pvt_gains', $pvt_gains)->count();
        if($total<=6)
            $result = $best6->orderBy('num');
        else
        {
            $result = DB::table('pvt_gains')
                ->select(
                    DB::raw('
                        7 AS num,
                        0 AS id,
                        \'Other\' AS name,
                        SUM(pvt_gains.gains) AS gains
                    ')
                )->withExpression('pvt_gains', $pvt_gains)
                    ->where('num', '>', 6)
                    ->union($best6)
                    ->orderBy('num');
        }

        return $result->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return Collection The tribes that took the player's villages: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function playerVsTribeLosses(string $world, int $id): Collection
    {
        /**
         * Actual queries we want to execute, with :world and :id the bound values.
         * Ranks the tribes that conquered the player's villages by number of conquers
         * (one CTE row each):
         *
         *   WITH pvt_losses AS
         *   (
         *       SELECT
         *           ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num,
         *           nexttid AS tid,
         *           COUNT(*) AS losses
         *       FROM conquers
         *       WHERE conquers.wid = :world AND prevpid = :id
         *       GROUP BY nexttid
         *       ORDER BY losses DESC
         *   )
         *
         * A separate "SELECT COUNT(*) FROM pvt_losses" (with the same CTE) gives the number of rows.
         *
         * With 6 rows or fewer, the best 6 are the result:
         *   WITH pvt_losses AS (...)
         *   SELECT pvt_losses.num AS num, tr.id AS id, tr.name AS name, pvt_losses.losses AS losses
         *   FROM pvt_losses
         *   INNER JOIN tribes AS tr ON tr.id = tid AND tr.wid = :world
         *   WHERE num BETWEEN 1 AND 6
         *   ORDER BY num;
         *
         * With more than 6, the remaining rows are summed into an "Other" row,
         * used as the first UNION operand (each side has its own copy of the CTE).
         * The final ORDER BY num puts "Other" after the best 6:
         *   WITH pvt_losses AS (...)
         *   SELECT 7 AS num, 0 AS id, 'Other' AS name, SUM(pvt_losses.losses) AS losses
         *   FROM pvt_losses
         *   WHERE num > 6
         *   UNION
         *   <the best 6 query above, without its ORDER BY>
         *   ORDER BY num;
         */

        $pvt_losses = Conquer::where('conquers.wid', $world)->select(
            DB::raw('ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num'),
            'nexttid AS tid',
            DB::raw('COUNT(*) AS losses')
        )->where('prevpid', '=', $id)
            ->groupBy('nexttid')
            ->orderBy('losses', 'DESC');

        $best6 = DB::table('pvt_losses')
        ->select(
            'pvt_losses.num AS num',
            'tr.id AS id',
            'tr.name AS name',
            'pvt_losses.losses AS losses'
        )->withExpression('pvt_losses', $pvt_losses)
            ->join('tribes AS tr', fn ($join) => $join->on('tr.id', '=', 'tid')->where('tr.wid', '=', $world))
            ->whereBetween('num', [1, 6]);
        
            $total = DB::table('pvt_losses')->withExpression('pvt_losses', $pvt_losses)->count();
            if($total<=6)
            $result = $best6->orderBy('num');
        else
        {
            $result = DB::table('pvt_losses')
                ->select(
                    DB::raw('
                        7 AS num,
                        0 AS id,
                        \'Other\' AS name,
                        SUM(pvt_losses.losses) AS losses
                    ')
                )->withExpression('pvt_losses', $pvt_losses)
                    ->where('num', '>', 6)
                    ->union($best6)
                    ->orderBy('num');
        }

        return $result->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return Collection The players the player took villages from: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function playerVsPlayerGains(string $world, int $id): Collection
    {
        /**
         * Actual queries we want to execute, with :world and :id the bound values.
         * Ranks the players the player conquered villages from by number of conquers
         * (one CTE row each):
         *
         *   WITH pvp_gains AS
         *   (
         *       SELECT
         *           ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num,
         *           prevpid AS pid,
         *           COUNT(*) AS gains
         *       FROM conquers
         *       WHERE conquers.wid = :world AND nextpid = :id
         *       GROUP BY prevpid
         *       ORDER BY gains DESC
         *   )
         *
         * A separate "SELECT COUNT(*) FROM pvp_gains" (with the same CTE) gives the number of rows.
         *
         * With 6 rows or fewer, the best 6 are the result:
         *   WITH pvp_gains AS (...)
         *   SELECT pvp_gains.num AS num, pl.id AS id, pl.name AS name, pvp_gains.gains AS gains
         *   FROM pvp_gains
         *   INNER JOIN players AS pl ON pl.id = pid AND pl.wid = :world
         *   WHERE num BETWEEN 1 AND 6
         *   ORDER BY num;
         *
         * With more than 6, the remaining rows are summed into an "Other" row,
         * used as the first UNION operand (each side has its own copy of the CTE).
         * The final ORDER BY num puts "Other" after the best 6:
         *   WITH pvp_gains AS (...)
         *   SELECT 7 AS num, 0 AS id, 'Other' AS name, SUM(pvp_gains.gains) AS gains
         *   FROM pvp_gains
         *   WHERE num > 6
         *   UNION
         *   <the best 6 query above, without its ORDER BY>
         *   ORDER BY num;
         */
        
        $pvp_gains = Conquer::where('conquers.wid', $world)->select(
            DB::raw('ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num'),
            'prevpid AS pid',
            DB::raw('COUNT(*) AS gains')
        )->where('nextpid', '=', $id)
            ->groupBy('prevpid')
            ->orderBy('gains', 'DESC');

        $best6 = DB::table('pvp_gains')
            ->select(
                'pvp_gains.num AS num',
                'pl.id AS id',
                'pl.name AS name',
                'pvp_gains.gains AS gains'
            )->withExpression('pvp_gains', $pvp_gains)
                ->join('players AS pl', fn ($join) => $join->on('pl.id', '=', 'pid')->where('pl.wid', '=', $world))
                ->whereBetween('num', [1, 6]);
        
        $total = DB::table('pvp_gains')->withExpression('pvp_gains', $pvp_gains)->count();
        if($total<=6)
            $result = $best6->orderBy('num');
        else
        {
            $result = DB::table('pvp_gains')
                ->select(
                    DB::raw('
                        7 AS num,
                        0 AS id,
                        \'Other\' AS name,
                        SUM(pvp_gains.gains) AS gains
                    ')
                )->withExpression('pvp_gains', $pvp_gains)
                    ->where('num', '>', 6)
                    ->union($best6)
                    ->orderBy('num');
        }

        return $result->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return Collection The players that took the player's villages: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function playerVsPlayerLosses(string $world, int $id): Collection
    {
        /**
         * Actual queries we want to execute, with :world and :id the bound values.
         * Ranks the players that conquered the player's villages by number of conquers
         * (one CTE row each):
         *
         *   WITH pvp_losses AS
         *   (
         *       SELECT
         *           ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num,
         *           nextpid AS pid,
         *           COUNT(*) AS losses
         *       FROM conquers
         *       WHERE conquers.wid = :world AND prevpid = :id
         *       GROUP BY nextpid
         *       ORDER BY losses DESC
         *   )
         *
         * A separate "SELECT COUNT(*) FROM pvp_losses" (with the same CTE) gives the number of rows.
         *
         * With 6 rows or fewer, the best 6 are the result:
         *   WITH pvp_losses AS (...)
         *   SELECT pvp_losses.num AS num, pl.id AS id, pl.name AS name, pvp_losses.losses AS losses
         *   FROM pvp_losses
         *   INNER JOIN players AS pl ON pl.id = pid AND pl.wid = :world
         *   WHERE num BETWEEN 1 AND 6
         *   ORDER BY num;
         *
         * With more than 6, the remaining rows are summed into an "Other" row,
         * used as the first UNION operand (each side has its own copy of the CTE).
         * The final ORDER BY num puts "Other" after the best 6:
         *   WITH pvp_losses AS (...)
         *   SELECT 7 AS num, 0 AS id, 'Other' AS name, SUM(pvp_losses.losses) AS losses
         *   FROM pvp_losses
         *   WHERE num > 6
         *   UNION
         *   <the best 6 query above, without its ORDER BY>
         *   ORDER BY num;
         */

        $pvp_losses = Conquer::where('conquers.wid', $world)->select(
            DB::raw('ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num'),
            'nextpid AS pid',
            DB::raw('COUNT(*) AS losses')
        )->where('prevpid', '=', $id)
            ->groupBy('nextpid')
            ->orderBy('losses', 'DESC');
        
        $best6 = DB::table('pvp_losses')
            ->select(
                'pvp_losses.num AS num',
                'pl.id AS id',
                'pl.name AS name',
                'pvp_losses.losses AS losses'
            )->withExpression('pvp_losses', $pvp_losses)
                ->join('players AS pl', fn ($join) => $join->on('pl.id', '=', 'pid')->where('pl.wid', '=', $world))
                ->whereBetween('num', [1, 6]);

        $total = DB::table('pvp_losses')->withExpression('pvp_losses', $pvp_losses)->count();
        if($total<=6)
            $result = $best6->orderBy('num');
        else
        {
            $result = DB::table('pvp_losses')
                ->select(
                    DB::raw('
                        7 AS num,
                        0 AS id,
                        \'Other\' AS name,
                        SUM(pvp_losses.losses) AS losses
                    ')
                )->withExpression('pvp_losses', $pvp_losses)
                    ->where('num', '>', 6)
                    ->union($best6)
                    ->orderBy('num');
        }

        return $result->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return Collection The tribes the tribe took villages from: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function tribeVsTribeGains(string $world, int $id): Collection
    {
        /**
         * Actual queries we want to execute, with :world and :id the bound values.
         * Ranks the tribes the tribe conquered villages from by number of conquers
         * (one CTE row each):
         *
         *   WITH tvt_gains AS
         *   (
         *       SELECT
         *           ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num,
         *           prevtid AS tid,
         *           COUNT(*) AS gains
         *       FROM conquers
         *       WHERE conquers.wid = :world AND nexttid = :id
         *       GROUP BY prevtid
         *       ORDER BY gains DESC
         *   )
         *
         * A separate "SELECT COUNT(*) FROM tvt_gains" (with the same CTE) gives the number of rows.
         *
         * With 6 rows or fewer, the best 6 are the result:
         *   WITH tvt_gains AS (...)
         *   SELECT tvt_gains.num AS num, tr.id AS id, tr.name AS name, tvt_gains.gains AS gains
         *   FROM tvt_gains
         *   INNER JOIN tribes AS tr ON tr.id = tid AND tr.wid = :world
         *   WHERE num BETWEEN 1 AND 6
         *   ORDER BY num;
         *
         * With more than 6, the remaining rows are summed into an "Other" row,
         * used as the first UNION operand (each side has its own copy of the CTE).
         * The final ORDER BY num puts "Other" after the best 6:
         *   WITH tvt_gains AS (...)
         *   SELECT 7 AS num, 0 AS id, 'Other' AS name, SUM(tvt_gains.gains) AS gains
         *   FROM tvt_gains
         *   WHERE num > 6
         *   UNION
         *   <the best 6 query above, without its ORDER BY>
         *   ORDER BY num;
         */

        $tvt_gains = Conquer::where('conquers.wid', $world)->select(
            DB::raw('ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num'),
            'prevtid AS tid',
            DB::raw('COUNT(*) AS gains')
        )->where('nexttid', '=', $id)
            ->groupBy('prevtid')
            ->orderBy('gains', 'DESC');

        $best6 = DB::table('tvt_gains')
        ->select(
            'tvt_gains.num AS num',
            'tr.id AS id',
            'tr.name AS name',
            'tvt_gains.gains AS gains'
        )->withExpression('tvt_gains', $tvt_gains)
            ->join('tribes AS tr', fn ($join) => $join->on('tr.id', '=', 'tid')->where('tr.wid', '=', $world))
            ->whereBetween('num', [1, 6]);
        
        $total = DB::table('tvt_gains')->withExpression('tvt_gains', $tvt_gains)->count();
        if($total<=6)
            $result = $best6->orderBy('num');
        else
        {
            $result = DB::table('tvt_gains')
                ->select(
                    DB::raw('
                        7 AS num,
                        0 AS id,
                        \'Other\' AS name,
                        SUM(tvt_gains.gains) AS gains
                    ')
                )->withExpression('tvt_gains', $tvt_gains)
                    ->where('num', '>', 6)
                    ->union($best6)
                    ->orderBy('num');
        }

        return $result->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return Collection The tribes that took the tribe's villages: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function tribeVsTribeLosses(string $world, int $id): Collection
    {
        /**
         * Actual queries we want to execute, with :world and :id the bound values.
         * Ranks the tribes that conquered the tribe's villages by number of conquers
         * (one CTE row each):
         *
         *   WITH tvt_losses AS
         *   (
         *       SELECT
         *           ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num,
         *           nexttid AS tid,
         *           COUNT(*) AS losses
         *       FROM conquers
         *       WHERE conquers.wid = :world AND prevtid = :id
         *       GROUP BY nexttid
         *       ORDER BY losses DESC
         *   )
         *
         * A separate "SELECT COUNT(*) FROM tvt_losses" (with the same CTE) gives the number of rows.
         *
         * With 6 rows or fewer, the best 6 are the result:
         *   WITH tvt_losses AS (...)
         *   SELECT tvt_losses.num AS num, tr.id AS id, tr.name AS name, tvt_losses.losses AS losses
         *   FROM tvt_losses
         *   INNER JOIN tribes AS tr ON tr.id = tid AND tr.wid = :world
         *   WHERE num BETWEEN 1 AND 6
         *   ORDER BY num;
         *
         * With more than 6, the remaining rows are summed into an "Other" row,
         * used as the first UNION operand (each side has its own copy of the CTE).
         * The final ORDER BY num puts "Other" after the best 6:
         *   WITH tvt_losses AS (...)
         *   SELECT 7 AS num, 0 AS id, 'Other' AS name, SUM(tvt_losses.losses) AS losses
         *   FROM tvt_losses
         *   WHERE num > 6
         *   UNION
         *   <the best 6 query above, without its ORDER BY>
         *   ORDER BY num;
         */

        $tvt_losses = Conquer::where('conquers.wid', $world)->select(
            DB::raw('ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num'),
            'nexttid AS tid',
            DB::raw('COUNT(*) AS losses')
        )->where('prevtid', '=', $id)
            ->groupBy('nexttid')
            ->orderBy('losses', 'DESC');

        $best6 = DB::table('tvt_losses')
        ->select(
            'tvt_losses.num AS num',
            'tr.id AS id',
            'tr.name AS name',
            'tvt_losses.losses AS losses'
        )->withExpression('tvt_losses', $tvt_losses)
            ->join('tribes AS tr', fn ($join) => $join->on('tr.id', '=', 'tid')->where('tr.wid', '=', $world))
            ->whereBetween('num', [1, 6]);
        
        $total = DB::table('tvt_losses')->withExpression('tvt_losses', $tvt_losses)->count();
        if($total<=6)
            $result = $best6->orderBy('num');
        else
        {
            $result = DB::table('tvt_losses')
                ->select(
                    DB::raw('
                        7 AS num,
                        0 AS id,
                        \'Other\' AS name,
                        SUM(tvt_losses.losses) AS losses
                    ')
                )->withExpression('tvt_losses', $tvt_losses)
                    ->where('num', '>', 6)
                    ->union($best6)
                    ->orderBy('num');
        }

        return $result->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return Collection The players the tribe took villages from: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function tribeVsPlayerGains(string $world, int $id): Collection
    {
        /**
         * Actual queries we want to execute, with :world and :id the bound values.
         * Ranks the players the tribe conquered villages from by number of conquers
         * (one CTE row each):
         *
         *   WITH tvp_gains AS
         *   (
         *       SELECT
         *           ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num,
         *           prevpid AS pid,
         *           COUNT(*) AS gains
         *       FROM conquers
         *       WHERE conquers.wid = :world AND nexttid = :id
         *       GROUP BY prevpid
         *       ORDER BY gains DESC
         *   )
         *
         * A separate "SELECT COUNT(*) FROM tvp_gains" (with the same CTE) gives the number of rows.
         *
         * With 6 rows or fewer, the best 6 are the result:
         *   WITH tvp_gains AS (...)
         *   SELECT tvp_gains.num AS num, pl.id AS id, pl.name AS name, tvp_gains.gains AS gains
         *   FROM tvp_gains
         *   INNER JOIN players AS pl ON pl.id = pid AND pl.wid = :world
         *   WHERE num BETWEEN 1 AND 6
         *   ORDER BY num;
         *
         * With more than 6, the remaining rows are summed into an "Other" row,
         * used as the first UNION operand (each side has its own copy of the CTE).
         * The final ORDER BY num puts "Other" after the best 6:
         *   WITH tvp_gains AS (...)
         *   SELECT 7 AS num, 0 AS id, 'Other' AS name, SUM(tvp_gains.gains) AS gains
         *   FROM tvp_gains
         *   WHERE num > 6
         *   UNION
         *   <the best 6 query above, without its ORDER BY>
         *   ORDER BY num;
         */
        
        $tvp_gains = Conquer::where('conquers.wid', $world)->select(
            DB::raw('ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num'),
            'prevpid AS pid',
            DB::raw('COUNT(*) AS gains')
        )->where('nexttid', '=', $id)
            ->groupBy('prevpid')
            ->orderBy('gains', 'DESC');

        $best6 = DB::table('tvp_gains')
            ->select(
                'tvp_gains.num AS num',
                'pl.id AS id',
                'pl.name AS name',
                'tvp_gains.gains AS gains'
            )->withExpression('tvp_gains', $tvp_gains)
                ->join('players AS pl', fn ($join) => $join->on('pl.id', '=', 'pid')->where('pl.wid', '=', $world))
                ->whereBetween('num', [1, 6]);
        
        $total = DB::table('tvp_gains')->withExpression('tvp_gains', $tvp_gains)->count();
        if($total<=6)
            $result = $best6->orderBy('num');
        else
        {
            $result = DB::table('tvp_gains')
                ->select(
                    DB::raw('
                        7 AS num,
                        0 AS id,
                        \'Other\' AS name,
                        SUM(tvp_gains.gains) AS gains
                    ')
                )->withExpression('tvp_gains', $tvp_gains)
                    ->where('num', '>', 6)
                    ->union($best6)
                    ->orderBy('num');
        }

        return $result->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return Collection The players that took the tribe's villages: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function tribeVsPlayerLosses(string $world, int $id): Collection
    {
        /**
         * Actual queries we want to execute, with :world and :id the bound values.
         * Ranks the players that conquered the tribe's villages by number of conquers
         * (one CTE row each):
         *
         *   WITH tvp_losses AS
         *   (
         *       SELECT
         *           ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num,
         *           nextpid AS pid,
         *           COUNT(*) AS losses
         *       FROM conquers
         *       WHERE conquers.wid = :world AND prevtid = :id
         *       GROUP BY nextpid
         *       ORDER BY losses DESC
         *   )
         *
         * A separate "SELECT COUNT(*) FROM tvp_losses" (with the same CTE) gives the number of rows.
         *
         * With 6 rows or fewer, the best 6 are the result:
         *   WITH tvp_losses AS (...)
         *   SELECT tvp_losses.num AS num, pl.id AS id, pl.name AS name, tvp_losses.losses AS losses
         *   FROM tvp_losses
         *   INNER JOIN players AS pl ON pl.id = pid AND pl.wid = :world
         *   WHERE num BETWEEN 1 AND 6
         *   ORDER BY num;
         *
         * With more than 6, the remaining rows are summed into an "Other" row,
         * used as the first UNION operand (each side has its own copy of the CTE).
         * The final ORDER BY num puts "Other" after the best 6:
         *   WITH tvp_losses AS (...)
         *   SELECT 7 AS num, 0 AS id, 'Other' AS name, SUM(tvp_losses.losses) AS losses
         *   FROM tvp_losses
         *   WHERE num > 6
         *   UNION
         *   <the best 6 query above, without its ORDER BY>
         *   ORDER BY num;
         */

        $tvp_losses = Conquer::where('conquers.wid', $world)->select(
            DB::raw('ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num'),
            'nextpid AS pid',
            DB::raw('COUNT(*) AS losses')
        )->where('prevtid', '=', $id)
            ->groupBy('nextpid')
            ->orderBy('losses', 'DESC');
        
        $best6 = DB::table('tvp_losses')
            ->select(
                'tvp_losses.num AS num',
                'pl.id AS id',
                'pl.name AS name',
                'tvp_losses.losses AS losses'
            )->withExpression('tvp_losses', $tvp_losses)
                ->join('players AS pl', fn ($join) => $join->on('pl.id', '=', 'pid')->where('pl.wid', '=', $world))
                ->whereBetween('num', [1, 6]);

        $total = DB::table('tvp_losses')->withExpression('tvp_losses', $tvp_losses)->count();
        if($total<=6)
            $result = $best6->orderBy('num');
        else
        {
            $result = DB::table('tvp_losses')
                ->select(
                    DB::raw('
                        7 AS num,
                        0 AS id,
                        \'Other\' AS name,
                        SUM(tvp_losses.losses) AS losses
                    ')
                )->withExpression('tvp_losses', $tvp_losses)
                    ->where('num', '>', 6)
                    ->union($best6)
                    ->orderBy('num');
        }

        return $result->get();
    }
}
