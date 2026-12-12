<?php

namespace Tests\Feature;

use App\Models\AssessmentPeriod;
use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\JftAchievement;
use App\Models\JobAchievement;
use App\Models\MonthlyAttendance;
use App\Models\RunningSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Services\Academic\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
    }

    /**
     * @return array{student: Student, class: SchoolClass, period: AssessmentPeriod, type: ExamType}
     */
    private function sampleStudent(): array
    {
        $class = SchoolClass::factory()->create(['nama' => 'Agustus 2026']);
        $student = Student::factory()->create([
            'nis' => 'BKP-2026-001',
            'nama' => 'Siswa Backup',
            'kelas_id' => $class->id,
            'ttl' => 'BATANG, 1 JANUARI 2005',
            'alamat' => 'Jl. Backup',
        ]);
        $period = AssessmentPeriod::factory()->create(['label' => 'Periode Backup']);
        $type = ExamType::factory()->create(['kode' => 'UJK-BKP', 'label' => 'Ujikom Backup']);

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'period_id' => $period->id,
            'percobaan' => 0,
            'nilai' => 88,
        ]);
        ChapterScore::create([
            'student_id' => $student->id,
            'period_id' => $period->id,
            'kategori' => 'kanji',
            'bab' => 1,
            'nilai' => 90,
        ]);
        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => '2026-12-01',
            'status' => 'hadir',
        ]);
        MonthlyAttendance::factory()->create([
            'student_id' => $student->id,
            'periode' => '2026-12-01',
            'total_hari' => 22,
            'hadir' => 20,
            'sakit' => 1,
            'izin' => 1,
            'darurat' => 0,
            'alpha' => 0,
        ]);
        ViolationType::factory()->create(['nama' => 'Terlambat', 'poin' => 5]);
        Violation::factory()->create([
            'student_id' => $student->id,
            'tanggal' => '2026-12-02',
            'jenis_pelanggaran' => 'Terlambat',
            'poin' => 5,
        ]);
        RunningSession::factory()->create([
            'student_id' => $student->id,
            'minggu' => 1,
            'tanggal' => '2026-12-03',
            'jarak_km' => 5,
            'waktu_menit' => 30,
        ]);
        JftAchievement::factory()->create([
            'student_id' => $student->id,
            'poin' => 200,
            'nomor_registrasi' => 'JFT-001',
        ]);
        JobAchievement::factory()->create([
            'student_id' => $student->id,
            'status' => 'Lolos Job',
            'so' => 'PT Backup',
            'jenis_pekerjaan' => 'Kaigo',
            'penempatan' => 'Tokyo',
        ]);

        return compact('student', 'class', 'period', 'type');
    }

    public function test_full_export_contains_academic_data(): void
    {
        $this->sampleStudent();

        $payload = app(BackupService::class)->export();

        $this->assertSame('mitsu-in-backup', $payload['format']);
        $this->assertSame(1, $payload['version']);
        $this->assertSame(1, $payload['counts']['students']);
        $this->assertSame(1, $payload['counts']['exam_scores']);
        $this->assertSame(1, $payload['counts']['chapter_scores']);
        $this->assertSame(1, $payload['counts']['violations']);
        $this->assertSame('BKP-2026-001', $payload['students'][0]['nis']);
        $this->assertSame('Agustus 2026', $payload['students'][0]['kelas']);
        $this->assertSame('Periode Backup', $payload['exam_scores'][0]['period_label']);
        $this->assertSame(200, $payload['jft_achievements'][0]['poin']);
    }

    public function test_full_backup_can_be_restored_after_data_is_removed(): void
    {
        $this->sampleStudent();
        $payload = app(BackupService::class)->export();

        Student::query()->forceDelete();
        SchoolClass::query()->delete();
        AssessmentPeriod::query()->delete();
        ExamType::query()->delete();
        MonthlyAttendance::query()->delete();
        ViolationType::query()->delete();

        $stats = app(BackupService::class)->import($payload);

        $this->assertGreaterThanOrEqual(1, $stats['dibuat']);
        $this->assertDatabaseHas('students', [
            'nis' => 'BKP-2026-001',
            'nama' => 'Siswa Backup',
            'kelas_id' => SchoolClass::where('nama', 'Agustus 2026')->value('id'),
        ]);
        $this->assertDatabaseHas('exam_scores', ['nilai' => 88]);
        $this->assertDatabaseHas('chapter_scores', ['kategori' => 'kanji', 'nilai' => 90]);
        $this->assertDatabaseHas('student_attendances', ['tanggal' => '2026-12-01', 'status' => 'hadir']);
        $this->assertDatabaseHas('monthly_attendances', ['hadir' => 20]);
        $this->assertDatabaseHas('violations', ['jenis_pelanggaran' => 'Terlambat']);
        $this->assertDatabaseHas('running_sessions', ['minggu' => 1]);
        $this->assertDatabaseHas('jft_achievements', ['poin' => 200]);
        $this->assertDatabaseHas('job_achievements', ['jenis_pekerjaan' => 'Kaigo']);
    }

    public function test_sispensi_compatible_export_maps_student_shape(): void
    {
        $this->sampleStudent();

        $payload = app(BackupService::class)->exportSispensi();

        $this->assertSame('sispensi-local-backup', $payload['format']);
        $this->assertSame(1, $payload['studentCount']);
        $this->assertArrayHasKey('lpk_penilaian_siswa_data_v3', $payload['localStorage']);

        $student = $payload['activeStudents'][0];

        $this->assertSame('BKP-2026-001', $student['nim']);
        $this->assertSame('Siswa Backup', $student['nama']);
        $this->assertSame('Agustus 2026', $student['kelas']);
        $this->assertSame('Terlambat', $student['pelanggaran'][0]['jenisPelanggaran']);
        $this->assertSame(20, $student['presensi']['hadir']);
        $this->assertEquals(88, $student['ujianKompetensi']['nilai']);
        $this->assertSame('Periode Backup', $student['ujianKompetensi']['periode']);
        $this->assertSame('Lolos Job', $student['job']['status']);
        $this->assertSame(200, $student['jft']['poin']);
        $this->assertEquals(5, $student['fisikLari'][0]['jarakKm']);
        $this->assertNull($student['ujianMingguan']['minggu1']);
    }

    public function test_import_rejects_unknown_format(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'backup_').'.json';
        file_put_contents($path, json_encode(['format' => 'unknown', 'version' => 1]));

        $this->expectException(RuntimeException::class);

        try {
            app(BackupService::class)->readFile($path);
        } finally {
            @unlink($path);
        }
    }

    public function test_admin_can_export_and_import_through_http(): void
    {
        $admin = $this->admin();
        $this->sampleStudent();
        $payload = app(BackupService::class)->export();

        $this->actingAs($admin)
            ->get('/academic/settings/backup/export')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/academic/settings/backup/export-sispensi')
            ->assertOk();

        $this->actingAs($admin)
            ->post('/academic/settings/backup/import', [
                'file' => UploadedFile::fake()->createWithContent('backup.json', json_encode($payload)),
            ])
            ->assertRedirect('/academic/settings/backup');

        $this->assertDatabaseHas('students', ['nis' => 'BKP-2026-001']);
    }

    public function test_sensei_cannot_access_backup_endpoints(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);

        $this->actingAs($sensei)->get('/academic/settings/backup')->assertForbidden();
        $this->actingAs($sensei)->get('/academic/settings/backup/export')->assertForbidden();
        $this->actingAs($sensei)->get('/academic/settings/backup/export-sispensi')->assertForbidden();
        $this->actingAs($sensei)
            ->post('/academic/settings/backup/import', [
                'file' => UploadedFile::fake()->createWithContent('backup.json', json_encode(['format' => 'mitsu-in-backup', 'version' => 1, 'students' => []])),
            ])
            ->assertForbidden();
    }
}
