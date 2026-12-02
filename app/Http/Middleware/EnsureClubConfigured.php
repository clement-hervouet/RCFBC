<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the admin through the first-run wizard until a club and colours are set.
 */
class EnsureClubConfigured
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Setting::clubId()) {
            return redirect()->route('admin.setup.club');
        }

        if (! Setting::get('setup.completed', false)) {
            return redirect()->route('admin.setup.colors');
        }

        return $next($request);
    }
}
