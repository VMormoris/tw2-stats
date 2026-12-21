<?php

namespace App\Repositories;

use App\Models\Village;
use App\Models\VillageHistory;
use App\Repositories\Concerns\MatchesNames;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * Queries on the villages and villages_history tables
 */
class VillageRepository
{
    use MatchesNames;

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Village's id
     * @return ?Village The village with its owner's name, or null if there is no such village
     */
    public function overview(string $world, int $id): ?Village
    {
        return Village::where('villages.wid', $world)->select(
            'villages.id',
            'villages.name',
            'villages.x', 'villages.y',
            'villages.pid', 'players.name AS owner',
            'villages.points',
            'villages.provname'
        )->join('players', fn ($join) => $join->on('players.id', '=', 'villages.pid')->where('players.wid', '=', $world))
            ->where('villages.id', '=', $id)->first();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Village's id
     * @param CarbonInterface $after Start of the period, not included
     * @return Collection The village's points at every hour after $after, the last held value
     *                    carried forward up to the last dump the village was in
     */
    public function hourly(string $world, int $id, CarbonInterface $after): Collection
    {
        return History::villages($world)->hourly([$id], ['points'], $after)
            ->orderBy('timestamp')
            ->get();
    }

    /**
     * Each page also carries the first row of the next page, so that its last row can
     * show what changed. total leaves that row out.
     * @param string $world Name of the world (in game ID)
     * @param int $id Village's id
     * @param int $page Number of the page
     * @param int $items Number of records per page
     * @return LengthAwarePaginator The village's history, newest first, with its owner's name and coordinates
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
        return VillageHistory::where('villages_history.wid', $world)->select(
            'villages_history.name',
            'villages.x', 'villages.y',
            'villages_history.pid', 'players.name AS owner',
            'villages_history.points',
            'villages_history.timestamp'
        )->join('players', fn ($join) => $join->on('players.id', '=', 'villages_history.pid')->where('players.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'villages_history.vid')->where('villages.wid', '=', $world))
            ->where('villages_history.vid', '=', $id)
            ->orderBy('timestamp', 'DESC');
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Village's id
     * @return ?Village The village's name and coordinates, or null if there is no such village
     */
    public function name(string $world, int $id): ?Village
    {
        return Village::where('villages.wid', $world)->select('name', 'x', 'y')->where('id', '=', $id)->first();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $pid Player's id
     * @param string $filter Text to look for in villages' names
     * @param int $page Number of the page
     * @param int $items Number of villages per page
     * @return LengthAwarePaginator The player's villages, by id
     */
    public function ofPlayer(string $world, int $pid, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Village::where('villages.wid', $world)->select(
            'id',
            'name',
            'x', 'y',
            'points',
            'provname'
        )->whereLike('nname', $filter, caseSensitive: true)
            ->where('pid', '=', $pid)
            ->orderBy('id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $tid Tribe's id
     * @param string $filter Text to look for in villages' names
     * @param int $page Number of the page
     * @param int $items Number of villages per page
     * @return LengthAwarePaginator The tribe's villages, by id
     */
    public function ofTribe(string $world, int $tid, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Village::where('villages.wid', $world)->select(
            'id',
            'name',
            'x', 'y',
            'points',
            'provname'
        )->whereLike('nname', $filter, caseSensitive: true)
            ->where('tid', '=', $tid)
            ->orderBy('id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @return int Number of villages owned by the 10 top active tribes
     */
    public function countOwnedByTop10Tribes(string $world): int
    {
        return Village::where('villages.wid', $world)->whereIn('tid', function($query) use ($world){
            $query->select('id')->from('tribes')->where('tribes.wid', $world)->where('rankno', '<=', 10)->where('active', '=', true);
        })->count();
    }
}
