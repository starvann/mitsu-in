<?php

namespace Tests\Unit;

use App\Services\Academic\AttendanceSettingsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_alpha_is_disabled_by_default(): void
    {
        $service = new AttendanceSettingsService;

        $this->assertFalse($service->autoAlphaEnabled());
        $this->assertFalse($service->autoAlphaDueNow(Carbon::parse('2026-12-07 10:00:00')));
    }

    public function test_due_only_after_configured_time_on_selected_day(): void
    {
        $service = new AttendanceSettingsService;
        $service->updateAutoAlpha(['enabled' => true, 'time' => '09:00', 'days' => [1]]);

        $this->assertFalse($service->autoAlphaDueNow(Carbon::parse('2026-12-07 08:59:00')));
        $this->assertTrue($service->autoAlphaDueNow(Carbon::parse('2026-12-07 09:00:00')));
        $this->assertFalse($service->autoAlphaDueNow(Carbon::parse('2026-12-08 09:00:00')));
    }

    public function test_mark_run_prevents_second_run_on_same_day(): void
    {
        $service = new AttendanceSettingsService;
        $service->updateAutoAlpha(['enabled' => true, 'time' => '06:00', 'days' => [1]]);

        $service->markRun(Carbon::parse('2026-12-07 06:01:00'));

        $this->assertFalse($service->autoAlphaDueNow(Carbon::parse('2026-12-07 06:02:00')));
        $this->assertTrue($service->autoAlphaDueNow(Carbon::parse('2026-12-14 06:02:00')));
    }
}
