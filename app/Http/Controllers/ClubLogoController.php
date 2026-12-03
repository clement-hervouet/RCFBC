<?php

namespace App\Http\Controllers;

use App\Support\ClubLogo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Serves the logo uploaded from the admin. */
class ClubLogoController extends Controller
{
    public function __invoke(): Response
    {
        $path = ClubLogo::path();
        $disk = Storage::disk('local');

        abort_unless($path && $disk->exists($path), 404);

        $mime = str_ends_with($path, '.svg') ? 'image/svg+xml' : $disk->mimeType($path);

        return response($disk->get($path), 200, [
            'Content-Type' => $mime,
            // The URL carries a version, so it can be cached for long.
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }
}
