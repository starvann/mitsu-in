<?php

namespace Tests\Feature;

use App\Models\AssessmentPeriod;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamTypeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
    }

    public function test_admin_can_create_global_ujikom(): void
    {
        $this->actingAs($this->admin())
            ->post('/academic/exam-types', [
                'kategori' => 'ujikom',
                'kelas_id' => SchoolClass::factory()->create()->id,
                'kode' => 'ujikom_3',
                'label' => 'Ujikom 3',
                'bab_awal' => 1,
                'bab_akhir' => 25,
                'max_remedial' => 2,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_types', [
            'kategori' => 'ujikom',
            'kode' => 'ujikom_3',
            'kelas_id' => null,
            'max_remedial' => 2,
            'aktif' => true,
        ]);
    }

    public function test_shiken_requires_a_class(): void
    {
        $this->actingAs($this->admin())
            ->post('/academic/exam-types', [
                'kategori' => 'shiken',
                'kode' => 'shiken_1',
                'label' => 'Shiken 1',
                'bab_awal' => 1,
                'bab_akhir' => 10,
            ])
            ->assertSessionHasErrors('kelas_id');
    }

    public function test_shiken_chapter_range_must_be_valid(): void
    {
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())
            ->post('/academic/exam-types', [
                'kategori' => 'shiken',
                'kelas_id' => $class->id,
                'kode' => 'shiken_1',
                'label' => 'Shiken 1',
                'bab_awal' => 20,
                'bab_akhir' => 10,
            ])
            ->assertSessionHasErrors('bab_akhir');
    }

    public function test_shiken_always_has_no_remedial(): void
    {
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())
            ->post('/academic/exam-types', [
                'kategori' => 'shiken',
                'kelas_id' => $class->id,
                'kode' => 'shiken_1',
                'label' => 'Shiken 1',
                'bab_awal' => 1,
                'bab_akhir' => 10,
                'max_remedial' => 2,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_types', [
            'kode' => 'shiken_1',
            'kelas_id' => $class->id,
            'max_remedial' => 0,
        ]);
    }

    public function test_sensei_cannot_manage_exam_types(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $examType = ExamType::factory()->create();

        $this->actingAs($sensei)
            ->post('/academic/exam-types', [
                'kategori' => 'ujikom',
                'kode' => 'baru',
                'label' => 'Baru',
            ])
            ->assertForbidden();

        $this->actingAs($sensei)
            ->delete('/academic/exam-types/'.$examType->id)
            ->assertForbidden();
    }

    public function test_exam_type_with_scores_cannot_be_deleted_but_can_be_toggled(): void
    {
        $admin = $this->admin();
        $examType = ExamType::factory()->create();
        $student = Student::factory()->create();

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $examType->id,
            'period_id' => AssessmentPeriod::factory()->create()->id,
            'percobaan' => 0,
            'nilai' => 80,
        ]);

        $this->actingAs($admin)
            ->delete('/academic/exam-types/'.$examType->id)
            ->assertSessionHasErrors('exam_type');

        $this->actingAs($admin)
            ->post('/academic/exam-types/'.$examType->id.'/toggle', ['aktif' => 0])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_types', ['id' => $examType->id, 'aktif' => false]);
    }

    public function test_exam_type_with_scores_only_allows_active_status_change(): void
    {
        $admin = $this->admin();
        $examType = ExamType::factory()->create(['label' => 'Ujikom Lama']);
        $student = Student::factory()->create();

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $examType->id,
            'period_id' => AssessmentPeriod::factory()->create()->id,
            'percobaan' => 0,
            'nilai' => 80,
        ]);

        $this->actingAs($admin)
            ->put('/academic/exam-types/'.$examType->id, [
                'kategori' => 'ujikom',
                'kode' => $examType->kode,
                'label' => 'Label Baru',
                'bab_awal' => 1,
                'bab_akhir' => 25,
                'max_remedial' => 2,
                'aktif' => 1,
            ])
            ->assertSessionHasErrors('exam_type');
    }
}
