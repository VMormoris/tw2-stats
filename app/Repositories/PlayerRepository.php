<?php

namespace App\Repositories;

use App\Models\Player;
use App\Models\PlayerHistory;
use App\Repositories\Concerns\MatchesNames;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Queries on the players and players_history tables
 */
class PlayerRepository
{
    use MatchesNames;

    /**
     * @param string $world Name of the world (in game ID)
     * @param string $filter Text to look for in players' names
     * @param int $page Number of the page
     * @param int $items Number of players per page
     * @return LengthAwarePaginator The players by rank, with their tribe's name, Barbarians left out
     */
    public function leaderboard(string $world, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Player::where('players.wid', $world)->select(
            'players.rankno',
            'players.id',
            'players.name AS name',
            'players.tid', 'tribes.name AS tname',
            'players.villages',
            'players.points',
            'players.offbash', 'players.defbash', 'players.totalbash',
            'players.vp'
        )->join('tribes', fn ($join) => $join->on('tribes.id', '=', 'players.tid')->where('tribes.wid', '=', $world))
            ->where('players.id', '<>', 0)
            ->whereLike('players.nname', $filter, caseSensitive: true)
            ->orderBy('players.rankno', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * Comparison values for a page of the leaderboard: every field is its own MAX over
     * the values the player held from $start to $end, the value carried in from before
     * $start included, so the fields are not one snapshot
     * @param string $world Name of the world (in game ID)
     * @param string $filter Text to look for in players' names
     * @param int $page Number of the page
     * @param int $items Number of players per page
     * @param string $start Start of the period
     * @param string $end End of the period
     * @return Collection One row per player, with the values as oldrank, oldpoints, etc.
     */
    public function leaderboardYesterday(string $world, string $filter, int $page, int $items, string $start, string $end): Collection
    {
        $filter = $this->contains($filter);

        $ids = DB::table('players')->select('id')->where('players.wid', $world)
            ->whereLike('nname', $filter, caseSensitive: true)
            ->where('id', '<>', 0)
            ->orderBy('rankno', 'ASC')
            ->forPage($page, $items);
        return $this->held($world, $ids, $start, $end);
    }

    /**
     * Comparison values for a page of a tribe's members, as leaderboardYesterday()
     * gives them for a page of the leaderboard
     * @param string $world Name of the world (in game ID)
     * @param int $tid Tribe's id
     * @param string $filter Text to look for in players' names
     * @param int $page Number of the page
     * @param int $items Number of players per page
     * @param string $start Start of the period
     * @param string $end End of the period
     * @return Collection One row per player, with the values as oldrank, oldpoints, etc.
     */
    public function ofTribeYesterday(string $world, int $tid, string $filter, int $page, int $items, string $start, string $end): Collection
    {
        $filter = $this->contains($filter);

        $ids = DB::table('players')->select('id')->where('players.wid', $world)
            ->where('tid', '=', $tid)
            ->whereLike('nname', $filter, caseSensitive: true)
            ->orderBy('rankno', 'ASC')
            ->forPage($page, $items);
        return $this->held($world, $ids, $start, $end);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param QueryBuilder $ids Ids of the players
     * @param string $start Start of the period
     * @param string $end End of the period
     * @return Collection One row per player, with the MAX of every field they held from $start to $end
     */
    private function held(string $world, QueryBuilder $ids, string $start, string $end): Collection
    {
        return History::players($world)->held($ids, ['rankno', 'points', 'villages', 'offbash', 'defbash', 'totalbash', 'vp'], $start, $end)->select(
            'pid AS id',
            DB::raw('MAX(rankno) AS oldrank, MAX(points) AS oldpoints, MAX(villages) AS oldvillages, MAX(offbash) AS oldoffbash, MAX(defbash) AS olddefbash, MAX(totalbash) AS oldtotalbash, MAX(vp) AS oldvp')
        )->groupBy('pid')
            ->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return Player The player with their tribe's name
     */
    public function overview(string $world, int $id): Player
    {
        return Player::where('players.wid', $world)->select(
            'players.rankno',
            'players.name AS name',
            'players.tid', 'tribes.name AS tname',
            'players.points',
            'players.villages',
            'players.offbash', 'players.defbash', 'players.totalbash',
            'players.vp'
        )->join('tribes', fn ($join) => $join->on('tribes.id', '=', 'players.tid')->where('tribes.wid', '=', $world))
            ->where('players.id', '=', $id)->first();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @param CarbonInterface $after Start of the period, not included
     * @return Collection The player's points, rank and bash points at every hour after $after,
     *                    the last held value carried forward up to the last dump the player was in
     */
    public function hourly(string $world, int $id, CarbonInterface $after): Collection
    {
        return History::players($world)->hourly([$id], [
            'points',
            'rankno',
            'offbash', 'defbash', 'totalbash'
        ], $after)
            ->orderBy('timestamp')->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return Collection The player's villages at the last 8 midnights up to the last dump the player was in
     */
    public function dailyVillages(string $world, int $id): Collection { return History::players($world)->daily($id, ['villages'], 8); }

    /**
     * Each page also carries the first row of the next page, so that its last row can
     * show what changed. total leaves that row out.
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @param int $page Number of the page
     * @param int $items Number of records per page
     * @return LengthAwarePaginator The player's history, newest first, with the tribe's name
     */
    public function history(string $world, int $id, int $page, int $items): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            $this->historyQuery($world, $id)->forPage($page, $items)->take($items + 1)->get(),
            $this->historyQuery($world, $id)->count(),
            $items,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        )->withQueryString();
    }

    private function historyQuery(string $world, int $id): Builder
    {
        return PlayerHistory::where('players_history.wid', $world)->select(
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
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $tid Tribe's id
     * @param string $filter Text to look for in players' names
     * @param int $page Number of the page
     * @param int $items Number of players per page
     * @return LengthAwarePaginator The tribe's members by rank
     */
    public function ofTribe(string $world, int $tid, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Player::where('players.wid', $world)->select(
            'id',
            'name',
            'points',
            'offbash', 'defbash', 'totalbash',
            'rankno',
            'villages',
            'vp'
        )->where('tid', '=', $tid)
            ->whereLike('nname', $filter, caseSensitive: true)
            ->orderBy('rankno', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @return Collection The 5 top players, Barbarians left out
     */
    public function top5(string $world): Collection
    {
        return Player::where('players.wid', $world)->select(
            'rankno',
            'id',
            'name',
            'points',
            'villages',
            'vp'
        )->where('id', '<>', 0)
            ->orderBy('rankno')
            ->take(5)
            ->get();
    }

    /**
     * The rank at every hour after $after of the players ranked 5 or better now, rebuilt
     * from their history (carried forward up to the last dump each was in). Only
     * rankno <= 5 is checked, not the filters of top5()
     * @param string $world Name of the world (in game ID)
     * @param CarbonInterface $after Start of the period, not included
     * @return Collection The ranks, by time
     */
    public function top5RankHistory(string $world, CarbonInterface $after): Collection
    {
        $top5 = DB::table('players')->select('id')->where('players.wid', $world)->where('rankno', '<=', 5);
        return History::players($world)->hourly($top5, ['pid AS id', 'rankno'], $after)
            ->orderBy('timestamp')
            ->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return ?string The player's name
     */
    public function name(string $world, int $id): ?string { return Player::where('players.wid', $world)->where('id', '=', $id)->value('name'); }
}
