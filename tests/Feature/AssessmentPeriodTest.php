<?php

namespace Tests\Feature;

use App\Models\ArchivedChapterScore;
use App\Models\ArchivedExamScore;
use App\Models\AssessmentPeriod;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentPeriodTest extends TestCase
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

    public function test_period_archive_page_lists_read_only_periods_with_counts(): void
    {
        $period = AssessmentPeriod::factory()->create(['label' => 'Semester 1 2026']);
        $student = Student::factory()->create();

        ArchivedExamScore::create([
            'student_id' => $student->id,
            'period_id' => $period->id,
            'period_label' => $period->label,
            'kategori' => 'shiken',
            'kode_ujian' => 'shiken_1',
            'percobaan' => 0,
            'nilai' => 80,
        ]);
        ArchivedChapterScore::create([
            'student_id' => $student->id,
            'period_id' => $period->id,
            'period_label' => $period->label,
            'kategori' => 'kanji',
            'bab' => 1,
            'nilai' => 90,
        ]);

        $this->actingAs($this->admin())
            ->get('/academic/periods')
            ->assertOk()
            ->assertSee('Semester 1 2026')
            ->assertSee('Arsip')
            ->assertDontSee('Tambah Periode');
    }

    public function test_period_mutations_are_frozen_for_admin(): void
    {
        $admin = $this->admin();
        $period = AssessmentPeriod::factory()->create(['label' => 'Periode Lama']);

        $this->actingAs($admin)
            ->from('/academic/periods')
            ->post('/academic/periods', ['label' => 'Periode Baru', 'urutan' => 1])
            ->assertRedirect('/academic/periods')
            ->assertSessionHasErrors('period');
        $this->assertDatabaseMissing('assessment_periods', ['label' => 'Periode Baru']);

        $this->actingAs($admin)
            ->from('/academic/periods')
            ->put('/academic/periods/'.$period->id, ['label' => 'Diubah'])
            ->assertSessionHasErrors('period');
        $this->assertDatabaseHas('assessment_periods', ['id' => $period->id, 'label' => 'Periode Lama']);

        $this->actingAs($admin)
            ->from('/academic/periods')
            ->post('/academic/periods/'.$period->id.'/lock')
            ->assertSessionHasErrors('period');
        $this->actingAs($admin)
            ->from('/academic/periods')
            ->post('/academic/periods/'.$period->id.'/unlock')
            ->assertSessionHasErrors('period');
        $this->assertDatabaseHas('assessment_periods', [
            'id' => $period->id,
            'status' => 'berjalan',
        ]);

        $this->actingAs($admin)
            ->from('/academic/periods')
            ->delete('/academic/periods/'.$period->id)
            ->assertSessionHasErrors('period');
        $this->assertDatabaseHas('assessment_periods', ['id' => $period->id]);
    }

    public function test_sensei_can_view_archive_but_cannot_mutate_periods(): void
    {
        $sensei = $this->sensei();
        $period = AssessmentPeriod::factory()->create();

        $this->actingAs($sensei)
            ->get('/academic/periods')
            ->assertOk();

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

    public function test_new_scores_do_not_reference_assessment_periods(): void
    {
        $class = SchoolClass::factory()->create();

        $this->assertDatabaseCount('exam_types', 2);
        $this->assertDatabaseHas('exam_types', [
            'kelas_id' => $class->id,
            'kategori' => 'ujikom',
            'slot' => 1,
        ]);
        $this->assertDatabaseMissing('exam_types', ['kelas_id' => null]);
    }
}
