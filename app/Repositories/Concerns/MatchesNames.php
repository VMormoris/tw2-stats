<?php

namespace App\Repositories\Concerns;

trait MatchesNames
{
    /**
     * @param string $text Text to look for
     * @return string LIKE pattern matching names that contain the text, with %, _ and \ in it matched literally
     */
    private function contains(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }
}
