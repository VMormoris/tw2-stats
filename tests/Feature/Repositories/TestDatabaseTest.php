<?php

namespace Tests\Feature\Repositories;

use App\Models\Player;
use App\Models\Tribe;

class TestDatabaseTest extends RepositoryTestCase
{
    public function test_a_new_world_has_the_dummy_tribe_and_player(): void
    {
        $this->assertSame(['Not in tribe'], Tribe::where('wid', self::WORLD)->pluck('name')->all());
        $this->assertSame(['Barbarians'], Player::where('wid', self::WORLD)->pluck('name')->all());
    }
}
