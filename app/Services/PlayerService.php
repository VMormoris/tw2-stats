<?php

namespace App\Services;

use App\Models\Conquer;
use App\Models\Player;
use App\Models\PlayerHistory;
use App\Models\Village;
use App\Models\TribeChange;
use App\Repositories\History;

use Illuminate\Support\Facades\DB;

/**
 * Class for handling player logic on our app
 */
class PlayerService
{

    /**
     * Getter for a subset of players' leaderboard
     * @param string $world Name of the world we are intrested
     * @param string $filter The filter that will be use to check for matching name
     * @param int $offset Number of top players that will be skipped
     * @param int $items Number of players that will be showned on the leaderboard
     * @return array json object containing the leaderboards records
     */
    public function leaderboard(string $world, string $filter, int $offset, int $items): array
    {
        //"Prepare" query for future use
        $players = Player::where('players.wid', $world)->select(
            'players.rankno',
            'players.id',
            'players.name AS name',
            'players.tid', 'tribes.name AS tname',
            'players.villages',
            'players.points',
            'players.offbash', 'players.defbash', 'players.totalbash',
            'players.vp'
        )->join('tribes', fn ($join) => $join->on('tribes.id', '=', 'players.tid')->where('tribes.wid', '=', $world))
            ->where('players.id', '!=', 0)
            ->where('players.nname', 'like', $filter)
            ->orderBy('players.rankno', 'ASC');
        
        //Execute query and get the required results
        $count = $players->count();
        $players = $players->skip($offset)->take($items)->get();

        //Yesterday's comparison values: every field is its own MAX over the values the
        //player held from yesterday 00:00 to 23:00, the value carried in from before 00:00
        //included, so the fields are not one snapshot
        $start = now()->subDays(1)->format('Y-m-d 00:00:00');
        $end = now()->subDays(1)->format('Y-m-d 23:00:00');
        $ids = DB::table('players')->select('id')->where('players.wid', $world)
            ->where('nname', 'like', $filter)
            ->where('id', '!=', 0)
            ->orderBy('rankno', 'ASC')
            ->skip($offset)
            ->take($items);
        $details = History::players($world)->held($ids, ['rankno', 'points', 'villages', 'offbash', 'defbash', 'totalbash', 'vp'], $start, $end)->select(
            'pid AS id',
            DB::raw('MAX(rankno) AS oldrank, MAX(points) AS oldpoints, MAX(villages) AS oldvillages, MAX(offbash) AS oldoffbash, MAX(defbash) AS olddefbash, MAX(totalbash) AS oldtotalbash, MAX(vp) AS oldvp')
        )->groupBy('pid')
            ->get();

        return array('total' => $count, 'data' => $players, 'details' => $details);
    }

