<?php

namespace Database\Factories;

use App\Models\Conquer;
use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A village taken by another player: conquers are only recorded when a village
 * passes to a new owner other than the Barbarians (0)
 * @extends Factory<Conquer>
 */
class ConquerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wid' => 'zz1',
            'name' => fake()->lexify('Village ??????'),
            'nname' => fn (array $attributes) => mb_strtolower($attributes['name']),
            'prevpid' => 0,
            'nextpid' => fn (array $attributes) => Player::factory()->create(['wid' => $attributes['wid']])->id,
            'prevtid' => 0,
            'nexttid' => 0,
            'points' => 0,
            'timestamp' => '2026-01-10 12:00:00',
        ];
    }
}
