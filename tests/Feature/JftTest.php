<?php

namespace Tests\Feature;

use App\Models\JobAchievement;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\JftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JftTest extends TestCase
{
    use RefreshDatabase;

    public function test_achievement_page_renders_with_job_consistency_warning(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id, 'nama' => 'Siswa Job']);
        JobAchievement::factory()->create([
            'student_id' => $student->id,
            'status' => 'Lolos Job',
        ]);

        $this->actingAs($admin)
            ->get('/academic/achievements?kelas_id='.$class->id)
            ->assertOk()
            ->assertSee('Siswa Job')
            ->assertSee('tidak konsisten');
    }

    public function test_jft_category_boundaries(): void
    {
        $service = new JftService;

        $this->assertSame('Bawah A1', $service->category(144)['level']);
        $this->assertSame('A1', $service->category(145)['level']);
        $this->assertSame('A1', $service->category(174)['level']);
        $this->assertSame('A2.1', $service->category(175)['level']);
        $this->assertSame('A2.1', $service->category(199)['level']);
        $this->assertSame('A2', $service->category(200)['level']);
        $this->assertNull($service->category(null));
    }

    public function test_admin_can_upsert_jft_and_points_are_capped_at_250(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $student = Student::factory()->create();

        $this->actingAs($admin)->post('/academic/achievements/jft', [
            'student_id' => $student->id,
            'poin' => 200,
            'tanggal_ujian' => '2026-12-01',
            'nomor_registrasi' => 'JFT-001',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/academic/achievements/jft', [
            'student_id' => $student->id,
            'poin' => 210,
            'tanggal_ujian' => '2026-12-02',
            'nomor_registrasi' => 'JFT-002',
        ])->assertRedirect();

        $this->assertDatabaseCount('jft_achievements', 1);
        $this->assertDatabaseHas('jft_achievements', [
            'student_id' => $student->id,
            'poin' => 210,
            'nomor_registrasi' => 'JFT-002',
        ]);

        $this->actingAs($admin)->post('/academic/achievements/jft', [
            'student_id' => $student->id,
            'poin' => 251,
        ])->assertSessionHasErrors('poin');
    }

    public function test_job_status_is_validated_and_upserted_once_per_student(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $student = Student::factory()->create();

        $this->actingAs($admin)->post('/academic/achievements/job', [
            'student_id' => $student->id,
            'status' => 'Tahap Wawancara',
            'so' => 'SO-1',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/academic/achievements/job', [
            'student_id' => $student->id,
            'status' => 'Lolos Job',
            'nama_perusahaan' => 'PT Contoh',
        ])->assertRedirect();

        $this->assertDatabaseCount('job_achievements', 1);
        $this->assertDatabaseHas('job_achievements', [
            'student_id' => $student->id,
            'status' => 'Lolos Job',
            'nama_perusahaan' => 'PT Contoh',
        ]);

        $this->actingAs($admin)->post('/academic/achievements/job', [
            'student_id' => $student->id,
            'status' => 'Status Tidak Ada',
        ])->assertSessionHasErrors('status');
    }
}
