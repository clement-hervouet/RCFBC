<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClubLogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Setting::put('club.id', '8849');
        Setting::put('club.name', 'CHOLET BASKET');
        Setting::put('club.logo_id', '11be7beb-11b1-4898-9c13-0c7eac7e7097');
        Setting::put('setup.completed', true);
        $this->actingAs(User::factory()->create());
    }

    public function test_admin_can_upload_and_remove_a_logo(): void
    {
        $file = UploadedFile::fake()->image('logo.png', 300, 300);

        $this->post('http://admin.test/settings/logo', ['logo' => $file])->assertSessionHasNoErrors();

        $custom = Setting::get('club.custom_logo');
        Storage::disk('local')->assertExists($custom['path']);

        // The public site uses it everywhere, and it is served.
        $this->get('http://site.test/')->assertSee('/club-logo?v='.$custom['version'], false)->assertDontSee('/logos/11be7beb', false);
        $this->get('http://site.test/club-logo?v='.$custom['version'])->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->post('http://admin.test/settings/logo/remove')->assertRedirect();
        $this->assertNull(Setting::get('club.custom_logo'));
        $this->get('http://site.test/')->assertSee('/logos/11be7beb', false);
        $this->get('http://site.test/club-logo')->assertNotFound();
    }

    public function test_non_image_upload_is_rejected(): void
    {
        $file = UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf');

        $this->post('http://admin.test/settings/logo', ['logo' => $file])->assertSessionHasErrors('logo');
        $this->assertNull(Setting::get('club.custom_logo'));
    }
}
