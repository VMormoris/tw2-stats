<?php

namespace App\Services\Concerns;

trait ComparesWithYesterday
{
    /**
     * @param string $world Name of the world (in game ID)
     * @return array Start and end of yesterday's comparison values, from 00:00 to 23:00. For a
     *               finished world yesterday is the day before it ended
     */
    private function yesterday(string $world): array
    {
        $yesterday = $this->worlds->today($world)->subDays(1);
        return [$yesterday->format('Y-m-d 00:00:00'), $yesterday->format('Y-m-d 23:00:00')];
    }
}
