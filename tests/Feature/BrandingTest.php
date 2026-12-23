<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use App\Services\BrandingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    public function test_admin_can_update_branding_and_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->put('/academic/settings/branding', [
                'app_name' => 'Mitsu Uji',
                'app_subname' => 'LPK Mitsu Uji',
                'logo' => UploadedFile::fake()->image('logo.png', 320, 120),
            ])
            ->assertRedirect();

        $branding = app(BrandingService::class)->shared();

        $this->assertSame('Mitsu Uji', $branding['app_name']);
        $this->assertSame('LPK Mitsu Uji', $branding['app_subname']);
        $this->assertNotNull($branding['logo_path']);
        $this->assertNotNull($branding['logo_url']);
        Storage::disk('public')->assertExists($branding['logo_path']);

        $this->actingAs($this->admin())
            ->get('/academic')
            ->assertOk()
            ->assertSee('Mitsu Uji')
            ->assertSee('LPK Mitsu Uji');

        auth()->logout();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Mitsu Uji')
            ->assertSee('LPK Mitsu Uji');
    }

    public function test_branding_is_only_editable_by_admin(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);

        $this->actingAs($sensei)
            ->get('/academic/settings/branding')
            ->assertForbidden();

        $this->actingAs($sensei)
            ->put('/academic/settings/branding', [
                'app_name' => 'Tidak Boleh',
            ])
            ->assertForbidden();
    }

    public function test_reset_restores_defaults_and_deletes_uploaded_logo(): void
    {
        Storage::fake('public');
        $branding = app(BrandingService::class);

        $this->actingAs($this->admin())
            ->put('/academic/settings/branding', [
                'app_name' => 'Sementara',
                'app_subname' => 'Sementara LPK',
                'logo' => UploadedFile::fake()->image('logo.png'),
            ]);

        $logoPath = $branding->settings()['logo_path'];
        Storage::disk('public')->assertExists($logoPath);

        $this->actingAs($this->admin())
            ->post('/academic/settings/branding/reset')
            ->assertRedirect();

        $this->assertDatabaseMissing('app_settings', ['key' => 'branding']);
        Storage::disk('public')->assertMissing($logoPath);
        $this->assertSame('Mitsu-in', $branding->settings()['app_name']);
    }

    public function test_app_setting_can_store_branding_json(): void
    {
        AppSetting::create([
            'key' => 'branding',
            'value' => ['app_name' => 'Contoh', 'app_subname' => 'LPK Contoh', 'logo_path' => null],
        ]);

        $this->assertDatabaseHas('app_settings', ['key' => 'branding']);
    }
}
