<?php

namespace App\Services\Ffbb;

use App\Models\Game;
use App\Models\Setting;
use App\Models\Team;
use App\Support\Category;
use Illuminate\Support\Carbon;

/**
 * Copies the configured club's teams and matches from the API into the database.
 * Matches are upserted, never deleted, so history builds up over the season.
 */
class ClubSync
{
    public function __construct(protected FfbbClient $client) {}

    /**
     * @return array{teams: int, games: int}
     */
    public function run(string $clubId): array
    {
        $now = now();

        $teams = $this->syncTeams($clubId);
        $games = $this->syncGames($clubId, $now);

        Setting::put('sync.last_success_at', $now->toIso8601String());

        return ['teams' => $teams, 'games' => $games];
    }

    protected function syncTeams(string $clubId): int
    {
        $seen = [];

        foreach ($this->client->teams($clubId) as $row) {
            $category = Category::fromCompetition($row['competition'] ?? '');

            Team::updateOrCreate(
                ['engagement_id' => (string) $row['engagement_id']],
                [
                    'club_id' => $clubId,
                    'competition_id' => (string) ($row['competition_id'] ?? ''),
                    'competition' => $row['competition'] ?? '',
                    'poule_id' => isset($row['poule_id']) ? (string) $row['poule_id'] : null,
                    'team_number' => (int) ($row['team_number'] ?? 1),
                    'category' => $category->code,
                    'category_rank' => $category->rank,
                    'gender' => $category->gender,
                    'level' => $category->level,
                    'active' => true,
                ],
            );

            $seen[] = (string) $row['engagement_id'];
        }

        // Teams no longer entered (e.g. after changing club) are hidden, not deleted.
        Team::query()->whereNotIn('engagement_id', $seen)->update(['active' => false]);

        return count($seen);
    }

    protected function syncGames(string $clubId, Carbon $now): int
    {
        $count = 0;

        foreach ($this->client->matches($clubId) as $row) {
            if (empty($row['ffbbMatchId']) || empty($row['dateISO'])) {
                continue;
            }

            Game::updateOrCreate(['ffbb_id' => (string) $row['ffbbMatchId']], $this->mapGame($clubId, $row, $now));
            $count++;
        }

        return $count;
    }

    /** Converts one API match into Game attributes (public for tests). */
    public function mapGame(string $clubId, array $row, ?Carbon $now = null): array
    {
        $category = Category::fromCompetition($row['competition'] ?? '');
        $isHome = (bool) ($row['isHome'] ?? false);

        $team = $row['team'] ?? '';
        $opponent = $row['opponent'] ?? '';
        $teamLogo = self::assetId($row['teamLogo'] ?? null);
        $opponentLogo = self::assetId($row['opponentLogo'] ?? null);

        // scoreEquipe1/2 are home/away; fall back on club/opponent scores.
        $homeScore = $row['scoreEquipe1'] ?? ($isHome ? ($row['scoreLocal'] ?? null) : ($row['scoreOpponent'] ?? null));
        $awayScore = $row['scoreEquipe2'] ?? ($isHome ? ($row['scoreOpponent'] ?? null) : ($row['scoreLocal'] ?? null));

        $time = preg_match('/^\d{1,2}:\d{2}$/', $row['time'] ?? '') ? $row['time'] : '00:00';

        return [
            'club_id' => $clubId,
            'starts_at' => Carbon::parse($row['dateISO'].' '.$time),
            'competition' => $row['competition'] ?? '',
            'poule' => $row['poule'] ?? null,
            'poule_id' => isset($row['pouleId']) ? (string) $row['pouleId'] : null,
            'round' => isset($row['round']) ? (string) $row['round'] : null,
            'location' => $row['location'] ?? null,
            'club_team' => $team,
            'club_is_home' => $isHome,
            'category' => $category->code,
            'category_rank' => $category->rank,
            'gender' => $category->gender,
            'level' => $category->level,
            'home_name' => $isHome ? $team : $opponent,
            'away_name' => $isHome ? $opponent : $team,
            'home_logo_id' => $isHome ? $teamLogo : $opponentLogo,
            'away_logo_id' => $isHome ? $opponentLogo : $teamLogo,
            'home_score' => $homeScore,
            'away_score' => $awayScore,
            'is_played' => (bool) ($row['isPlayed'] ?? false) && $homeScore !== null,
            'synced_at' => $now ?? now(),
        ];
    }

    /** "/api/v1/assets/<uuid>" → "<uuid>". */
    public static function assetId(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return basename(parse_url($path, PHP_URL_PATH) ?? '') ?: null;
    }
}
