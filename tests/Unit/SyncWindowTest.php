<?php

namespace Tests\Unit;

use App\Support\SyncWindow;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SyncWindowTest extends TestCase
{
    public static function times(): array
    {
        // 2026-12-05 is a Saturday, 2026-12-06 a Sunday (Europe/Paris).
        return [
            ['2026-12-02 06:00', true],   // Wednesday morning run
            ['2026-12-02 18:00', true],   // Wednesday evening run
            ['2026-12-02 12:00', false],
            ['2026-12-05 09:00', false],  // Saturday before 10:00
            ['2026-12-05 06:00', true],
            ['2026-12-05 10:00', true],   // weekend window opens
            ['2026-12-05 23:00', true],
            ['2026-12-06 03:00', true],
            ['2026-12-06 20:00', true],   // last weekend run
            ['2026-12-06 21:00', false],
            ['2026-12-07 06:00', true],   // Monday
            ['2026-12-07 07:00', false],
        ];
    }

    #[DataProvider('times')]
    public function test_schedule(string $time, bool $expected): void
    {
        $this->assertSame($expected, SyncWindow::shouldRun(Carbon::parse($time, 'Europe/Paris')));
    }
}
