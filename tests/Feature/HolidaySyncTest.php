<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\User;
use App\Services\Academic\HolidayService;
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

    public function test_page_lists_holidays_and_sync_endpoint_stores_them(): void
    {
        $admin = User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
        Holiday::factory()->create(['date' => '2026-01-01', 'name' => 'Tahun Baru']);

        $this->actingAs($admin)
            ->get('/academic/settings/holidays?year=2026')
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
            ->from('/academic/settings/holidays?year=2026')
            ->post('/academic/settings/holidays/sync', ['year' => 2026])
            ->assertRedirect('/academic/settings/holidays?year=2026')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('holidays', ['name' => 'HUT RI']);
    }

    public function test_sensei_cannot_manage_holidays(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);

        $this->actingAs($sensei)->get('/academic/settings/holidays')->assertForbidden();
        $this->actingAs($sensei)->post('/academic/settings/holidays/sync', ['year' => 2026])->assertForbidden();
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
