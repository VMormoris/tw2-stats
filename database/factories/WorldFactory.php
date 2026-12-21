<?php

namespace Database\Factories;

use App\Models\World;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<World>
 */
class WorldFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wid' => 'zz1',
            'name' => fake()->unique()->city(),
            'server' => 'zz',
            'url' => 'zz1.example.com',
            'win_condition' => 'VP',
            'win_ammount' => 1000,
            'tribes' => 0,
            'players' => 0,
            'villages' => 0,
            'finished' => false,
            'running' => true,
            'moral' => 'Active',
            'relocation' => 'Active',
            'night_bonus' => 'Inactive',
            'time_offset' => 0,
            'start' => '2026-01-01',
        ];
    }

    /**
     * Adds the world's partitions, with tribe 0 (Not in tribe) and player 0 (Barbarians)
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (World $world) => DB::statement('SELECT create_world_partitions(?)', [$world->wid]));
    }
}
