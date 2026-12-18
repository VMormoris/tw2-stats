<?php

namespace Database\Factories;

use App\Models\TribeChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Tribe changes the player trigger can't record, e.g. one back into the same
 * tribe. Changing a player's tribe records the usual ones.
 * @extends Factory<TribeChange>
 */
class TribeChangeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wid' => 'zz1',
            'prevtid' => 0,
            'nexttid' => 0,
            'villages' => 0,
            'points' => 0,
            'offbash' => 0,
            'defbash' => 0,
            'totalbash' => 0,
            'rankno' => 1,
            'vp' => 0,
            'timestamp' => '2026-01-10 12:00:00',
        ];
    }
}
