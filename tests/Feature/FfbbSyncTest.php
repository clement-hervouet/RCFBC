<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Setting;
use App\Models\Team;
use App\Services\Ffbb\FfbbClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FfbbSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function fixture(string $name): array
    {
        return json_decode(file_get_contents(base_path("tests/Fixtures/ffbb/{$name}.json")), true);
    }

    protected function fakeApi(): void
    {
        Http::fake([
            '*/api/v1/search*' => Http::response($this->fixture('search')),
            '*/api/v1/club/8849/teams' => Http::response($this->fixture('teams')),
            '*/api/v1/club/8849/matches*' => Http::response($this->fixture('matches')),
        ]);
    }

    public function test_search_returns_clubs_only(): void
    {
        $this->fakeApi();

        $clubs = app(FfbbClient::class)->searchClubs('cholet');

        $this->assertCount(3, $clubs);
        $this->assertSame('8849', $clubs[0]['id']);
        $this->assertSame('CHOLET BASKET', $clubs[0]['name']);
        $this->assertSame('11be7beb-11b1-4898-9c13-0c7eac7e7097', $clubs[0]['logo_id']);
        $this->assertSame('CHOLET', $clubs[0]['city']);
    }

    public function test_sync_does_nothing_without_a_club(): void
    {
        Http::fake();

        $this->artisan('ffbb:sync')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(0, Game::count());
    }

    public function test_sync_stores_teams_and_matches_with_home_on_the_left(): void
    {
        $this->fakeApi();
        Setting::put('club.id', '8849');

        $this->artisan('ffbb:sync')->assertSuccessful();

        $this->assertSame(6, Team::count());
        $this->assertSame(4, Game::count());

        // Away match: club is on the right, scores follow home/away.
        $away = Game::where('ffbb_id', '200000014919126')->firstOrFail();
        $this->assertFalse($away->club_is_home);
        $this->assertSame('MAULEVRIER - 1', $away->home_name);
        $this->assertSame('CHOLET BASKET - 4', $away->away_name);
        $this->assertSame(28, $away->home_score);
        $this->assertSame(42, $away->away_score);
        $this->assertSame('U9', $away->category);
        $this->assertSame('2026-11-28 10:00', $away->starts_at->format('Y-m-d H:i'));

        $this->assertNotNull(Setting::get('sync.last_success_at'));
    }

    public function test_sync_keeps_matches_that_left_the_api_window(): void
    {
        $this->fakeApi();
        Setting::put('club.id', '8849');
        $this->artisan('ffbb:sync');

        Http::fake([
            '*/api/v1/club/8849/teams' => Http::response($this->fixture('teams')),
            '*/api/v1/club/8849/matches*' => Http::response(['matches' => [], 'pagination' => ['has_more' => false]]),
        ]);
        $this->artisan('ffbb:sync')->assertSuccessful();

        $this->assertSame(4, Game::count());
    }

    public function test_sync_failure_is_recorded(): void
    {
        Http::fake(['*' => Http::response('down', 503)]);
        Setting::put('club.id', '8849');

        $this->artisan('ffbb:sync')->assertFailed();

        $this->assertNotNull(Setting::get('sync.last_error'));
    }
}
