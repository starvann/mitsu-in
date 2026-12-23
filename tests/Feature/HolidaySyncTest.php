<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\User;
use App\Services\Academic\AttendanceSettingsService;
use App\Services\Academic\HolidayService;
use App\Services\Academic\LegacyMigrationSettingsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HolidaySyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_syncs_current_year(): void
    {
        Http::fake([
            HolidayService::API_URL.'*' => Http::response([
                'success' => true,
                'data' => [
                    ['date' => '2026-01-01', 'name' => 'Tahun Baru', 'type' => 'holiday'],
                ],
            ]),
        ]);

        $this->artisan('app:sync-holidays', ['--year' => 2026])
            ->expectsOutputToContain('Tahun 2026: 1 hari libur (1 baru, 0 diperbarui).')
            ->assertSuccessful();

        $this->assertSame(1, Holiday::query()->count());
    }

    public function test_legacy_settings_url_redirects_to_new_page(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);

        $this->actingAs($admin)
            ->get('/academic/settings/holidays?year=2026')
            ->assertRedirect('/academic/settings?year=2026');
    }

    public function test_page_lists_holidays_and_sync_endpoint_stores_them(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        Holiday::factory()->create(['date' => '2026-01-01', 'name' => 'Tahun Baru']);

        $this->actingAs($admin)
            ->get('/academic/settings?year=2026')
            ->assertOk()
            ->assertSee('Tahun Baru');

        Http::fake([
            HolidayService::API_URL.'*' => Http::response([
                'success' => true,
                'data' => [
                    ['date' => '2026-08-17', 'name' => 'HUT RI', 'type' => 'holiday'],
                ],
            ]),
        ]);

        $this->actingAs($admin)
            ->from('/academic/settings?year=2026')
            ->post('/academic/settings/holidays/sync', ['year' => 2026])
            ->assertRedirect('/academic/settings?year=2026')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('holidays', ['name' => 'HUT RI']);
    }

    public function test_sensei_cannot_manage_settings(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);

        $this->actingAs($sensei)->get('/academic/settings')->assertForbidden();
        $this->actingAs($sensei)->post('/academic/settings/holidays/sync', ['year' => 2026])->assertForbidden();
        $this->actingAs($sensei)->post('/academic/settings/attendance', [
            'time' => '06:00',
            'days' => [1],
        ])->assertForbidden();
        $this->actingAs($sensei)->post('/academic/settings/attendance/dry-run')->assertForbidden();
        $this->actingAs($sensei)->post('/academic/settings/import', [])->assertForbidden();
    }

    public function test_settings_page_saves_auto_alpha_and_runs_dry_run(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);

        $this->actingAs($admin)
            ->get('/academic/settings')
            ->assertOk()
            ->assertSee('Auto-alpha')
            ->assertSee('Izinkan impor ulang Sispensi');

        $this->actingAs($admin)
            ->post('/academic/settings/attendance', [
                'enabled' => '1',
                'time' => '21:00',
                'days' => [1, 3, 5],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $settings = app(AttendanceSettingsService::class);
        $this->assertTrue($settings->autoAlphaEnabled());
        $this->assertSame([1, 3, 5], $settings->settings()['auto_alpha']['days']);

        $this->actingAs($admin)
            ->post('/academic/settings/attendance/dry-run')
            ->assertRedirect();
    }

    public function test_settings_page_saves_import_reimport_switch(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $settings = app(LegacyMigrationSettingsService::class);

        $this->actingAs($admin)
            ->post('/academic/settings/import', [])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($settings->allowsReimport());

        $this->actingAs($admin)
            ->post('/academic/settings/import', ['allow_reimport' => '1'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($settings->allowsReimport());
    }

    public function test_dry_run_targets_today_or_yesterday_by_schedule_time(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        app(AttendanceSettingsService::class)->updateAutoAlpha([
            'enabled' => true,
            'time' => '06:00',
            'days' => [1, 2, 3, 4, 5, 6, 7],
        ]);

        $this->travelTo(Carbon::parse('2026-12-15 05:00:00'));
        $this->actingAs($admin)->post('/academic/settings/attendance/dry-run')
            ->assertRedirect()
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'kemarin'));

        $this->travelTo(Carbon::parse('2026-12-15 07:00:00'));
        $this->actingAs($admin)->post('/academic/settings/attendance/dry-run')
            ->assertRedirect()
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'hari ini'));
    }

    public function test_command_reports_failure_without_crashing(): void
    {
        Http::fake([
            HolidayService::API_URL.'*' => Http::response('down', 500),
        ]);

        $this->artisan('app:sync-holidays', ['--year' => 2026])->assertFailed();

        $this->assertSame(0, Holiday::query()->count());
    }
}
