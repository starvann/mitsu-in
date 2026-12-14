<?php

namespace Tests\Feature;

use App\Models\AssessmentPeriod;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\GradeChangeLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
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

    /**
     * @return array<string, mixed>
     */
    private function payload(Student $student, ExamType $type, AssessmentPeriod $period, int $attempt, int|float|string|null $nilai): array
    {
        return [
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'period_id' => $period->id,
            'percobaan' => $attempt,
            'nilai' => $nilai,
        ];
    }

    public function test_assessment_page_filters_students_by_name_or_nis(): void
    {
        $admin = $this->admin();
        AssessmentPeriod::factory()->create();
        ExamType::factory()->create(['kategori' => 'ujikom', 'aktif' => true]);
        Student::factory()->create(['nama' => 'Cari Satu', 'nis' => 'AAA-0001']);
        Student::factory()->create(['nama' => 'Cari Dua', 'nis' => 'BBB-0002']);

        $this->actingAs($admin)
            ->get('/academic/assessments?q=Cari+Satu')
            ->assertOk()
            ->assertSee('Cari Satu')
            ->assertDontSee('Cari Dua');

        $this->actingAs($admin)
            ->get('/academic/assessments?q=BBB-0002')
            ->assertOk()
            ->assertSee('Cari Dua')
            ->assertDontSee('Cari Satu');
    }

    public function test_admin_can_upsert_ujikom_and_receive_recomputed_average(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();
        $type = ExamType::factory()->create(['max_remedial' => 2]);
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 0, 80))
            ->assertOk()
            ->assertJsonPath('average', 80)
            ->assertJsonPath('letter', 'B');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 1, 100))
            ->assertOk()
            ->assertJsonPath('average', 90)
            ->assertJsonPath('letter', 'A')
            ->assertJsonPath('badge', 'Kompeten');

        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'period_id' => $period->id,
            'percobaan' => 1,
            'nilai' => 100,
        ]);
    }

    public function test_score_must_be_between_zero_and_one_hundred(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();
        $type = ExamType::factory()->create();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 0, 101))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nilai');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 0, '80.555'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nilai');
    }

    public function test_ujikom_attempt_cannot_exceed_remedial_limit(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();
        $type = ExamType::factory()->create(['max_remedial' => 1]);
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 2, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('percobaan');
    }

    public function test_shiken_only_accepts_attempt_zero(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id]);
        $type = ExamType::factory()->shiken($class)->create();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 1, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('percobaan');
    }

    public function test_shiken_rejects_student_from_another_class(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $otherClass = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $otherClass->id]);
        $type = ExamType::factory()->shiken($class)->create();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 0, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_id');
    }

    public function test_shiken_score_uses_attempt_zero(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id]);
        $type = ExamType::factory()->shiken($class)->create();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 0, 76))
            ->assertOk()
            ->assertJsonPath('average', 76)
            ->assertJsonPath('badge', 'Lolos');
    }

    public function test_sensei_can_edit_scores_while_period_is_running(): void
    {
        $sensei = $this->sensei();
        $student = Student::factory()->create();
        $type = ExamType::factory()->create();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($sensei)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 0, 70))
            ->assertOk();

        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'nilai' => 70,
            'diinput_oleh' => $sensei->id,
        ]);
    }

    public function test_sensei_cannot_edit_scores_when_period_is_locked(): void
    {
        $sensei = $this->sensei();
        $student = Student::factory()->create();
        $type = ExamType::factory()->create();
        $period = AssessmentPeriod::factory()->locked()->create();

        $this->actingAs($sensei)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 0, 70))
            ->assertForbidden();
    }

    public function test_admin_can_edit_locked_period_and_change_is_logged(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();
        $type = ExamType::factory()->create();
        $period = AssessmentPeriod::factory()->locked()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 0, 85))
            ->assertOk();

        $log = GradeChangeLog::first();

        $this->assertNotNull($log);
        $this->assertSame('exam_scores', $log->tabel);
        $this->assertSame($student->id, $log->student_id);
        $this->assertSame($admin->id, $log->changed_by);
        $this->assertNull($log->before);
        $this->assertEquals(85, $log->after['nilai']);
    }

    public function test_sensei_can_only_clear_scores_they_entered(): void
    {
        $sensei = $this->sensei();
        $admin = $this->admin();
        $student = Student::factory()->create();
        $type = ExamType::factory()->create();
        $period = AssessmentPeriod::factory()->create();

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'period_id' => $period->id,
            'percobaan' => 0,
            'nilai' => 80,
            'diinput_oleh' => $admin->id,
        ]);

        $this->actingAs($sensei)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 0, null))
            ->assertForbidden();

        ExamScore::where('student_id', $student->id)->update(['diinput_oleh' => $sensei->id]);

        $this->actingAs($sensei)
            ->postJson('/academic/assessments/exam-score', $this->payload($student, $type, $period, 0, null))
            ->assertOk();

        $this->assertDatabaseMissing('exam_scores', [
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'period_id' => $period->id,
            'percobaan' => 0,
        ]);
    }
}
