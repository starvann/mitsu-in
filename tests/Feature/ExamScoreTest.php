<?php

namespace Tests\Feature;

use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\GradeChangeLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\AssessmentConfigService;
use App\Services\Academic\AssessmentSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamScoreTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
    }

    private function sensei(): User
    {
        return User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
    }

    private function classWithStudent(array $studentAttributes = []): array
    {
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id] + $studentAttributes);

        return [$class, $student];
    }

    private function ujikomType(SchoolClass $class, int $slot = 1): ExamType
    {
        return ExamType::query()
            ->where('kelas_id', $class->id)
            ->where('kategori', 'ujikom')
            ->where('slot', $slot)
            ->firstOrFail();
    }

    private function shikenType(SchoolClass $class, int $babAkhir = 10, ?int $babAwal = 1, string $label = 'Shiken 1'): ExamType
    {
        return app(AssessmentConfigService::class)->createShiken($class, $babAkhir, $babAwal, $label);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Student $student, ExamType $type, int $attempt, int|float|string|null $nilai): array
    {
        return [
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'percobaan' => $attempt,
            'nilai' => $nilai,
        ];
    }

    public function test_assessment_page_filters_students_by_name_or_nis(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $this->shikenType($class);
        Student::factory()->create(['kelas_id' => $class->id, 'nama' => 'Cari Satu', 'nis' => 'AAA-0001']);
        Student::factory()->create(['kelas_id' => $class->id, 'nama' => 'Cari Dua', 'nis' => 'BBB-0002']);

        $this->actingAs($admin)
            ->get('/academic/assessments?kelas_id='.$class->id.'&tab=shiken&q=Cari+Satu')
            ->assertOk()
            ->assertSee('Cari Satu')
            ->assertDontSee('Cari Dua');

        $this->actingAs($admin)
            ->get('/academic/assessments?kelas_id='.$class->id.'&tab=shiken&q=BBB-0002')
            ->assertOk()
            ->assertSee('Cari Dua')
            ->assertDontSee('Cari Satu');
    }

    public function test_admin_can_upsert_ujikom_and_receive_recomputed_average_without_letter_or_badge(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent();
        $type = $this->ujikomType($class);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 80))
            ->assertOk()
            ->assertJsonPath('nilai', 80)
            ->assertJsonPath('average', 80)
            ->assertJsonMissingPath('letter')
            ->assertJsonMissingPath('badge');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 1, 100))
            ->assertOk()
            ->assertJsonPath('nilai', 100)
            ->assertJsonPath('average', 90);

        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'percobaan' => 1,
            'nilai' => 100,
        ]);
        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'percobaan' => 0,
            'nilai' => 80,
        ]);
    }

    public function test_score_validation_rejects_negative_and_more_than_two_decimals(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent();
        $type = $this->ujikomType($class);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, -5))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nilai');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, '80.555'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nilai');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 'abc'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nilai');
    }

    public function test_no_upper_limit_until_nilai_maks_is_set(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent();
        $type = $this->ujikomType($class);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 150))
            ->assertOk();

        app(AssessmentSettingService::class)->update(['ujikom' => 100], [], null);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 101))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nilai');
    }

    public function test_ujikom_attempt_cannot_exceed_two_remedials(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent();
        $type = $this->ujikomType($class);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 3, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('percobaan');
    }

    public function test_ujikom_remedials_must_be_sequential_and_do_not_overwrite_previous_attempts(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent();
        $type = $this->ujikomType($class);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 2, 70))
            ->assertStatus(422)
            ->assertJsonValidationErrors('percobaan');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 60))
            ->assertOk();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 2, 70))
            ->assertStatus(422)
            ->assertJsonValidationErrors('percobaan');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 1, 70))
            ->assertOk();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 2, 90))
            ->assertOk()
            ->assertJsonPath('average', 73.33);

        $this->assertDatabaseHas('exam_scores', ['percobaan' => 0, 'nilai' => 60]);
        $this->assertDatabaseHas('exam_scores', ['percobaan' => 1, 'nilai' => 70]);
        $this->assertDatabaseHas('exam_scores', ['percobaan' => 2, 'nilai' => 90]);
    }

    public function test_shiken_only_accepts_attempt_zero_and_rejects_student_from_another_class(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent();
        $type = $this->shikenType($class);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 1, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('percobaan');

        $otherClass = SchoolClass::factory()->create();
        $otherStudent = Student::factory()->create(['kelas_id' => $otherClass->id]);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($otherStudent, $type, 0, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_id');
    }

    public function test_shiken_average_uses_filled_scores_without_pass_fail_labels(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent();
        $first = $this->shikenType($class, 10, 1, 'Shiken 1');
        $second = $this->shikenType($class, 20, 11, 'Shiken 2');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $first, 0, 76))
            ->assertOk()
            ->assertJsonPath('average', 76)
            ->assertJsonMissingPath('badge');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $second, 0, 84))
            ->assertOk()
            ->assertJsonPath('average', 80);
    }

    public function test_inactive_exam_type_rejects_score(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent();
        $type = $this->shikenType($class);
        $type->update(['aktif' => false]);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('exam_type_id');
    }

    public function test_sensei_can_edit_scores_on_active_class_and_change_is_logged(): void
    {
        $sensei = $this->sensei();
        [$class, $student] = $this->classWithStudent();
        $type = $this->ujikomType($class);

        $this->actingAs($sensei)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 70))
            ->assertOk();

        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'nilai' => 70,
            'diinput_oleh' => $sensei->id,
        ]);

        $log = GradeChangeLog::first();
        $this->assertNotNull($log);
        $this->assertSame('isi', $log->aksi);
        $this->assertSame('exam_scores', $log->tabel);
        $this->assertSame($student->id, $log->student_id);
        $this->assertSame($type->id, $log->exam_type_id);
        $this->assertSame('ujikom', $log->kategori);
        $this->assertSame(0, $log->percobaan);
        $this->assertSame($sensei->id, $log->changed_by);
        $this->assertNull($log->before);
        $this->assertEquals(70, $log->after['nilai']);
    }

    public function test_sensei_cannot_edit_scores_on_finished_class(): void
    {
        $sensei = $this->sensei();
        [$class, $student] = $this->classWithStudent();
        $type = $this->ujikomType($class);
        $class->update(['status' => 'selesai']);

        $this->actingAs($sensei)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 70))
            ->assertForbidden();

        $this->assertDatabaseCount('exam_scores', 0);
    }

    public function test_admin_can_edit_finished_class_only_with_explicit_confirmation(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent();
        $type = $this->ujikomType($class);
        $class->update(['status' => 'selesai']);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 85))
            ->assertStatus(422)
            ->assertJsonValidationErrors('confirm');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 85) + ['konfirmasi' => true])
            ->assertOk();

        $log = GradeChangeLog::where('aksi', 'isi')->first();
        $this->assertNotNull($log);
        $this->assertTrue($log->konteks['konfirmasi_kelas_selesai'] ?? false);
        $this->assertSame($admin->id, $log->changed_by);
    }

    public function test_clearing_remedial_must_be_from_last_attempt_and_is_logged(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent();
        $type = $this->ujikomType($class);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 60))
            ->assertOk();
        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 1, 70))
            ->assertOk();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, null))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nilai');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 1, null))
            ->assertOk()
            ->assertJsonPath('nilai', null);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, null))
            ->assertOk()
            ->assertJsonPath('average', null);

        $this->assertDatabaseCount('exam_scores', 0);
        $this->assertSame(2, GradeChangeLog::where('aksi', 'kosongkan')->count());
    }

    public function test_inactive_student_cannot_receive_new_exam_score(): void
    {
        $admin = $this->admin();
        [$class, $student] = $this->classWithStudent(['status' => 'Lolos Job']);
        $type = $this->ujikomType($class);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_id');
    }

    public function test_cell_history_endpoint_returns_logs_for_admin_only(): void
    {
        $admin = $this->admin();
        $sensei = $this->sensei();
        [$class, $student] = $this->classWithStudent();
        $type = $this->ujikomType($class);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 70))
            ->assertOk();
        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, 85))
            ->assertOk();
        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, 0, null))
            ->assertOk();

        $this->actingAs($admin)
            ->getJson('/academic/assessments/history?'.http_build_query([
                'student_id' => $student->id,
                'jenis' => 'exam',
                'exam_type_id' => $type->id,
                'percobaan' => 0,
            ]))
            ->assertOk()
            ->assertJsonCount(3, 'logs')
            ->assertJsonPath('logs.0.aksi', 'kosongkan')
            ->assertJsonPath('logs.1.aksi', 'ubah')
            ->assertJsonPath('logs.2.aksi', 'isi')
            ->assertJsonPath('logs.0.pengguna', $admin->nama);

        $this->actingAs($sensei)
            ->getJson('/academic/assessments/history?student_id='.$student->id.'&jenis=exam&exam_type_id='.$type->id.'&percobaan=0')
            ->assertForbidden();
    }
}
