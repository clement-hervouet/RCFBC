<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminSetupTest extends TestCase
{
    use RefreshDatabase;

    protected const ADMIN = 'http://admin.test';

    protected const SITE = 'http://site.test';

    protected function fixture(string $name): array
    {
        return json_decode(file_get_contents(base_path("tests/Fixtures/ffbb/{$name}.json")), true);
    }

    protected function admin(): User
    {
        return User::factory()->create(['email' => 'admin@example.com', 'password' => 'un-mot-de-passe-long']);
    }

    public function test_public_site_is_empty_until_setup_is_done(): void
    {
        $this->get(self::SITE.'/')->assertOk()->assertDontSee('login')->assertDontSee('Connexion');
    }

    public function test_admin_login_is_not_served_on_the_public_host(): void
    {
        $this->get(self::SITE.'/login')->assertNotFound();
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get(self::ADMIN.'/settings')->assertRedirect(self::ADMIN.'/login');
    }

    public function test_admin_can_log_in(): void
    {
        $this->admin();

        $this->post(self::ADMIN.'/login', ['email' => 'admin@example.com', 'password' => 'un-mot-de-passe-long'])
            ->assertRedirect(self::ADMIN);

        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->admin();

        $this->post(self::ADMIN.'/login', ['email' => 'admin@example.com', 'password' => 'faux'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_first_setup_goes_through_club_then_colours(): void
    {
        Http::fake([
            '*/api/v1/search*' => Http::response($this->fixture('search')),
            '*/api/v1/club/8849/teams' => Http::response($this->fixture('teams')),
            '*/api/v1/club/8849/matches*' => Http::response($this->fixture('matches')),
            '*/api/v1/club/8849' => Http::response(['id' => '8849', 'nom' => 'CHOLET BASKET', 'logo' => ['id' => 'abc', 'gradient_color' => '#d7191e']]),
        ]);
        $this->actingAs($this->admin());

        // Settings are locked until a club is chosen.
        $this->get(self::ADMIN.'/settings')->assertRedirect(self::ADMIN.'/setup/club');

        $this->get(self::ADMIN.'/setup/club?q=cholet')->assertOk()->assertSee('CHOLET BASKET')->assertSee('CHOLET JF');

        $this->post(self::ADMIN.'/setup/club', ['club_id' => '8849'])->assertRedirect(self::ADMIN.'/setup/colors');
        $this->assertSame('8849', Setting::clubId());
        $this->assertSame('CHOLET BASKET', Setting::get('club.name'));

        // Still not finished: colours are required first.
        $this->get(self::ADMIN.'/settings')->assertRedirect(self::ADMIN.'/setup/colors');
        $this->get(self::SITE.'/')->assertDontSee('CHOLET BASKET');

        // The club's logo colour is suggested.
        $this->get(self::ADMIN.'/setup/colors')->assertOk()->assertSee('#d7191e');

        $this->post(self::ADMIN.'/setup/colors', ['primary' => '#D7191E', 'secondary' => '#111111'])
            ->assertRedirect(self::ADMIN.'/settings');

        $this->assertSame('#d7191e', Setting::get('theme.primary'));
        $this->get(self::ADMIN.'/settings')->assertOk()->assertSee('CHOLET BASKET');
        $this->get(self::SITE.'/')->assertSee('CHOLET BASKET');
    }

    public function test_invalid_colours_are_rejected(): void
    {
        $this->actingAs($this->admin());
        Setting::put('club.id', '8849');

        $this->post(self::ADMIN.'/setup/colors', ['primary' => 'red', 'secondary' => '#111111'])
            ->assertSessionHasErrors('primary');

        $this->assertFalse((bool) Setting::get('setup.completed'));
    }

    public function test_settings_update_layout_and_colours(): void
    {
        $this->actingAs($this->admin());
        Setting::put('club.id', '8849');
        Setting::put('setup.completed', true);

        $this->post(self::ADMIN.'/settings', ['layout' => 'cards', 'primary' => '#000000', 'secondary' => '#ffffff'])
            ->assertSessionHasNoErrors();

        $this->assertSame('cards', Setting::get('theme.layout'));

        $this->post(self::ADMIN.'/settings', ['layout' => 'nope', 'primary' => '#000000', 'secondary' => '#ffffff'])
            ->assertSessionHasErrors('layout');
    }

    public function test_admin_create_command(): void
    {
        $this->artisan('admin:create', ['email' => 'clem@example.com'])
            ->expectsQuestion('Mot de passe (12 caractères minimum)', 'un-mot-de-passe-long')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'clem@example.com']);

        $this->artisan('admin:create', ['email' => 'clem@example.com'])
            ->expectsQuestion('Mot de passe (12 caractères minimum)', 'court')
            ->assertFailed();
    }
}
