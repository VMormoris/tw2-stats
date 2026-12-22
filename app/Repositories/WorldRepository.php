<?php

namespace App\Repositories;

use App\Models\World;

/**
 * Queries on the worlds table
 */
class WorldRepository
{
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
     * @return string The world's actual name
     */
    public function name(string $world): string { return World::on('tw2-stats')->where('wid', '=', $world)->value('name'); }
}
