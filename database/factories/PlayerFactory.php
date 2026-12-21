<?php

namespace Database\Factories;

use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Player>
 */
class PlayerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wid' => 'zz1',
            'id' => fake()->unique()->numberBetween(1, 1000000),
            'name' => fake()->unique()->lexify('Player ??????'),
            'nname' => fn (array $attributes) => $attributes['name'] === null ? null : mb_strtolower($attributes['name']),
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

    /**
     * Adds rows to the player's history, besides the one the insert trigger records
     * at the player's timestamp
     * @param PlayerHistoryFactory ...$rows The rows, without the world and player
     */
    public function withHistory(PlayerHistoryFactory ...$rows): static
    {
        return $this->afterCreating(function (Player $player) use ($rows) {
            foreach ($rows as $row) {
                $row->create(['wid' => $player->wid, 'pid' => $player->id]);
            }
        });
    }
}
