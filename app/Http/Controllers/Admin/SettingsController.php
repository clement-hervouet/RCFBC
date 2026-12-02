<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Setting;
use App\Support\ClubLogo;
use App\Support\Theme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        $clubId = Setting::clubId();

        return view('admin.settings', [
            'clubName' => Setting::get('club.name'),
            'logoUrl' => ClubLogo::url(),
            'hasCustomLogo' => ClubLogo::hasCustom(),
            'primary' => Theme::primary(),
            'secondary' => Theme::secondary(),
            'layout' => Theme::layout(),
            'layouts' => Theme::LAYOUTS,
            'lastSync' => Setting::get('sync.last_success_at'),
            'lastError' => Setting::get('sync.last_error'),
            'gameCount' => Game::where('club_id', $clubId)->count(),
            'publicUrl' => 'https://'.config('site.public_domain'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'layout' => ['required', Rule::in(array_keys(Theme::LAYOUTS))],
            'primary' => Theme::COLOR_RULE,
            'secondary' => Theme::COLOR_RULE,
        ]);

        Setting::put('theme.layout', $data['layout']);
        Setting::put('theme.primary', strtolower($data['primary']));
        Setting::put('theme.secondary', strtolower($data['secondary']));

        return back()->with('status', 'Réglages enregistrés.');
    }

    public function uploadLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'file', 'max:2048', 'mimes:png,webp,svg', 'mimetypes:image/png,image/webp,image/svg+xml,image/svg'],
        ], [
            'logo.mimes' => 'Le logo doit être un fichier PNG, WebP ou SVG (avec fond transparent).',
            'logo.mimetypes' => 'Le logo doit être un fichier PNG, WebP ou SVG (avec fond transparent).',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.',
        ]);

        ClubLogo::store($request->file('logo'));

        return back()->with('status', 'Logo enregistré.');
    }

    public function removeLogo(): RedirectResponse
    {
        ClubLogo::remove();

        return back()->with('status', 'Logo personnalisé retiré, le logo FFBB est de nouveau utilisé.');
    }

    public function sync(): RedirectResponse
    {
        $ok = Artisan::call('ffbb:sync') === 0;

        return back()->with('status', $ok
            ? 'Synchronisation terminée.'
            : 'La synchronisation a échoué, voir le détail ci-dessous.');
    }
}
