<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Setting;
use App\Services\Ffbb\ClubSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected const SITE = 'http://site.test';

    protected function setUp(): void
    {
        parent::setUp();

        Setting::put('club.id', '8849');
        Setting::put('club.name', 'CHOLET BASKET');
        Setting::put('club.logo_id', '11be7beb-11b1-4898-9c13-0c7eac7e7097');
        Setting::put('setup.completed', true);

        $rows = json_decode(file_get_contents(base_path('tests/Fixtures/ffbb/matches.json')), true)['matches'];
        $sync = app(ClubSync::class);
        foreach ($rows as $row) {
            Game::create(['ffbb_id' => $row['ffbbMatchId']] + $sync->mapGame('8849', $row));
        }
        // A senior match, to check the youngest-first order.
        Game::create(['ffbb_id' => 'senior-1'] + $sync->mapGame('8849', [
            'team' => 'CHOLET BASKET', 'opponent' => 'ANGERS', 'dateISO' => '2026-11-29', 'time' => '15:30',
            'isHome' => true, 'competition' => 'NATIONALE FEMININE 2', 'poule' => 'Poule C', 'isPlayed' => true,
            'scoreEquipe1' => 70, 'scoreEquipe2' => 65,
        ]));
    }

    public function test_home_lists_matches_youngest_first_with_logo(): void
    {
        $response = $this->get(self::SITE.'/')->assertOk();

        $response->assertSee('CHOLET BASKET')
            ->assertSee('/logos/11be7beb-11b1-4898-9c13-0c7eac7e7097', false)
            ->assertSeeInOrder(['U9', 'Seniors'])
            ->assertSee('Départementale masculine U9 - Division 2 - Phase 2')
            ->assertSee('70')
            ->assertDontSee('admin');
    }

    public function test_home_team_is_rendered_left_of_away_team(): void
    {
        // Away match: MAULEVRIER (home) must come before CHOLET BASKET - 4.
        $this->get(self::SITE.'/?equipe='.urlencode('CHOLET BASKET - 4'))
            ->assertOk()
            ->assertSeeInOrder(['MAULEVRIER - 1', '28', '42', 'CHOLET BASKET - 4']);
    }

    public function test_only_the_winning_score_is_bold(): void
    {
        $this->get(self::SITE.'/?categorie=SE')
            ->assertSee('<span class="winner">70</span>', false)
            ->assertSee('<span class="">65</span>', false);
    }

    public function test_past_matches_without_score_are_hidden(): void
    {
        $sync = app(ClubSync::class);
        Game::create(['ffbb_id' => 'past-no-score'] + $sync->mapGame('8849', [
            'team' => 'CHOLET BASKET', 'opponent' => 'OUBLIE', 'dateISO' => now()->subDays(3)->toDateString(), 'time' => '15:00',
            'isHome' => true, 'competition' => 'Pré régionale masculine', 'isPlayed' => false,
        ]));
        Game::create(['ffbb_id' => 'future'] + $sync->mapGame('8849', [
            'team' => 'CHOLET BASKET', 'opponent' => 'A VENIR', 'dateISO' => now()->addDays(3)->toDateString(), 'time' => '15:00',
            'isHome' => true, 'competition' => 'Pré régionale masculine', 'isPlayed' => false,
        ]));

        $this->get(self::SITE.'/')->assertDontSee('OUBLIE')->assertSee('A VENIR');
    }

    public function test_weekend_layout_splits_days(): void
    {
        Setting::put('theme.layout', 'weekend');

        // Fixture: Saturday 28 Nov (youth) and Sunday 29 Nov (seniors).
        $this->get(self::SITE.'/')
            ->assertSeeInOrder(['Week-end du 28 novembre 2026', 'Samedi 28 novembre', 'Dimanche 29 novembre', 'ANGERS']);
    }

    public function test_team_one_before_team_two_and_ten(): void
    {
        $sync = app(ClubSync::class);
        foreach (['10' => 'DIX', '2' => 'DEUX', '1' => 'UN'] as $n => $opponent) {
            Game::create(['ffbb_id' => 'eq'.$n] + $sync->mapGame('8849', [
                'team' => 'CHOLET BASKET - '.$n, 'opponent' => $opponent, 'dateISO' => now()->addDay()->toDateString(), 'time' => '10:00',
                'isHome' => true, 'competition' => 'Départementale masculine U15', 'isPlayed' => true, 'scoreEquipe1' => 1, 'scoreEquipe2' => 0,
            ]));
        }

        foreach (['teams', 'weekend', 'cards'] as $layout) {
            Setting::put('theme.layout', $layout);
            $this->get(self::SITE.'/')->assertSeeInOrder(['>UN<', '>DEUX<', '>DIX<'], false);
        }
    }

    public function test_results_by_level_then_upcoming_by_time(): void
    {
        $sync = app(ClubSync::class);
        $day = now()->addDays(2)->toDateString();
        $add = fn (string $id, string $opponent, string $competition, string $time, bool $played, string $team = 'CHOLET BASKET - 2') => Game::create(['ffbb_id' => $id] + $sync->mapGame('8849', [
            'team' => $team, 'opponent' => $opponent, 'dateISO' => $day, 'time' => $time, 'isHome' => true,
            'competition' => $competition, 'isPlayed' => $played, 'scoreEquipe1' => $played ? 50 : null, 'scoreEquipe2' => $played ? 40 : null,
        ]));
        $add('r-se', 'RES SENIOR', 'Pré régionale masculine', '09:00', true);
        $add('r-se1', 'RES SE EQ1', 'Nationale masculine 3', '20:00', true, 'CHOLET BASKET - 1');
        $add('r-u11', 'RES U11', 'Départementale masculine U11', '11:00', true);
        $add('u-u17', 'AV U17', 'Départementale masculine U17', '14:00', false);
        $add('u-u13', 'AV U13', 'Départementale masculine U13', '16:00', false);

        foreach (['weekend', 'cards'] as $layout) {
            Setting::put('theme.layout', $layout);
            $this->get(self::SITE.'/?periode=tout')->assertSeeInOrder(['RES U11', 'RES SE EQ1', 'RES SENIOR', 'AV U17', 'AV U13']);
        }
    }

    public function test_filters_narrow_the_list(): void
    {
        $this->get(self::SITE.'/?categorie=SE')->assertSee('ANGERS')->assertDontSee('MAULEVRIER - 1');
        $this->get(self::SITE.'/?lieu=exterieur')->assertSee('MAULEVRIER - 1')->assertDontSee('ANGERS');
        $this->get(self::SITE.'/?genre=F')->assertSee('ANGERS')->assertDontSee('MAULEVRIER - 1');
        $this->get(self::SITE.'/?categorie=XYZ')->assertOk()->assertSee('ANGERS'); // invalid value ignored
        $this->get(self::SITE.'/?categorie=U13')->assertSee('Aucun match ne correspond');
    }

    public function test_every_layout_renders(): void
    {
        foreach (['teams', 'weekend', 'cards'] as $layout) {
            Setting::put('theme.layout', $layout);
            $this->get(self::SITE.'/')->assertOk()->assertSee('layout-'.$layout, false)->assertSee('ANGERS');
        }

        Setting::put('theme.layout', 'weekend');
        $this->get(self::SITE.'/')->assertSee('Week-end du 28 novembre 2026');
    }

    public function test_accent_colours_are_applied(): void
    {
        Setting::put('theme.primary', '#d7191e');
        Setting::put('theme.secondary', '#111111');

        $this->get(self::SITE.'/')->assertSee('--primary: #d7191e', false)->assertSee('--secondary: #111111', false);
    }

    public function test_logos_are_fetched_once_then_served_from_cache(): void
    {
        Storage::fake('local');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        Http::fake([
            'ffbb-api.desimone.fr/*' => Http::response(['detail' => 'Asset introuvable.'], 404),
            'api.ffbb.com/*' => Http::response($png, 200, ['Content-Type' => 'image/png']),
        ]);

        $id = '11be7beb-11b1-4898-9c13-0c7eac7e7097';
        $this->get(self::SITE.'/logos/'.$id)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(self::SITE.'/logos/'.$id)->assertOk();

        Http::assertSentCount(2); // proxy miss + fallback, then cache
        Storage::disk('local')->assertExists('logos/'.$id);
        Storage::disk('local')->assertExists('logos/'.$id.'-square.png');
    }

    public function test_unknown_logo_is_a_404(): void
    {
        Storage::fake('local');
        Http::fake(['*' => Http::response('nope', 404)]);

        $this->get(self::SITE.'/logos/00000000-0000-0000-0000-000000000000')->assertNotFound();
        $this->get(self::SITE.'/logos/not-a-uuid')->assertNotFound();
    }

    public function test_match_cards_do_not_show_the_venue(): void
    {
        $this->get(self::SITE.'/')->assertOk()->assertDontSee('SALLE ');
    }

    public function test_team_without_logo_gets_an_initials_badge(): void
    {
        $sync = app(ClubSync::class);
        Game::create(['ffbb_id' => 'no-logo'] + $sync->mapGame('8849', [
            'team' => 'CHOLET BASKET', 'opponent' => 'IE - CTC NORD MAYENNE BASKET - 1', 'dateISO' => now()->addDay()->toDateString(),
            'time' => '15:00', 'isHome' => true, 'competition' => 'Pré régionale masculine', 'isPlayed' => false,
        ]));

        $this->get(self::SITE.'/')->assertSee('aria-hidden="true">NM</span>', false);
    }
}