    /**
     * Getter for all the data need it for player's overview page
     * @param string $world Name of the world that we are intrested
     * @param int $id Player's id
     * @return array json object containing player's overview
     */
    public function overview(string $world, int $id): array
    {
        //Basic players information
        $player = Player::where('players.wid', $world)->select(
            'players.rankno',
            'players.name AS name',
            'players.tid', 'tribes.name AS tname',
            'players.points',
            'players.villages',
            'players.offbash', 'players.defbash', 'players.totalbash',
            'players.vp'
        )->join('tribes', fn ($join) => $join->on('tribes.id', '=', 'players.tid')->where('tribes.wid', '=', $world))
            ->where('players.id', '=', $id)->get()[0];
        
        //Extra information
        $player['tchanges'] = TribeChange::where('tribe_changes.wid', $world)->where('pid', '=', $id)->whereColumn('prevtid', '!=', 'nexttid')->count();
        $losses = Conquer::where('conquers.wid', $world)->where('prevpid', '=', $id)->count();
        $gains = Conquer::where('conquers.wid', $world)->where('nextpid', '=', $id)->count();
        $player['conquers'] = array('losses' => $losses, 'gains' => $gains);

        //Get history data for graphs: the values at every hour of the past 3 days (the
        //last held value carried forward, up to the last dump the player was in) and,
        //for the villages, the values at the last 8 midnights
        $history = History::players($world)->hourly([$id], [
            'points',
            'rankno',
            'offbash', 'defbash', 'totalbash'
        ], now()->subDays(3))
            ->orderBy('timestamp')->get();

        $villages = History::players($world)->daily($id, ['villages'], 8);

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
     * @param int $offset Number of history records that will be skipped
     * @param int $items Number of history records that will be returned
     * @return array json object containing records of player's history
     */
    public function history(string $world, int $id, int $offset, int $items): array
    {
        //"Prepare" query for player's history
        $history = PlayerHistory::where('players_history.wid', $world)->select(
            'players_history.tid', 'tribes.name AS new tribe',
            'players_history.villages',
            'players_history.points',
            'players_history.offbash', 'players_history.defbash', 'players_history.totalbash',
            'players_history.rankno',
            'players_history.vp',
            'players_history.timestamp' 
        )->join('tribes', fn ($join) => $join->on('tribes.id', '=', 'players_history.tid')->where('tribes.wid', '=', $world))
            ->where('players_history.pid', '=', $id)
            ->orderBy('players_history.timestamp', 'DESC');
        
        //Execute query
        $count = $history->count();
        $history = $history->skip($offset)->take($items + 1)->get();

        return array('total' => $count, 'data' => $history);
    }

    /**
     * Getter for player's conquers
     * @param string $world Name of the world that we are intrested for
     * @param int $id Player's id
     * @param string $show Type of conquers that must be returned
     * @param string $filter Filter for to check for matching village's or player's name
     * @param int $offset Number of records that will be skipped
     * @param int $items Number of records that will be returned
     * @return array json object containing player's conquers
     */
    public function conquers(string $world, int $id, string $show, string $filter, int $offset, int $items)
    {        
        if($show === 'all')
            return $this->all($world, $id, $filter, $offset, $items);
        else if($show === 'losses')
            return $this->losses($world, $id, $filter, $offset, $items);
        else if($show === 'gains')
            return $this->gains($world, $id, $filter, $offset, $items);
        else
            return array('error' => 'Use of unrecognized show parameter');
    }

    /**
     * Getter for a subset of player's villages
     * @param string $world Name of the world we are intrested
     * @param int $id Player's id
     * @param string $filter Filter that will be use to check for matching village name
     * @param int $offset Number of villages that will be skipped
     * @param int $items Number of villages that will be returned
     * @return array json object containing villages records
     */
    public function villages(string $world, int $id, string $filter, int $offset, int $items) : array
    {
        //"Prepare" query for player's villages
        $villages = Village::where('villages.wid', $world)->select(
            'id',
            'name',
            'x', 'y',
            'points',
            'provname'
        )->where('nname', 'like', $filter)
            ->where('pid', '=', $id)
            ->orderBy('id', 'ASC');
        
        //Execute queries
        $total = $villages->count();
        $villages = $villages->skip($offset)->take($items)->get();
    
        return array('total' => $total, 'data' => $villages);
    }

    /**
     * Getter for player's conquers of all types
     * @param string $world Name of the world we are intrested
     * @param int $id Player's id
     * @param string $filter Filter to check for matching village's or player's name
     * @param int $offset Number of records that will be skipped
     * @param int $items Number of records that will be returned 
     * @return array json object containing conquers of all types
     */
    private function all(string $world, int $id, string $filter, int $offset, int $items): array
    {
        //"Prepare" conquers query
        $conquers = Conquer::where('conquers.wid', $world)->select(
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
            ->orderBy('conquers.id', 'ASC');
        
        //Execute queries
        $count = $conquers->count();
        $conquers = $conquers->skip($offset)->take($items)->get();

        return array('all' => array('total' => $count, 'data' => $conquers));
    }

    /**
     * Getter for player's losses
     * @param string $world Name of the world we are intrested
     * @param int $id Player's id
     * @param string $filter Filter to check for matching village's or player's name
     * @param int $offset Number of records that will be skipped
     * @param int $items Number of records that will be returned 
     * @return array json object containing losses
     */
    private function losses(string $world, int $id, string $filter, int $offset, int $items): array
    {
        //"Prepare" losses query
        $losses = Conquer::where('conquers.wid', $world)->select(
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
            ->orderBy('conquers.id', 'ASC');
        
        //Executre queries
        $count = $losses->count();
        $losses = $losses->skip($offset)->take($items)->get();

        return array('losses' => array('total' => $count, 'data' => $losses));
    }

    /**
     * Getter for player's gains
     * @param string $world Name of the world we are intrested
     * @param int $id Player's id
     * @param string $filter Filter to check for matching village's or player's name
     * @param int $offset Number of records that will be skipped
     * @param int $items Number of records that will be returned 
     * @return array json object containing gains
     */
    private function gains(string $world, int $id, string $filter, int $offset, int $items): array
    {
        //"Prepare" gains query
        $gains = Conquer::where('conquers.wid', $world)->select(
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
            ->orderBy('conquers.id', 'ASC');
        
        //Execute queries
        $count = $gains->count();
        $gains = $gains->skip($offset)->take($items)->get();

        return array('gains' => array('total' => $count, 'data' => $gains));
    }

    /**
     * Getter for tribe changes
     * @param string $world Name of the world we are intrested
     * @param int $id Player's id
     * @param int $offset Number of records that will be skipped
     * @param int $items Number of records that will be returned
     * @return array json object containing Tribe Change's of players
     */
    public function changes(string $world, int $id, int $offset, int $items)
    {
        //"Prepare" tribe changes query
        $changes = TribeChange::where('tribe_changes.wid', $world)->select(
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
            ->where('tribe_changes.pid', '=', $id)
            ->orderBy('tribe_changes.timestamp', 'DESC');
        
        //Execute queries
        $count = $changes->count();
        $changes = $changes->skip($offset)->take($items)->get();

        return array('total' => $count, 'data' => $changes);
    }

    /**
     * Getter for player's conquers stats
     * @param string $world Name of the world we intrested
     * @param int $id Player's id
     * @param string $spec Specification for the stats we are intrested
     * @return array json object containing stats
     */
    public function stats(string $world, int $id, string $spec)
    {
        if($spec === 'gvt')
            return $this->pvt_gains($world, $id);
        else if($spec === 'lvt')
            return $this->pvt_losses($world, $id);
        else if($spec === 'gvp')
            return $this->pvp_gains($world, $id);
        else if($spec === 'lvp')
            return $this->pvp_losses($world, $id);
        else
            return array('error' => 'Use of unrecognized stats specification');
    }

    /**
     * Getter for Player VS Tribe gains stats
     * @param string $world Name of the world we intrested
     * @param int $id Player's id
     * @return array json object containing stats
     */
    private function pvt_gains(string $world, int $id)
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

        return array('gvt' => $result->get());
    }

    /**
     * Getter for Player VS Tribe losses stats
     * @param string $world Name of the world we intrested
     * @param int $id Player's id
     * @return array json object containing stats
     */
    private function pvt_losses(string $world, int $id)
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
        return array('lvt' => $result->get());
    }

    /**
     * Getter for Player VS Player gains stats
     * @param string $world Name of the world we intrested
     * @param int $id Player's id
     * @return array json object containing stats
     */
    private function pvp_gains(string $world, int $id)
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
        return array('gvp' => $result->get());
    }
    
    /**
     * Getter for Player VS Player losses stats
     * @param string $world Name of the world we intrested
     * @param int $id Player's id
     * @return array json object containing stats
     */
    private function pvp_losses(string $world, int $id)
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
        return array('lvp' => $result->get());
    }

    /**
     * Getter for player's name
     * @param string $world Name of the world we are intrested
     * @param int $id Player's id
     * @return array json object containing player's name
     */
    public function name(string $world, int $id)
    {
        $result = Player::where('players.wid', $world)->select('name')->where('id', '=', $id)->get()[0];
        return array('name' => $result['name']);
    }
}