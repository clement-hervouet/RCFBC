<?php

namespace App\Support;

/**
 * Initials shown in a round badge when a team has no logo.
 */
class TeamBadge
{
    /** Words that never make an initial. */
    protected const SKIP = ['DE', 'DU', 'DES', 'LA', 'LE', 'LES', 'L', 'D', 'ET', 'EN', 'SUR', 'SOUS', 'ST', 'STE', 'BASKET', 'BASKETBALL', 'BALL', 'CLUB', 'BC', 'AS', 'US', 'ES'];

    public static function initials(string $name): string
    {
        $name = mb_strtoupper($name);

        // "IE - CTC NORD MAYENNE BASKET - 1" → "NORD MAYENNE BASKET"
        $name = preg_replace('/^\s*(IE\s*-\s*)?(CTC\s+)?/u', '', $name);
        $name = preg_replace('/\s*-\s*\d+\s*$/u', '', $name);

        $words = preg_split("/[\s\-'’.\/]+/u", $name, -1, PREG_SPLIT_NO_EMPTY);
        $letters = array_values(array_filter($words, fn ($w) => ! in_array($w, self::SKIP, true) && ! ctype_digit($w)));

        if (! $letters) {
            $letters = $words ?: ['?'];
        }

        $initials = implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($letters, 0, 2)));

        // A single long word: use its first two letters ("CHEMILLE" → "CH").
        if (mb_strlen($initials) === 1 && mb_strlen($letters[0]) > 1) {
            $initials = mb_substr($letters[0], 0, 2);
        }

        return $initials;
    }
}
