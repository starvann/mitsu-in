<?php

namespace Tests\Feature;

use App\Models\AssessmentPeriod;
use App\Models\ChapterScore;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChapterScoreTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Student $student, AssessmentPeriod $period, int $bab, int|float|string|null $nilai, string $kategori = 'kanji'): array
    {
        return [
            'student_id' => $student->id,
            'period_id' => $period->id,
            'kategori' => $kategori,
            'bab' => $bab,
            'nilai' => $nilai,
        ];
    }

    public function test_admin_can_upsert_chapter_score_and_average_is_recomputed(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, $period, 1, 80))
            ->assertOk()
            ->assertJsonPath('average', 80);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, $period, 2, 100))
            ->assertOk()
            ->assertJsonPath('average', 90)
            ->assertJsonPath('letter', 'A');

        $this->assertDatabaseCount('chapter_scores', 2);
    }

    public function test_same_chapter_is_updated_not_duplicated(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, $period, 1, 60))
            ->assertOk();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, $period, 1, 90))
            ->assertOk();

        $this->assertDatabaseCount('chapter_scores', 1);
        $this->assertDatabaseHas('chapter_scores', [
            'student_id' => $student->id,
            'bab' => 1,
            'nilai' => 90,
        ]);
    }

    public function test_chapter_must_be_between_one_and_fifty(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, $period, 0, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('bab');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, $period, 51, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('bab');
    }

    public function test_category_must_be_kanji_or_kotoba(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, $period, 1, 80, 'ujikom'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('kategori');
    }

    public function test_sensei_cannot_write_when_period_is_locked(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $student = Student::factory()->create();
        $period = AssessmentPeriod::factory()->locked()->create();

        $this->actingAs($sensei)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, $period, 1, 80))
            ->assertForbidden();
    }

    public function test_sensei_cannot_clear_value_entered_by_admin(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $admin = $this->admin();
        $student = Student::factory()->create();
        $period = AssessmentPeriod::factory()->create();

        ChapterScore::create([
            'student_id' => $student->id,
            'kategori' => 'kanji',
            'period_id' => $period->id,
            'bab' => 1,
            'nilai' => 80,
            'diinput_oleh' => $admin->id,
        ]);

        $this->actingAs($sensei)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, $period, 1, null))
            ->assertForbidden();
    }
}
