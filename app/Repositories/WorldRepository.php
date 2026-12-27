<?php

namespace App\Repositories;

use App\Models\Player;
use App\Models\World;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Queries on the worlds table
 */
class WorldRepository
{
    /**
     * @param string $world Name of the world (in game ID)
     * @return bool Whether the world is in the table, whose ids are cached for a few minutes
     */
    public function exists(string $world): bool
    {
        $worlds = Cache::remember('worlds.ids', 300, function () {
            return World::on('tw2-stats')->pluck('wid')->all();
        });
        return in_array($world, $worlds, true);
    }

    /**
     * @return array Every world's name, server, state and counts, those with the most players first
     */
    public function directory(): array
    {
        return World::on('tw2-stats')
            ->orderByDesc('players')->orderBy('wid')
            ->get(['wid', 'name', 'server', 'finished', 'players', 'tribes', 'villages'])
            ->toArray();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @return World The world's name, win condition, counts and dates
     */
    public function overview(string $world): World
    {
        return World::on('tw2-stats')->select(
            'name',
            'win_condition', 'win_ammount',
            'tribes', 'players', 'villages',
            'start', 'end'
        )->where('wid', '=', $world)
            ->first();
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @return CarbonInterface Time of the world's latest dump, whose tribes, players and villages all
     *                         carry it, or the current time if the world was never dumped
     */
    public function lastUpdate(string $world): CarbonInterface
    {
        return Carbon::parse(Player::where('wid', $world)->max('timestamp') ?? now());
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @return CarbonInterface The current time or, for a finished world, the date it ended, which is its
     *                         last update when no end date is set
     */
    public function today(string $world): CarbonInterface
    {
        $row = World::on('tw2-stats')->where('wid', '=', $world)->first(['finished', 'end']);
        if (!$row->finished) {
            return now();
        }
        return $row->end ? Carbon::parse($row->end) : $this->lastUpdate($world);
    }

    /**
     * @param string $world Name of the world (in game ID)
     * @return string The world's actual name
     */
    public function name(string $world): string { return World::on('tw2-stats')->where('wid', '=', $world)->value('name'); }
}
