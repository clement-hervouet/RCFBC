<?php

return [

    /*
    | Base URL of the FFBB data API (third-party, no authentication).
    */
    'base_url' => env('FFBB_API_URL', 'https://ffbb-api.desimone.fr'),

    // FFBB asset server, used when the API's logo proxy has no copy.
    'assets_url' => env('FFBB_ASSETS_URL', 'https://api.ffbb.com/assets'),

    // Seconds before an API call is abandoned.
    'timeout' => (int) env('FFBB_API_TIMEOUT', 20),

    // Matches fetched per page during a sync.
    'page_size' => 100,

    // Minutes between two automatic syncs.
    'sync_every_minutes' => (int) env('FFBB_SYNC_EVERY', 15),

];
