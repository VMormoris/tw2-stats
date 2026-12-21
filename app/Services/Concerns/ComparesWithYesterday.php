<?php

namespace App\Services\Concerns;

trait ComparesWithYesterday
{
    /**
     * @return array Start and end of yesterday's comparison values, from 00:00 to 23:00
     */
    private function yesterday(): array
    {
        $yesterday = now()->subDays(1);
        return [$yesterday->format('Y-m-d 00:00:00'), $yesterday->format('Y-m-d 23:00:00')];
    }
}
