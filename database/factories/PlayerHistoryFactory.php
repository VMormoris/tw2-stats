<?php

namespace Database\Factories;

use App\Models\Player;
use App\Models\PlayerHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlayerHistory>
 */
class PlayerHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wid' => 'zz1',
            'pid' => fn (array $attributes) => Player::factory()->create(['wid' => $attributes['wid']])->id,
            'tid' => 0,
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
