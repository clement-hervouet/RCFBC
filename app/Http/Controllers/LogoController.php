<?php

namespace App\Http\Controllers;

use App\Services\Ffbb\FfbbClient;
use App\Support\LogoCutout;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves club logos from a local cache, fetching them from the FFBB API once.
 * The white background is removed so logos sit cleanly on any colour.
 */
class LogoController extends Controller
{
    public function __invoke(string $id, FfbbClient $ffbb): Response
    {
        $disk = Storage::disk('local');

        $bytes = $this->original($disk, $id, $ffbb);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'application/octet-stream';

        if (! str_starts_with($mime, 'image/')) {
            $disk->delete("logos/{$id}");
            abort(404);
        }

        // Transparent version, computed once (SVG logos are left as they are).
        if ($mime !== 'image/svg+xml') {
            $cutoutPath = "logos/{$id}-square.png";
            if (! $disk->exists($cutoutPath) && ($cutout = LogoCutout::make($bytes))) {
                $disk->put($cutoutPath, $cutout);
            }
            if ($disk->exists($cutoutPath)) {
                [$bytes, $mime] = [$disk->get($cutoutPath), 'image/png'];
            }
        }

        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }

    protected function original(Filesystem $disk, string $id, FfbbClient $ffbb): string
    {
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

        return $disk->get($path);
    }
}
