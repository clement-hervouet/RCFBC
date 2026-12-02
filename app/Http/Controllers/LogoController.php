<?php

namespace App\Http\Controllers;

use App\Services\Ffbb\FfbbClient;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves club logos from a local cache, fetching them from the FFBB API once.
 */
class LogoController extends Controller
{
    public function __invoke(string $id, FfbbClient $ffbb): Response
    {
        $disk = Storage::disk('local');
        $path = "logos/{$id}";

        if (! $disk->exists($path)) {
            try {
                $bytes = $ffbb->asset($id);
            } catch (\Throwable) {
                $bytes = null;
            }

            if (! $bytes) {
                abort(404);
            }

            $disk->put($path, $bytes);
        }

        $bytes = $disk->get($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'application/octet-stream';

        if (! str_starts_with($mime, 'image/')) {
            $disk->delete($path);
            abort(404);
        }

        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }
}
