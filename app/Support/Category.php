<?php

namespace App\Support;

/**
 * Derives age category, gender and display order from an FFBB competition name,
 * e.g. "Départementale masculine U11 - Division 2 - Phase 2".
 */
class Category
{
    /** Order rank for adults: after every youth category. */
    public const SENIOR_RANK = 100;

    public const VETERAN_RANK = 200;

    public function __construct(
        public readonly string $code,   // "U11", "SE", "VE"
        public readonly int $rank,      // lower = younger
        public readonly ?string $gender, // "F", "M" or null (mixed / unknown)
        public readonly ?string $level,  // "Départementale", "Régionale", "Nationale"…
    ) {}

    public static function fromCompetition(string $competition): self
    {
        $name = mb_strtolower($competition);

        // "U11", "U 11", and the committees' glued form "U11F" / "U13M" (letter right after the age).
        // The "u" must not belong to a longer word, so "plateau 11" is not read as U11.
        if (preg_match('/(?<![\p{L}\d])u\s?(\d{1,2})(?!\d)/u', $name, $m)) {
            $age = (int) $m[1];
            $code = 'U'.$age;
            $rank = $age;
        } elseif (str_contains($name, 'vétéran') || str_contains($name, 'veteran')) {
            $code = 'VE';
            $rank = self::VETERAN_RANK;
        } else {
            $code = 'SE';
            $rank = self::SENIOR_RANK;
        }

        // Short form glued to the age: "U11F" → F, "U13M" → M.
        preg_match('/(?<![\p{L}\d])u\s?\d{1,2}\s?([fm])(?!\p{L})/u', $name, $short);

        $gender = match (true) {
            (bool) preg_match('/f[ée]minin/u', $name) => 'F',
            (bool) preg_match('/masculin/u', $name) => 'M',
            isset($short[1]) => strtoupper($short[1]),
            default => null,
        };

        $level = match (true) {
            str_contains($name, 'pré régional'), str_contains($name, 'pre regional') => 'Pré-régionale',
            str_contains($name, 'départemental'), str_contains($name, 'departemental') => 'Départementale',
            str_contains($name, 'régional'), str_contains($name, 'regional') => 'Régionale',
            str_contains($name, 'national') => 'Nationale',
            str_contains($name, 'coupe') => 'Coupe',
            default => null,
        };

        return new self($code, $rank, $gender, $level);
    }

    /** Human label, e.g. "U11", "Seniors", "Vétérans". */
    public function label(): string
    {
        return match ($this->code) {
            'SE' => 'Seniors',
            'VE' => 'Vétérans',
            default => $this->code,
        };
    }
}
