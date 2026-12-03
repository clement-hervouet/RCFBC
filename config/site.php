<?php

return [

    // Public results site and admin back office are served by the same app,
    // split by host name. The public site has no link to the admin.
    'public_domain' => env('PUBLIC_DOMAIN', 'localhost'),
    'admin_domain' => env('ADMIN_DOMAIN', 'admin.localhost'),

];
