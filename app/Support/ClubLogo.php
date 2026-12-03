<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The club's main logo: an uploaded file when the admin provided one,
 * otherwise the FFBB logo (background removed automatically).
 */
class ClubLogo
{
    public const DIR = 'club-logo';

    /** URL of the logo to display, or null when the club has none. */
    public static function url(): ?string
    {
        if ($custom = Setting::get('club.custom_logo')) {
            return route('club-logo', ['v' => $custom['version']]);
        }

        $id = Setting::get('club.logo_id');

        return $id ? route('logo', $id) : null;
    }

    public static function hasCustom(): bool
    {
        return (bool) Setting::get('club.custom_logo');
    }

    public static function store(UploadedFile $file): void
    {
        self::remove();

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $path = $file->storeAs(self::DIR, 'logo.'.$ext, 'local');

        Setting::put('club.custom_logo', ['path' => $path, 'version' => substr(sha1_file($file->getRealPath()), 0, 12)]);
    }

    public static function remove(): void
    {
        Storage::disk('local')->deleteDirectory(self::DIR);
        Setting::put('club.custom_logo', null);
    }

    /** Stored path of the uploaded logo, if any. */
    public static function path(): ?string
    {
        return Setting::get('club.custom_logo')['path'] ?? null;
    }
}
