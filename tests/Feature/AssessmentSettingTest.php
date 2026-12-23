<?php

namespace Tests\Feature;

use App\Enums\AssessmentCategory;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\Academic\AssessmentSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentSettingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    public function test_admin_can_open_settings_and_defaults_have_no_limits_or_thresholds(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/academic/settings')
            ->assertOk()
            ->assertSee('Parameter penilaian')
            ->assertSee('Tanpa batas atas');

        $service = app(AssessmentSettingService::class);

        foreach (AssessmentCategory::cases() as $category) {
            $this->assertNull($service->maxFor($category));
            $this->assertNull($service->thresholdFor($category));
        }
    }

    public function test_admin_can_update_assessment_parameters(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/academic/settings/assessment', [
                'nilai_maks' => [
                    'shiken' => '100',
                    'ujikom' => '120.5',
                    'kotoba' => '',
                    'kanji' => '50',
                ],
                'ambang_lulus' => [
                    'shiken' => '75',
                    'ujikom' => '',
                    'kotoba' => '',
                    'kanji' => '',
                ],
                'rumus' => 'Rata-rata nilai mentah',
            ])
            ->assertRedirect();

        $stored = AppSetting::where('key', 'penilaian')->firstOrFail()->value;
        $this->assertEquals(100, $stored['nilai_maks']['shiken']);
        $this->assertEquals(120.5, $stored['nilai_maks']['ujikom']);
        $this->assertNull($stored['nilai_maks']['kotoba']);
        $this->assertEquals(50, $stored['nilai_maks']['kanji']);
        $this->assertEquals(75, $stored['ambang_lulus']['shiken']);
        $this->assertNull($stored['ambang_lulus']['ujikom']);
        $this->assertSame('Rata-rata nilai mentah', $stored['rumus']);

        $service = app(AssessmentSettingService::class);
        $this->assertSame(100.0, $service->maxFor('shiken'));
        $this->assertSame(50.0, $service->maxFor('kanji'));
        $this->assertNull($service->maxFor('kotoba'));
        $this->assertSame(75.0, $service->thresholdFor('shiken'));

        $this->actingAs($admin)
            ->get('/academic/settings')
            ->assertOk()
            ->assertSee('Rata-rata nilai mentah')
            ->assertSee('value="120.5"', false);
    }

    public function test_parameters_reject_negative_and_threshold_above_maximum(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/academic/settings/assessment', [
                'nilai_maks' => ['kanji' => '-1'],
            ])
            ->assertSessionHasErrors('nilai_maks.kanji');

        $this->actingAs($admin)
            ->post('/academic/settings/assessment', [
                'nilai_maks' => ['shiken' => '80'],
                'ambang_lulus' => ['shiken' => '81'],
            ])
            ->assertSessionHasErrors('ambang_lulus.shiken');

        $this->assertDatabaseMissing('app_settings', ['key' => 'penilaian']);
    }

    public function test_only_admin_can_update_assessment_parameters(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);

        $this->actingAs($sensei)
            ->post('/academic/settings/assessment', [
                'nilai_maks' => ['shiken' => 100],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('app_settings', ['key' => 'penilaian']);
    }
}
