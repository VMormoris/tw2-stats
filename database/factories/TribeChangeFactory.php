<?php

namespace Database\Factories;

use App\Models\Tribe;
use App\Models\TribeChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A player joining another tribe: tribe changes are only recorded when a
 * player's tribe changes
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
            'nexttid' => fn (array $attributes) => Tribe::factory()->create(['wid' => $attributes['wid']])->id,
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
