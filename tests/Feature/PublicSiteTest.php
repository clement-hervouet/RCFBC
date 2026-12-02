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
}
