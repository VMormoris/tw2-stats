<?php

namespace App\Repositories\Concerns;

trait MatchesNames
{
    /**
     * @param string $text Text to look for
     * @return string LIKE pattern matching names that contain the text
     */
    private function contains(string $text): string
    {
        return '%' . $text . '%';
    }
}
