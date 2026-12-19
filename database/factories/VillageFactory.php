<?php

namespace Database\Factories;

use App\Models\Village;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Village>
 */
class VillageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // A village's coordinates are unique in its world
        $position = fake()->unique()->numberBetween(0, 999999);

        return [
            'wid' => 'zz1',
            'id' => fake()->unique()->numberBetween(1, 1000000),
            'name' => fake()->unique()->lexify('Village ??????'),
            'nname' => fn (array $attributes) => mb_strtolower($attributes['name']),
            'pid' => 0,
            'tid' => 0,
            'x' => intdiv($position, 1000),
            'y' => $position % 1000,
            'points' => 0,
            'provname' => null,
            'timestamp' => '2026-01-10 12:00:00',
        ];
    }
}
