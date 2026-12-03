<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Site appearance: accent colours and public layout.
 */
class Theme
{
    /** Public layouts the admin can pick from (key => label). */
    public const LAYOUTS = [
        'teams' => 'Par équipe (des plus jeunes aux seniors)',
        'weekend' => 'Par week-end',
        'cards' => 'Cartes compactes',
    ];

    public const DEFAULT_LAYOUT = 'teams';

    public const DEFAULT_PRIMARY = '#1d4ed8';

    public const DEFAULT_SECONDARY = '#f59e0b';

    public static function primary(): string
    {
        return Setting::get('theme.primary', self::DEFAULT_PRIMARY);
    }

    public static function secondary(): string
    {
        return Setting::get('theme.secondary', self::DEFAULT_SECONDARY);
    }

    public static function layout(): string
    {
        $layout = Setting::get('theme.layout', self::DEFAULT_LAYOUT);

        return array_key_exists($layout, self::LAYOUTS) ? $layout : self::DEFAULT_LAYOUT;
    }

    /** Validation rule for a #rrggbb colour. */
    public const COLOR_RULE = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];

    /** The site is shown once a club and its colours have been chosen. */
    public static function isConfigured(): bool
    {
        return Setting::clubId() !== null && Setting::get('setup.completed', false);
    }
}
