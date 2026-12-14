<?php

namespace Tests\Feature;

use App\Models\AssessmentPeriod;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentPeriodTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
    }

    public function test_admin_can_create_period_and_it_defaults_to_running(): void
    {
        $this->actingAs($this->admin())
            ->post('/academic/periods', [
                'label' => 'Semester 1 2026',
                'urutan' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assessment_periods', [
            'label' => 'Semester 1 2026',
            'urutan' => 1,
            'status' => 'berjalan',
        ]);
    }

    public function test_period_label_must_be_unique(): void
    {
        AssessmentPeriod::factory()->create(['label' => 'Semester 1 2026']);

        $this->actingAs($this->admin())
            ->post('/academic/periods', ['label' => 'Semester 1 2026'])
            ->assertSessionHasErrors('label');
    }

    public function test_admin_can_lock_and_unlock_period(): void
    {
        $admin = $this->admin();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->post('/academic/periods/'.$period->id.'/lock')
            ->assertRedirect();

        $this->assertDatabaseHas('assessment_periods', [
            'id' => $period->id,
            'status' => 'selesai',
            'locked_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post('/academic/periods/'.$period->id.'/unlock')
            ->assertRedirect();

        $this->assertDatabaseHas('assessment_periods', [
            'id' => $period->id,
            'status' => 'berjalan',
            'locked_by' => null,
            'locked_at' => null,
        ]);
    }

    public function test_sensei_cannot_manage_periods(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($sensei)
            ->post('/academic/periods', ['label' => 'Periode Sensei'])
            ->assertForbidden();

        $this->actingAs($sensei)
            ->post('/academic/periods/'.$period->id.'/lock')
            ->assertForbidden();

        $this->actingAs($sensei)
            ->delete('/academic/periods/'.$period->id)
            ->assertForbidden();
    }

    public function test_period_with_scores_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $period = AssessmentPeriod::factory()->create();
        $student = Student::factory()->create();
        $examType = ExamType::factory()->create();

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $examType->id,
            'period_id' => $period->id,
            'percobaan' => 0,
            'nilai' => 80,
        ]);

        $this->actingAs($admin)
            ->delete('/academic/periods/'.$period->id)
            ->assertSessionHasErrors('period');

        $this->assertDatabaseHas('assessment_periods', ['id' => $period->id]);
    }

    public function test_empty_period_can_be_deleted(): void
    {
        $admin = $this->admin();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->delete('/academic/periods/'.$period->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('assessment_periods', ['id' => $period->id]);
    }
}
