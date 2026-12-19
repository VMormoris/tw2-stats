<?php

namespace Database\Factories;

use App\Models\Conquer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Conquers the village trigger can't record, e.g. a player taking their own
 * village. Updating a village's owner records the usual ones.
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
            'nextpid' => 0,
            'prevtid' => 0,
            'nexttid' => 0,
            'points' => 0,
            'timestamp' => '2026-01-10 12:00:00',
        ];
    }
}
