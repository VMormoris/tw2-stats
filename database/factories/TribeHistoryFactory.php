<?php

namespace Database\Factories;

use App\Models\Tribe;
use App\Models\TribeHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TribeHistory>
 */
class TribeHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wid' => 'zz1',
            'tid' => fn (array $attributes) => Tribe::factory()->create(['wid' => $attributes['wid']])->id,
            'members' => 0,
            'points' => 0,
            'offbash' => 0,
            'defbash' => 0,
            'totalbash' => 0,
            'rankno' => 1,
            'villages' => 0,
            'vp' => 0,
            'timestamp' => '2026-01-10 12:00:00',
        ];
    }
}
