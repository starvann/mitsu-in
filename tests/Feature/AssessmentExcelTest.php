<?php

namespace Tests\Feature;

use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\GradeChangeLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\AssessmentConfigService;
use App\Services\Academic\AssessmentExcelService;
use App\Services\Academic\XlsxReader;
use App\Services\Academic\XlsxWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AssessmentExcelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    private function sensei(): User
    {
        return User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
    }

    private function classWithShiken(): SchoolClass
    {
        $class = SchoolClass::factory()->create(['nama' => 'Kelas Excel']);
        app(AssessmentConfigService::class)->createShiken($class, 10, 1, 'Shiken 1');

        return $class->fresh();
    }

    private function csvFor(SchoolClass $class, string $tab, array $studentRows): string
    {
        $columns = app(AssessmentExcelService::class)->columns($class, $tab);
        $lines = [implode(',', array_merge(['NIS', 'Nama'], array_column($columns, 'label')))];

        foreach ($studentRows as $row) {
            $lines[] = implode(',', $row);
        }

        return implode("\n", $lines)."\n";
    }

    public function test_export_contains_headers_and_scores_readable_as_xlsx(): void
    {
        $admin = $this->admin();
        $class = $this->classWithShiken();
        $student = Student::factory()->create([
            'kelas_id' => $class->id,
            'nis' => 'XLS-001',
            'nama' => 'Siswa Excel',
        ]);
        $shiken = ExamType::query()->where('kelas_id', $class->id)->where('kategori', 'shiken')->firstOrFail();
        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 88.5,
        ]);

        $this->actingAs($admin)
            ->get('/academic/assessments/export?kelas_id='.$class->id.'&tab=shiken')
            ->assertOk()
            ->assertDownload();

        $this->actingAs($admin)
            ->get('/academic/assessments/import/template?kelas_id='.$class->id.'&tab=shiken')
            ->assertOk()
            ->assertDownload();

        $matrix = app(AssessmentExcelService::class)->matrix($class, 'shiken');
        $this->assertSame(['NIS', 'Nama', 'Shiken 1 (Bab 1–10)'], $matrix[0]);
        $this->assertSame(['XLS-001', 'Siswa Excel', '88.5'], $matrix[1]);

        $path = tempnam(sys_get_temp_dir(), 'nilai_').'.xlsx';
        $writer = app(XlsxWriter::class);
        file_put_contents($path, $writer->build($matrix, 'Shiken'));
        $rows = (new XlsxReader)->rows($path);
        $this->assertSame($matrix, $rows);
        @unlink($path);
    }

    public function test_ujikom_export_has_three_attempt_columns_per_slot(): void
    {
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id]);

        $columns = app(AssessmentExcelService::class)->columns($class, 'ujikom');
        $labels = array_column($columns, 'label');

        $this->assertCount(6, $columns);
        $this->assertSame('Ujikom 1 · Awal', $labels[0]);
        $this->assertSame('Ujikom 1 · Remedial 1', $labels[1]);
        $this->assertSame('Ujikom 1 · Remedial 2', $labels[2]);
        $this->assertSame('Ujikom 2 · Awal', $labels[3]);

        $matrix = app(AssessmentExcelService::class)->matrix($class, 'kotoba');
        $this->assertCount(52, $matrix[0]);
        $this->assertSame('Bab 1', $matrix[0][2]);
        $this->assertSame('Bab 50', $matrix[0][51]);
        $this->assertSame($student->nis, $matrix[1][0]);
    }

    public function test_preview_and_apply_new_values_and_ignore_inactive_or_unknown_students(): void
    {
        $admin = $this->admin();
        $class = $this->classWithShiken();
        $active = Student::factory()->create(['kelas_id' => $class->id, 'nis' => 'XLS-002', 'nama' => 'Aktif']);
        $inactive = Student::factory()->create(['kelas_id' => $class->id, 'nis' => 'XLS-003', 'nama' => 'Nonaktif', 'status' => 'Non Aktif']);
        $shiken = ExamType::query()->where('kelas_id', $class->id)->where('kategori', 'shiken')->firstOrFail();

        $csv = $this->csvFor($class, 'shiken', [
            ['XLS-002', 'Aktif', '85.5'],
            ['XLS-003', 'Nonaktif', '70'],
            ['XLS-999', 'Tidak Ada', '60'],
        ]);

        $preview = $this->actingAs($admin)
            ->post('/academic/assessments/import/preview', [
                'kelas_id' => $class->id,
                'tab' => 'shiken',
                'file' => UploadedFile::fake()->createWithContent('nilai.csv', $csv),
            ])
            ->assertOk()
            ->assertSee('XLS-002')
            ->assertSee('XLS-999')
            ->assertSee('NIS tidak dikenal pada kelas ini');

        $this->assertSame(1, $preview->viewData('preview')['counts']['baru']);
        $this->assertSame(2, $preview->viewData('preview')['counts']['tidak_dikenal']);

        $token = $preview->viewData('token');

        $this->actingAs($admin)
            ->post('/academic/assessments/import', ['token' => $token])
            ->assertRedirect('/academic/assessments?kelas_id='.$class->id.'&tab=shiken');

        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $active->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 85.5,
        ]);
        $this->assertDatabaseMissing('exam_scores', ['student_id' => $inactive->id]);
        $this->assertDatabaseHas('grade_change_logs', [
            'aksi' => 'isi',
            'student_id' => $active->id,
            'exam_type_id' => $shiken->id,
            'changed_by' => $admin->id,
        ]);
    }

    public function test_apply_skips_different_values_without_overwrite_and_applies_with_overwrite(): void
    {
        $admin = $this->admin();
        $class = $this->classWithShiken();
        $student = Student::factory()->create(['kelas_id' => $class->id, 'nis' => 'XLS-004', 'nama' => 'Siswa Ubah']);
        $shiken = ExamType::query()->where('kelas_id', $class->id)->where('kategori', 'shiken')->firstOrFail();

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 70,
        ]);

        $csv = $this->csvFor($class, 'shiken', [['XLS-004', 'Siswa Ubah', '90']]);

        $preview1 = $this->actingAs($admin)
            ->post('/academic/assessments/import/preview', [
                'kelas_id' => $class->id,
                'tab' => 'shiken',
                'file' => UploadedFile::fake()->createWithContent('nilai.csv', $csv),
            ])
            ->assertOk()
            ->assertSee('berbeda');

        $this->actingAs($admin)
            ->post('/academic/assessments/import', ['token' => $preview1->viewData('token')])
            ->assertRedirect();

        $this->assertEquals(70, ExamScore::where('student_id', $student->id)->value('nilai'));

        $preview2 = $this->actingAs($admin)
            ->post('/academic/assessments/import/preview', [
                'kelas_id' => $class->id,
                'tab' => 'shiken',
                'file' => UploadedFile::fake()->createWithContent('nilai.csv', $csv),
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->post('/academic/assessments/import', [
                'token' => $preview2->viewData('token'),
                'overwrite' => 1,
            ])
            ->assertRedirect();

        $this->assertEquals(90, ExamScore::where('student_id', $student->id)->value('nilai'));
        $this->assertSame(1, GradeChangeLog::where('aksi', 'ubah')->count());
    }

    public function test_sensei_cannot_apply_import_to_finished_class_and_admin_needs_confirmation(): void
    {
        $sensei = $this->sensei();
        $admin = $this->admin();
        $class = $this->classWithShiken();
        $student = Student::factory()->create(['kelas_id' => $class->id, 'nis' => 'XLS-005', 'nama' => 'Siswa Selesai']);
        $shiken = ExamType::query()->where('kelas_id', $class->id)->where('kategori', 'shiken')->firstOrFail();
        $class->update(['status' => 'selesai']);

        $csv = $this->csvFor($class, 'shiken', [['XLS-005', 'Siswa Selesai', '88']]);

        $previewSensei = $this->actingAs($sensei)
            ->post('/academic/assessments/import/preview', [
                'kelas_id' => $class->id,
                'tab' => 'shiken',
                'file' => UploadedFile::fake()->createWithContent('nilai.csv', $csv),
            ])
            ->assertOk();

        $this->actingAs($sensei)
            ->from('/academic/assessments/import/preview')
            ->post('/academic/assessments/import', ['token' => $previewSensei->viewData('token')])
            ->assertSessionHasErrors('confirm_selesai');

        $this->assertDatabaseCount('exam_scores', 0);

        $previewAdmin = $this->actingAs($admin)
            ->post('/academic/assessments/import/preview', [
                'kelas_id' => $class->id,
                'tab' => 'shiken',
                'file' => UploadedFile::fake()->createWithContent('nilai.csv', $csv),
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->post('/academic/assessments/import', ['token' => $previewAdmin->viewData('token')])
            ->assertRedirect();

        $this->assertDatabaseCount('exam_scores', 0);

        $previewAdmin2 = $this->actingAs($admin)
            ->post('/academic/assessments/import/preview', [
                'kelas_id' => $class->id,
                'tab' => 'shiken',
                'file' => UploadedFile::fake()->createWithContent('nilai.csv', $csv),
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->post('/academic/assessments/import', [
                'token' => $previewAdmin2->viewData('token'),
                'confirm_selesai' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'nilai' => 88,
        ]);
        $this->assertTrue((bool) GradeChangeLog::where('aksi', 'isi')->firstOrFail()->konteks['konfirmasi_kelas_selesai']);
    }

    public function test_expired_preview_token_is_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/academic/assessments/import', ['token' => 'tidak-ada'])
            ->assertRedirect('/academic/assessments')
            ->assertSessionHasErrors('file');
    }
}
