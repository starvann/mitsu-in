<?php

namespace Tests\Feature;

use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\JftAchievement;
use App\Models\JobAchievement;
use App\Models\MonthlyAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    private function sampleStudent(): Student
    {
        $class = SchoolClass::factory()->create(['nama' => 'Kelas Ringkas']);
        $student = Student::factory()->create([
            'nis' => 'RNG-2026-001',
            'nama' => 'Siswa Ringkas',
            'kelas_id' => $class->id,
            'ttl' => 'BATANG, 1 JANUARI 2005',
            'no_hp' => '081200000000',
            'alamat' => 'Jl. Ringkas',
            'dok_ktp' => 'https://example.org/ktp.pdf',
        ]);
        $ujikom = ExamType::query()
            ->where('kelas_id', $class->id)
            ->where('kategori', 'ujikom')
            ->where('slot', 1)
            ->firstOrFail();

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $ujikom->id,
            'percobaan' => 0,
            'nilai' => 85,
        ]);
        ChapterScore::create([
            'student_id' => $student->id,
            'kategori' => 'kanji',
            'bab' => 1,
            'nilai' => 80,
        ]);
        MonthlyAttendance::factory()->create([
            'student_id' => $student->id,
            'periode' => now()->startOfMonth()->toDateString(),
            'total_hari' => 22,
            'hadir' => 20,
            'sakit' => 1,
            'izin' => 1,
            'darurat' => 0,
            'alpha' => 0,
        ]);
        Violation::factory()->create([
            'student_id' => $student->id,
            'tanggal' => now()->startOfMonth()->toDateString(),
            'jenis_pelanggaran' => 'Terlambat',
            'poin' => 10,
        ]);
        JftAchievement::factory()->create(['student_id' => $student->id, 'poin' => 200]);
        JobAchievement::factory()->create([
            'student_id' => $student->id,
            'status' => 'Lolos Job',
            'jenis_pekerjaan' => 'Kaigo',
        ]);

        return $student;
    }

    public function test_staff_can_fetch_student_summary(): void
    {
        $student = $this->sampleStudent();

        $response = $this->actingAs($this->admin())
            ->getJson('/academic/students/'.$student->id.'/summary')
            ->assertOk()
            ->assertJsonPath('student.nis', 'RNG-2026-001')
            ->assertJsonPath('student.nama', 'Siswa Ringkas')
            ->assertJsonPath('student.kelas', 'Kelas Ringkas')
            ->assertJsonPath('attendance.persen', 91)
            ->assertJsonPath('discipline.points', 10)
            ->assertJsonPath('jft.poin', 200)
            ->assertJsonPath('job.status', 'Lolos Job')
            ->assertJsonPath('violations.0.jenis', 'Terlambat')
            ->assertJsonPath('can_edit', true);

        $this->assertSame('Ujikom 1', $response->json('scores.ujikom.0.label'));
        $this->assertEquals(85, $response->json('scores.ujikom.0.value'));
        $this->assertEquals(80, $response->json('scores.kanji.value'));
        $this->assertArrayNotHasKey('lolos', $response->json('scores.ujikom.0'));
        $this->assertArrayNotHasKey('letter', $response->json('scores.kanji'));
    }

    public function test_sensei_can_fetch_summary_but_cannot_edit(): void
    {
        $student = $this->sampleStudent();
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);

        $this->actingAs($sensei)
            ->getJson('/academic/students/'.$student->id.'/summary')
            ->assertOk()
            ->assertJsonPath('can_edit', false);
    }

    public function test_student_cannot_fetch_another_student_summary(): void
    {
        $student = $this->sampleStudent();
        $other = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);

        $this->actingAs($other)
            ->getJson('/academic/students/'.$student->id.'/summary')
            ->assertForbidden();
    }

    public function test_missing_student_returns_not_found(): void
    {
        $this->actingAs($this->admin())
            ->getJson('/academic/students/999999/summary')
            ->assertNotFound();
    }
}
