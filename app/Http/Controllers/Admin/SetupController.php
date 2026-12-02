<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Ffbb\FfbbClient;
use App\Support\Theme;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

use function Illuminate\Support\defer;

/**
 * First-run wizard (also used later to change club): club, then colours.
 */
class SetupController extends Controller
{
    public function club(Request $request, FfbbClient $ffbb): View
    {
        $query = trim((string) $request->query('q', ''));
        $results = [];
        $error = null;

        if ($query !== '') {
            try {
                $results = $ffbb->searchClubs($query);
            } catch (RequestException|\Illuminate\Http\Client\ConnectionException) {
                $error = 'La recherche FFBB ne répond pas. Réessayez dans un instant.';
            }
        }

        return view('admin.setup.club', [
            'query' => $query,
            'results' => $results,
            'error' => $error,
            'current' => Setting::get('club.name'),
        ]);
    }

    public function saveClub(Request $request, FfbbClient $ffbb): RedirectResponse
    {
        $data = $request->validate(['club_id' => ['required', 'regex:/^\d{1,20}$/']]);

        try {
            $club = $ffbb->club($data['club_id']);
        } catch (RequestException|\Illuminate\Http\Client\ConnectionException) {
            return back()->withErrors(['club_id' => 'Impossible de charger ce club depuis la FFBB.']);
        }

        Setting::put('club.id', (string) $club['id']);
        Setting::put('club.name', $club['nom'] ?? '');
        Setting::put('club.logo_id', $club['logo']['id'] ?? null);
        Setting::put('club.color', $club['logo']['gradient_color'] ?? null);

        // Fetch the new club's teams and matches once the page has been sent.
        defer(fn () => Artisan::call('ffbb:sync'));

        return redirect()->route('admin.setup.colors');
    }

    public function colors(): View|RedirectResponse
    {
        if (! Setting::clubId()) {
            return redirect()->route('admin.setup.club');
        }

        return view('admin.setup.colors', [
            'clubName' => Setting::get('club.name'),
            'primary' => Setting::get('theme.primary') ?? Setting::get('club.color') ?? Theme::DEFAULT_PRIMARY,
            'secondary' => Theme::secondary(),
            'logoId' => Setting::get('club.logo_id'),
        ]);
    }

    public function saveColors(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'primary' => Theme::COLOR_RULE,
            'secondary' => Theme::COLOR_RULE,
        ]);

        Setting::put('theme.primary', strtolower($data['primary']));
        Setting::put('theme.secondary', strtolower($data['secondary']));
        Setting::put('setup.completed', true);

        return redirect()->route('admin.settings')->with('status', 'Le site est configuré.');
    }
}
