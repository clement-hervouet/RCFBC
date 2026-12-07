<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Setting;
use App\Support\ClubLogo;
use App\Support\Theme;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SiteController extends Controller
{
    public const PERIODS = [
        'tout' => 'Toute la saison',
        'resultats' => 'Résultats',
        'a-venir' => 'À venir',
    ];

    public const VENUES = [
        'domicile' => 'À domicile',
        'exterieur' => 'À l\'extérieur',
    ];

    public const GENDERS = [
        'F' => 'Féminin',
        'M' => 'Masculin',
    ];

    public function home(Request $request): View
    {
        // Until the admin has finished the first setup, the site stays empty.
        if (! Theme::isConfigured()) {
            return view('site.empty');
        }

        $clubId = Setting::clubId();
        $filters = $this->filters($request);
        $layout = Theme::layout();

        $games = $this->applyFilters(Game::query()->where('club_id', $clubId), $filters)
            ->where(fn ($q) => $q->where('is_played', true)->orWhere('starts_at', '>=', now()->startOfDay()))
            ->where('starts_at', '<=', now()->endOfWeek())
            ->whereTime('starts_at', '!=', '00:00:00')
            ->ordered()
            ->get();

        $games = self::withoutDuplicates($games);

        return view('site.home', [
            'clubName' => Setting::get('club.name'),
            'logoUrl' => ClubLogo::url(),
            'primary' => Theme::primary(),
            'secondary' => Theme::secondary(),
            'layout' => $layout,
            'filters' => $filters,
            'hasFilters' => collect($filters)->except('periode')->filter()->isNotEmpty() || $filters['periode'] !== 'tout',
            'options' => $this->options($clubId),
            'games' => $games,
            'groups' => $this->group($games, $layout),
            'lastSync' => Setting::get('sync.last_success_at'),
        ]);
    }

    /**
     * Drops duplicated matches.
     *
     * The same match can exist twice with different FFBB ids (rescheduled match, or the
     * same match listed under two spellings such as "CLUB - 1" and "CLUB", with and
     * without logo). Two rows are duplicates when they have the same category, the same
     * normalised teams and either the same round or the same day. We keep the played one,
     * then the one with logos, then the most recently synced.
     */
    public static function withoutDuplicates(Collection $games): Collection
    {
        $seen = [];
        $keep = [];

        $sorted = $games->sort(fn (Game $a, Game $b) => [$b->is_played, (bool) ($b->home_logo_id || $b->away_logo_id), $b->synced_at?->timestamp ?? 0]
            <=> [$a->is_played, (bool) ($a->home_logo_id || $a->away_logo_id), $a->synced_at?->timestamp ?? 0]);

        foreach ($sorted as $g) {
            $base = $g->category.'|'.$g->gender.'|'.self::normalizeTeam($g->home_name).'|'.self::normalizeTeam($g->away_name);
            $keys = ['day|'.$g->starts_at->toDateString().'|'.$base];

            if (! blank($g->round)) {
                $keys[] = 'round|'.$g->round.'|'.$base;
            }

            if (array_intersect($keys, $seen)) {
                continue;
            }

            array_push($seen, ...$keys);
            $keep[$g->id] = true;
        }

        // filter() keeps the original order of $games.
        return $games->filter(fn (Game $g) => isset($keep[$g->id]))->values();
    }

    /** "ETOILE SAINT LAURENT BREST - 1" and "Etoile Saint-Laurent Brest" → same key. */
    protected static function normalizeTeam(?string $name): string
    {
        return (string) \Illuminate\Support\Str::of($name ?? '')
            ->ascii()
            ->lower()
            ->replaceMatches('/\s*-\s*\d+\s*$/', '')
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->trim();
    }

    /** Reads and sanitises the filter query string. */
    protected function filters(Request $request): array
    {
        $periode = $request->query('periode', 'tout');
        $lieu = $request->query('lieu');
        $genre = $request->query('genre');

        return [
            'categorie' => is_string($c = $request->query('categorie')) && preg_match('/^(U\d{1,2}|SE|VE)$/', $c) ? $c : null,
            'genre' => is_string($genre) && isset(self::GENDERS[$genre]) ? $genre : null,
            'equipe' => is_string($e = $request->query('equipe')) && $e !== '' ? mb_substr($e, 0, 120) : null,
            'lieu' => is_string($lieu) && isset(self::VENUES[$lieu]) ? $lieu : null,
            'periode' => is_string($periode) && isset(self::PERIODS[$periode]) ? $periode : 'tout',
        ];
    }

    protected function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['categorie'], fn ($q, $v) => $q->where('category', $v))
            ->when($filters['genre'], fn ($q, $v) => $q->where('gender', $v))
            ->when($filters['equipe'], fn ($q, $v) => $q->where('club_team', $v))
            ->when($filters['lieu'], fn ($q, $v) => $q->where('club_is_home', $v === 'domicile'))
            ->when($filters['periode'] === 'resultats', fn ($q) => $q->where('is_played', true))
            ->when($filters['periode'] === 'a-venir', fn ($q) => $q->where('is_played', false)->where('starts_at', '>=', now()->startOfDay()));
    }

    /** Values offered in the filter menus, youngest first. */
    protected function options(string $clubId): array
    {
        $rows = Game::query()
            ->where('club_id', $clubId)
            ->select('category', 'category_rank', 'gender', 'club_team')
            ->distinct()
            ->orderBy('category_rank')->orderBy('gender')->orderBy('club_team')
            ->get();

        return [
            'categories' => $rows->unique('category')
                ->mapWithKeys(fn ($r) => [$r->category => self::categoryLabel($r->category)])
                ->all(),
            'teams' => $rows->pluck('club_team')->unique()->sort()->values()->all(),
        ];
    }

    /**
     * Groups matches for the chosen layout.
     *
     * @return Collection<int, array{title: string, subtitle: ?string, games: Collection}>
     */
    protected function group(Collection $games, string $layout): Collection
    {
        return match ($layout) {
            // Newest weekend first; inside a weekend, youngest team first.
            'weekend' => $games
                ->groupBy(fn (Game $g) => $g->starts_at->copy()->startOfWeek()->toDateString())
                ->sortKeysDesc()
                ->map(fn (Collection $items, string $monday) => [
                    'title' => self::weekendTitle($monday),
                    'subtitle' => null,
                    'games' => collect(),
                    // One block per day (Saturday, Sunday…), youngest team first.
                    'days' => $items
                        ->groupBy(fn (Game $g) => $g->starts_at->toDateString())
                        ->sortKeys()
                        // Results by level (youngest first), then upcoming matches by kick-off time.
                        ->map(fn (Collection $day, string $date) => [
                            'title' => ucfirst(\Illuminate\Support\Carbon::parse($date)->translatedFormat('l j F')),
                            'games' => self::displayOrder($day),
                        ])
                        ->values(),
                ])
                ->values(),

            'cards' => collect([[
                'title' => null,
                'subtitle' => null,
                'games' => self::displayOrder($games),
            ]]),

            // Default: one section per team, youngest to seniors.
            default => $games
                ->groupBy(fn (Game $g) => $g->category_rank.'|'.$g->gender.'|'.$g->club_team)
                ->sortBy(fn (Collection $items) => [$items->first()->category_rank, $items->first()->gender, -$items->first()->teamNumber()])
                ->map(fn (Collection $items) => [
                    'title' => self::teamTitle($items->first()),
                    'subtitle' => $items->pluck('competition')->unique()->implode(' · '),
                    'games' => $items->sortBy('starts_at')->values(),
                ])
                ->values(),
        };
    }

    /** Results first, by level (youngest to seniors, team 3 before team 2 before team 1); then upcoming matches by kick-off time. */
    public static function displayOrder(Collection $games): Collection
    {
        [$played, $upcoming] = $games->partition(fn (Game $g) => $g->is_played);

        return $played->sortBy([
            fn (Game $a, Game $b) => [$a->category_rank, $a->gender, -$a->teamNumber(), $a->starts_at]
                <=> [$b->category_rank, $b->gender, -$b->teamNumber(), $b->starts_at],
        ])
            ->concat($upcoming->sortBy([['starts_at', 'asc'], ['category_rank', 'asc'], ['gender', 'asc']]))
            ->values();
    }

    public static function categoryLabel(string $code): string
    {
        return match ($code) {
            'SE' => 'Seniors',
            'VE' => 'Vétérans',
            default => $code,
        };
    }

    public static function teamTitle(Game $game): string
    {
        $parts = [self::categoryLabel($game->category)];

        if ($game->gender) {
            $parts[] = self::GENDERS[$game->gender];
        }

        // "CHOLET BASKET - 2" → "équipe 2"
        if (preg_match('/-\s*(\d+)\s*$/', $game->club_team, $m)) {
            $parts[] = 'équipe '.$m[1];
        }

        return implode(' · ', $parts);
    }

    public static function weekendTitle(string $monday): string
    {
        $saturday = \Illuminate\Support\Carbon::parse($monday)->addDays(5);

        return 'Week-end du '.$saturday->translatedFormat('j F Y');
    }
}
