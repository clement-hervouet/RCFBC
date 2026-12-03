<?php

use App\Support\SyncWindow;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Fetch new results from the FFBB API: hourly during the weekend matches
// (Saturday 10:00 to Sunday 20:00), every 12 hours otherwise. Each run stores
// what the API's short window exposes, so the whole season builds up.
Schedule::command('ffbb:sync')
    ->hourly()
    ->when(fn () => SyncWindow::shouldRun(now()))
    ->withoutOverlapping()
    ->runInBackground();
