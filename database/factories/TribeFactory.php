<?php

namespace Database\Factories;

use App\Models\Tribe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tribe>
 */
class TribeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wid' => 'zz1',
            'id' => fake()->unique()->numberBetween(1, 1000000),
            'name' => fake()->unique()->lexify('Tribe ??????'),
            'nname' => fn (array $attributes) => mb_strtolower($attributes['name']),
            'tag' => fake()->lexify('???'),
            'active' => true,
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

    /**
     * Adds rows to the tribe's history, besides the one the insert trigger records
     * at the tribe's timestamp
     * @param TribeHistoryFactory ...$rows The rows, without the world and tribe
     */
    public function withHistory(TribeHistoryFactory ...$rows): static
    {
        return $this->afterCreating(function (Tribe $tribe) use ($rows) {
            foreach ($rows as $row) {
                $row->create(['wid' => $tribe->wid, 'tid' => $tribe->id]);
            }
        });
    }
}
