<?php

namespace Tests\Unit;

use App\Services\Academic\LegacyMigrationSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyMigrationSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_reimport_is_allowed_by_default(): void
    {
        $service = new LegacyMigrationSettingsService;

        $this->assertTrue($service->allowsReimport());
    }

    public function test_reimport_setting_can_be_disabled_and_enabled_again(): void
    {
        $service = new LegacyMigrationSettingsService;

        $service->updateAllowsReimport(false);

        $this->assertFalse($service->allowsReimport());

        $service->updateAllowsReimport(true);

        $this->assertTrue($service->allowsReimport());
    }
}
