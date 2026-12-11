<?php

namespace Tests\Feature;

use App\Models\LegacyMigration;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class LegacyMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_run_sispensi_migration_only_once(): void
    {
        $admin = User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
        $file = UploadedFile::fake()->createWithContent('backup.json', json_encode([
            'activeStudents' => [[
                'nim' => 'LPK-25-001',
                'nama' => 'Siswa Legacy',
                'kelamin' => 'Laki-laki',
                'ttl' => 'Banyuputih, 01-01-2000',
            ]],
        ]));

        $response = $this->actingAs($admin)->post('/academic/students/migration', ['file' => $file]);

        $response->assertRedirect('/academic/students');
        $this->assertDatabaseHas('students', ['nis' => 'LPK-25-001', 'nama' => 'Siswa Legacy']);
        $this->assertDatabaseCount('legacy_migrations', 1);

        $second = UploadedFile::fake()->createWithContent('backup.json', json_encode(['activeStudents' => []]));
        $this->actingAs($admin)->from('/academic/students/migration')
            ->post('/academic/students/migration', ['file' => $second])
            ->assertRedirect('/academic/students/migration')
            ->assertSessionHasErrors('file');

        $this->assertSame(1, LegacyMigration::count());
        $this->assertSame(1, Student::where('nis', 'LPK-25-001')->count());
    }
}
