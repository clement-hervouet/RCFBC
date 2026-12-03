<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected const ADMIN = 'http://admin.test';

    public function test_account_is_locked_after_five_failures_even_with_the_right_password(): void
    {
        User::factory()->create(['email' => 'admin@example.com', 'password' => 'un-mot-de-passe-long']);

        // Different IPs, so only the per-account limit applies.
        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->post(self::ADMIN.'/login', ['email' => 'admin@example.com', 'password' => 'faux'])
                ->assertSessionHasErrors('email');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post(self::ADMIN.'/login', ['email' => 'ADMIN@example.com', 'password' => 'un-mot-de-passe-long'])
            ->assertSessionHasErrors(['email' => 'Trop de tentatives. Réessayez dans 15 minute(s).']);

        $this->assertGuest();
    }

    public function test_successful_login_clears_the_account_counter(): void
    {
        User::factory()->create(['email' => 'admin@example.com', 'password' => 'un-mot-de-passe-long']);

        $this->post(self::ADMIN.'/login', ['email' => 'admin@example.com', 'password' => 'faux']);
        $this->post(self::ADMIN.'/login', ['email' => 'admin@example.com', 'password' => 'un-mot-de-passe-long']);

        $this->assertAuthenticated();
        $this->assertSame(0, RateLimiter::attempts('login:account:admin@example.com'));
    }

    public function test_login_route_is_throttled_per_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(self::ADMIN.'/login', ['email' => "x{$i}@example.com", 'password' => 'faux']);
        }

        $this->post(self::ADMIN.'/login', ['email' => 'y@example.com', 'password' => 'faux'])->assertStatus(429);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get(self::ADMIN.'/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Content-Security-Policy');

        $this->get('http://site.test/')->assertHeader('X-Frame-Options', 'DENY')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_admin_pages_need_a_login(): void
    {
        foreach (['/settings', '/setup/club', '/setup/colors'] as $path) {
            $this->get(self::ADMIN.$path)->assertRedirect(self::ADMIN.'/login');
        }

        foreach (['/settings', '/sync', '/settings/logo', '/setup/club', '/setup/colors'] as $path) {
            $this->post(self::ADMIN.$path)->assertRedirect(self::ADMIN.'/login');
        }
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get(self::ADMIN.'/register')->assertNotFound();
        $this->post(self::ADMIN.'/register')->assertNotFound();
    }
}
