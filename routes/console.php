<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Fetch new results from the FFBB API. Each run stores what the API's short
// window exposes, so the whole season builds up in the database.
Schedule::command('ffbb:sync')
    ->cron('*/'.max(1, (int) config('ffbb.sync_every_minutes')).' * * * *')
    ->withoutOverlapping()
    ->runInBackground();
