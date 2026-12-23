<?php

namespace Tests\Feature;

use App\Models\LegacyMigration;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\LegacyMigrationSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class LegacyMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_run_sispensi_migration_multiple_times_by_default(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);

        $first = UploadedFile::fake()->createWithContent('backup.json', json_encode([
            'activeStudents' => [[
                'nim' => 'LPK-25-001',
                'nama' => 'Siswa Legacy',
                'kelamin' => 'Laki-laki',
                'ttl' => 'Banyuputih, 01-01-2000',
            ]],
        ]));

        $response = $this->actingAs($admin)->post('/academic/students/migration', ['file' => $first]);

        $response->assertRedirect('/academic/students');
        $this->assertDatabaseHas('students', ['nis' => 'LPK-25-001', 'nama' => 'Siswa Legacy']);
        $this->assertDatabaseCount('legacy_migrations', 1);

        $second = UploadedFile::fake()->createWithContent('backup.json', json_encode([
            'activeStudents' => [[
                'nim' => 'LPK-25-001',
                'nama' => 'Siswa Legacy Diperbarui',
                'kelamin' => 'Laki-laki',
                'ttl' => 'Banyuputih, 01-01-2000',
            ]],
        ]));

        $this->actingAs($admin)
            ->post('/academic/students/migration', ['file' => $second])
            ->assertRedirect('/academic/students')
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Student::where('nis', 'LPK-25-001')->count());
        $this->assertDatabaseHas('students', ['nis' => 'LPK-25-001', 'nama' => 'Siswa Legacy Diperbarui']);
        $this->assertSame(2, LegacyMigration::count());
    }

    public function test_admin_cannot_reimport_when_switch_is_disabled(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        app(LegacyMigrationSettingsService::class)->updateAllowsReimport(false);

        $first = UploadedFile::fake()->createWithContent('backup.json', json_encode([
            'activeStudents' => [[
                'nim' => 'LPK-25-001',
                'nama' => 'Siswa Legacy',
                'kelamin' => 'Laki-laki',
                'ttl' => 'Banyuputih, 01-01-2000',
            ]],
        ]));

        $this->actingAs($admin)->post('/academic/students/migration', ['file' => $first])
            ->assertRedirect('/academic/students');

        $second = UploadedFile::fake()->createWithContent('backup.json', json_encode(['activeStudents' => []]));

        $this->actingAs($admin)->from('/academic/students/migration')
            ->post('/academic/students/migration', ['file' => $second])
            ->assertRedirect('/academic/students/migration')
            ->assertSessionHasErrors('file');

        $this->assertSame(1, LegacyMigration::count());
        $this->assertSame(1, Student::where('nis', 'LPK-25-001')->count());
    }

    public function test_migration_page_shows_locked_state_and_history(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        app(LegacyMigrationSettingsService::class)->updateAllowsReimport(false);

        $file = UploadedFile::fake()->createWithContent('backup.json', json_encode([
            'activeStudents' => [[
                'nim' => 'LPK-25-001',
                'nama' => 'Siswa Legacy',
                'kelamin' => 'Laki-laki',
                'ttl' => 'Banyuputih, 01-01-2000',
            ]],
        ]));

        $this->actingAs($admin)->post('/academic/students/migration', ['file' => $file]);

        $this->actingAs($admin)
            ->get('/academic/students/migration')
            ->assertOk()
            ->assertSee('Migrasi Sispensi dikunci setelah impor pertama.')
            ->assertSee('Riwayat Migrasi')
            ->assertDontSee('Jalankan migrasi ulang');
    }
}
