<?php

namespace Tests\Unit;

use App\Support\TeamBadge;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TeamBadgeTest extends TestCase
{
    public static function names(): array
    {
        return [
            ['IE - CTC NORD MAYENNE BASKET - 1', 'NM'],
            ['IE - CTC VANNES AGGLOMERATION 56', 'VA'],
            ['CHOLET BASKET - 2', 'CH'],
            ['SAINT LEGER SOUS CHOLET - 1', 'SL'],
            ['LES FRECHETS BC ST NAZAIRE - 1', 'FN'],
            ['MAULEVRIER', 'MA'],
            ['Paris Basketball', 'PA'],
        ];
    }

    #[DataProvider('names')]
    public function test_initials(string $name, string $expected): void
    {
        $this->assertSame($expected, TeamBadge::initials($name));
    }
}
