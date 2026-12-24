<?php

namespace App\Repositories;

use App\Models\Conquer;
use App\Repositories\Concerns\MatchesNames;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Queries on the conquers table
 */
class ConquerRepository
{
    use MatchesNames;

    /**
     * @param string $world Name of the world (in game ID)
     * @param string $filter Text to look for in village, player and tribe names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator The world's takeovers, newest first
     */
    public function ofWorld(string $world, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name AS name',
            'villages.name AS vname', 'villages.x', 'villages.y',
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
            ->where(function($query) use ($filter){
                $query->whereLike('conquers.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl1.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl2.nname', $filter, caseSensitive: true)
                    ->orWhereLike('tr1.nname', $filter, caseSensitive: true)
                    ->orWhereLike('tr2.nname', $filter, caseSensitive: true);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @param string $filter Text to look for in names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator The player's takeovers, newest first, matched on the village and player names
     */
    public function ofPlayer(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.name AS vname', 'villages.x', 'villages.y',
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
            ->where(function($query) use ($filter){
                $query->whereLike('conquers.nname', $filter, caseSensitive: true)
                ->orWhereLike('pl1.nname', $filter, caseSensitive: true)
                ->orWhereLike('pl2.nname', $filter, caseSensitive: true);
            })
            ->where(function($query) use ($id){
                $query->where('conquers.nextpid', '=', $id)
                    ->orWhere('conquers.prevpid', '=', $id);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @param string $filter Text to look for in names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator Villages other players took from the player, newest first, matched on the village and new owner names
     */
    public function lossesOfPlayer(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.name AS vname', 'villages.x', 'villages.y',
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
            ->where(function($query) use ($filter){
                $query->whereLike('conquers.nname', $filter, caseSensitive: true)
                    ->orWhereLike('players.nname', $filter, caseSensitive: true);
            })
            ->where('conquers.prevpid', '=', $id)
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @param string $filter Text to look for in names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator Villages the player took from others, newest first, matched on the village and old owner names
     */
    public function gainsOfPlayer(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.name AS vname', 'villages.x', 'villages.y',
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
                $query->whereLike('conquers.nname', $filter, caseSensitive: true)
                    ->orWhereLike('players.nname', $filter, caseSensitive: true);
            })
            ->where('conquers.nextpid', '=', $id)
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @param string $filter Text to look for in names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator The tribe's takeovers, newest first, matched on the village, player and tribe names
     */
    public function ofTribe(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.name AS vname', 'villages.x', 'villages.y',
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
            ->where(function($query) use ($id) {
                $query->where('conquers.prevtid', '=', $id)
                    ->orWhere('conquers.nexttid', '=', $id);
            })
            ->where(function($query) use ($filter){
                $query->whereLike('conquers.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl1.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl2.nname', $filter, caseSensitive: true)
                    ->orWhereLike('tr1.nname', $filter, caseSensitive: true)
                    ->orWhereLike('tr2.nname', $filter, caseSensitive: true);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @param string $filter Text to look for in names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator Villages taken from the tribe, newest first, matched on the village, player and new tribe names
     */
    public function lossesOfTribe(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.name AS vname', 'villages.x', 'villages.y',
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
            ->where('conquers.prevtid', '=', $id)
            ->where(function($query) use ($filter){
                $query->whereLike('conquers.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl1.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl2.nname', $filter, caseSensitive: true)
                    ->orWhereLike('tribes.nname', $filter, caseSensitive: true);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @param string $filter Text to look for in names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator Villages the tribe took, newest first, matched on the village, player and old tribe names
     */
    public function gainsOfTribe(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.name AS vname', 'villages.x', 'villages.y',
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
            ->where('conquers.nexttid', '=', $id)
            ->where(function($query) use ($filter){
                $query->whereLike('conquers.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl1.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl2.nname', $filter, caseSensitive: true)
                    ->orWhereLike('tribes.nname', $filter, caseSensitive: true);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @param string $filter Text to look for in names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator Takeovers inside the tribe, newest first, matched on the village and player names
     */
    public function internalsOfTribe(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name',
            'villages.name AS vname', 'villages.x', 'villages.y',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid',
            'conquers.nexttid',
            'conquers.points',
            'conquers.timestamp'
        )->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->where('conquers.nexttid', '=', $id)
            ->where('conquers.prevtid', '=', $id)
            ->where(function($query) use ($filter){
                $query->whereLike('conquers.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl1.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl2.nname', $filter, caseSensitive: true);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Village's id
     * @param string $filter Text to look for in names
     * @param int $page Number of the page
     * @param int $items Number of conquers per page
     * @return LengthAwarePaginator The village's takeovers, newest first, matched on the name it had, the player and tribe names
     */
    public function ofVillage(string $world, int $id, string $filter, int $page, int $items): LengthAwarePaginator
    {
        $filter = $this->contains($filter);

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
            ->where(function($query) use ($filter){
                $query->whereLike('conquers.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl1.nname', $filter, caseSensitive: true)
                    ->orWhereLike('pl2.nname', $filter, caseSensitive: true)
                    ->orWhereLike('tr1.nname', $filter, caseSensitive: true)
                    ->orWhereLike('tr2.nname', $filter, caseSensitive: true);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC')
            ->paginate($items, ['*'], 'page', $page)->withQueryString();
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
     * @param int $id Player's id
     * @return int Number of conquers by the player from the barbarians
     */
    public function countBarbariansGainedByPlayer(string $world, int $id): int
    {
        return Conquer::where('conquers.wid', $world)->where('nextpid', '=', $id)->where('prevpid', '=', 0)->count();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return int Number of conquers by the tribe from the barbarians
     */
    public function countBarbariansGainedByTribe(string $world, int $id): int
    {
        return Conquer::where('conquers.wid', $world)->where('nexttid', '=', $id)->where('prevpid', '=', 0)->count();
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
        return Conquer::where('conquers.wid', $world)->where('vid', '=', $id)->count();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @return Collection The 5 latest conquers
     */
    public function latest5(string $world): Collection
    {
        return Conquer::where('conquers.wid', $world)->select(
            'conquers.vid', 'villages.name AS vname', 'villages.x', 'villages.y',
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
        return $this->stats($world, $id, 'pvt_gains', 'nextpid', 'prevtid');
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return Collection The tribes that took the player's villages: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function playerVsTribeLosses(string $world, int $id): Collection
    {
        return $this->stats($world, $id, 'pvt_losses', 'prevpid', 'nexttid');
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return Collection The players the player took villages from: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function playerVsPlayerGains(string $world, int $id): Collection
    {
        return $this->stats($world, $id, 'pvp_gains', 'nextpid', 'prevpid');
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's id
     * @return Collection The players that took the player's villages: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function playerVsPlayerLosses(string $world, int $id): Collection
    {
        return $this->stats($world, $id, 'pvp_losses', 'prevpid', 'nextpid');
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return Collection The tribes the tribe took villages from: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function tribeVsTribeGains(string $world, int $id): Collection
    {
        return $this->stats($world, $id, 'tvt_gains', 'nexttid', 'prevtid');
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return Collection The tribes that took the tribe's villages: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function tribeVsTribeLosses(string $world, int $id): Collection
    {
        return $this->stats($world, $id, 'tvt_losses', 'prevtid', 'nexttid');
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return Collection The players the tribe took villages from: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function tribeVsPlayerGains(string $world, int $id): Collection
    {
        return $this->stats($world, $id, 'tvp_gains', 'nexttid', 'prevpid');
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @param int $id Tribe's id
     * @return Collection The players that took the tribe's villages: the best 6 by number of conquers, and the rest summed up as "Other"
     */
    public function tribeVsPlayerLosses(string $world, int $id): Collection
    {
        return $this->stats($world, $id, 'tvp_losses', 'prevtid', 'nextpid');
    }

    /**
     * Ranks the counterparts of a player or tribe by number of conquers, without the
     * villages of the barbarians (player 0), which countBarbariansGainedBy...() count.
     * Actual queries we want to execute, with :world and :id the bound values,
     * for example with $name = 'pvt_gains', $subject = 'nextpid' and $counterpart = 'prevtid'
     * (one CTE row per tribe the player conquered villages from):
     *
     *   WITH pvt_gains AS
     *   (
     *       SELECT
     *           ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num,
     *           prevtid AS tid,
     *           COUNT(*) AS gains
     *       FROM conquers
     *       WHERE conquers.wid = :world AND nextpid = :id AND prevpid <> 0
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
     *   SELECT 7 AS num, 0 AS id, 'Other' AS name, SUM(pvt_gains.gains)::bigint AS gains
     *   FROM pvt_gains
     *   WHERE num > 6
     *   UNION
     *   <the best 6 query above, without its ORDER BY>
     *   ORDER BY num;
     *
     * @param string $world Name of the world (in game ID)
     * @param int $id Player's or tribe's id
     * @param string $name CTE name, ending in _gains or _losses (also the name of the count column)
     * @param string $subject Column matched against $id
     * @param string $counterpart Column grouped by: a tribe (...tid) or player (...pid) id
     * @return Collection The best 6 counterparts by number of conquers, and the rest summed up as "Other"
     */
    private function stats(string $world, int $id, string $name, string $subject, string $counterpart): Collection
    {
        $value = substr($name, strpos($name, '_') + 1);
        $key = substr($counterpart, -3);
        [$table, $alias] = $key === 'tid' ? ['tribes', 'tr'] : ['players', 'pl'];

        $cte = Conquer::where('conquers.wid', $world)->select(
            DB::raw('ROW_NUMBER() OVER (ORDER BY COUNT(*) DESC) AS num'),
            "$counterpart AS $key",
            DB::raw("COUNT(*) AS $value")
        )->where($subject, '=', $id)
            ->where('prevpid', '<>', 0)
            ->groupBy($counterpart)
            ->orderBy($value, 'DESC');

        $best6 = DB::table($name)
            ->select(
                "$name.num AS num",
                "$alias.id AS id",
                "$alias.name AS name",
                "$name.$value AS $value"
            )->withExpression($name, $cte)
                ->join("$table AS $alias", fn ($join) => $join->on("$alias.id", '=', $key)->where("$alias.wid", '=', $world))
                ->whereBetween('num', [1, 6]);

        $total = DB::table($name)->withExpression($name, $cte)->count();
        if($total<=6)
            $result = $best6->orderBy('num');
        else
        {
            $result = DB::table($name)
                ->select(
                    DB::raw("
                        7 AS num,
                        0 AS id,
                        'Other' AS name,
                        SUM($name.$value)::bigint AS $value
                    ")
                )->withExpression($name, $cte)
                    ->where('num', '>', 6)
                    ->union($best6)
                    ->orderBy('num');
        }

        return $result->get();
    }
}
