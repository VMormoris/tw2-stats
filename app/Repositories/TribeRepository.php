<?php

namespace App\Repositories;

use App\Models\Tribe;
use App\Models\TribeHistory;
use App\Repositories\Concerns\MatchesNames;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Queries on the tribes and tribes_history tables
 */
class TribeRepository
{
    use MatchesNames;

    /**
     * @param string $world Name of the world (in game ID)
     * @param string $filter Text to look for in tribes' names
     * @param int $page Number of the page
     * @param int $items Number of tribes per page
     * @return LengthAwarePaginator The active tribes by rank, tribe 0 left out
     */
    public function leaderboard(string $world, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Tribe::where('tribes.wid', $world)->select(
            'rankno',
            'id',
            'name',
            'tag',
            'members',
            'villages',
            'points',
            'offbash', 'defbash', 'totalbash',
            'vp'
        )->whereLike('nname', $filter, caseSensitive: true)
            ->where('active', '=', true)
            ->where('id', '<>', 0)
            ->orderBy('rankno', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * Comparison values for a page of the leaderboard: every field is its own MAX over
     * the values the tribe held from $start to $end, the value carried in from before
     * $start included, so the fields are not one snapshot
     * @param string $world Name of the world (in game ID)
     * @param string $filter Text to look for in tribes' names
     * @param int $page Number of the page
     * @param int $items Number of tribes per page
     * @param string $start Start of the period
     * @param string $end End of the period
     * @return Collection One row per tribe, with the values as oldrank, oldpoints, etc.
     */
    public function leaderboardYesterday(string $world, string $filter, int $page, int $items, string $start, string $end): Collection
    {
        $filter = $this->contains($filter);

        $ids = DB::table('tribes')->select('id')->where('tribes.wid', $world)
            ->whereLike('nname', $filter, caseSensitive: true)
            ->where('active', '=', true)
            ->where('id', '<>', 0)
            ->orderBy('rankno', 'ASC')
            ->forPage($page, $items);
        return History::tribes($world)->held($ids, ['rankno', 'points', 'members', 'villages', 'offbash', 'defbash', 'totalbash', 'vp'], $start, $end)->select(
            'tid AS id',
            DB::raw('MAX(rankno) AS oldrank, MAX(points) AS oldpoints, MAX(members) AS oldmembers, MAX(villages) AS oldvillages, MAX(offbash) AS oldoffbash, MAX(defbash) AS olddefbash, MAX(totalbash) AS oldtotalbash, MAX(vp) AS oldvp')
        )->groupBy('tid')
            ->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return Tribe The tribe's current values
     */
    public function overview(string $world, int $id): Tribe
    {
        return Tribe::where('tribes.wid', $world)->select(
            'rankno',
            'name',
            'points',
            'members',
            'villages',
            'offbash', 'defbash', 'totalbash',
            'vp'
        )->where('id', '=', $id)->first();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @param CarbonInterface $after Start of the period, not included
     * @return Collection The tribe's points, rank and bash points at every hour after $after,
     *                    the last held value carried forward up to the last dump the tribe was in
     */
    public function hourly(string $world, int $id, CarbonInterface $after): Collection
    {
        return History::tribes($world)->hourly([$id], [
            'points',
            'rankno',
            'offbash', 'defbash', 'totalbash'
        ], $after)
            ->orderBy('timestamp')
            ->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return Collection The tribe's villages at the last 8 midnights up to the last dump the tribe was in
     */
    public function dailyVillages(string $world, int $id): Collection { return History::tribes($world)->daily($id, ['villages'], 8); }

    /**
     * Each page also carries the first row of the next page, so that its last row can
     * show what changed. total leaves that row out.
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @param int $page Number of the page
     * @param int $items Number of records per page
     * @return LengthAwarePaginator The tribe's history, newest first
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
        return TribeHistory::where('tribes_history.wid', $world)->select(
            'tid',
            'members',
            'villages',
            'points',
            'offbash', 'defbash', 'totalbash',
            'rankno',
            'vp',
            'timestamp'
        )->where('tid', '=', $id)
            ->orderBy('timestamp', 'DESC')
            ->orderBy('id', 'ASC');
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @return Collection The 5 top active tribes, tribe 0 left out
     */
    public function top5(string $world): Collection
    {
        return Tribe::where('tribes.wid', $world)->select(
            'rankno',
            'id',
            'name',
            'points',
            'members',
            'villages',
            'vp'
        )->where('active', '=', true)
            ->where('id', '<>', 0)
            ->orderBy('rankno')
            ->take(5)
            ->get();
    }

    /**
     * The rank at every hour after $after of the tribes ranked 5 or better now, rebuilt
     * from their history (carried forward up to the last dump each was in). Only
     * rankno <= 5 is checked, not the filters of top5()
     * @param string $world Name of the world (in game ID)
     * @param CarbonInterface $after Start of the period, not included
     * @return Collection The ranks, by time
     */
    public function top5RankHistory(string $world, CarbonInterface $after): Collection
    {
        $top5 = DB::table('tribes')->select('id')->where('tribes.wid', $world)->where('rankno', '<=', 5);
        return History::tribes($world)->hourly($top5, ['tid AS id', 'rankno'], $after)
            ->orderBy('timestamp')
            ->get();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return string The tribe's name
     */
    public function name(string $world, int $id): string { return Tribe::where('tribes.wid', $world)->where('id', '=', $id)->value('name'); }
}
