<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * When the FFBB results are refreshed (club time zone):
 * every hour from Saturday 10:00 to Sunday 20:00, when matches are played,
 * and twice a day (06:00 and 18:00) the rest of the week.
 */
class SyncWindow
{
    public const DAILY_HOURS = [6, 18];

    public static function shouldRun(CarbonInterface $now): bool
    {
        $now = $now->copy()->timezone(config('app.timezone'));
        $hour = $now->hour;

        $matchWindow = ($now->isSaturday() && $hour >= 10) || ($now->isSunday() && $hour <= 20);

        return $matchWindow || in_array($hour, self::DAILY_HOURS, true);
    }
}
