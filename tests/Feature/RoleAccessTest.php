<?php

namespace Tests\Feature;

use App\Models\AssessmentPeriod;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/academic')->assertRedirect('/login');
    }

    public function test_student_cannot_open_academic_area(): void
    {
        $student = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);

        $this->actingAs($student)->get('/academic')->assertForbidden();
    }

    public function test_pending_sensei_is_redirected_to_pending_page(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'pending']);

        $this->actingAs($sensei)->get('/academic')->assertRedirect('pending');
    }

    public function test_admin_can_open_academic_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);

        $this->actingAs($admin)->get('/academic')->assertOk();
    }

    public function test_sensei_can_open_academic_dashboard(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);

        $this->actingAs($sensei)->get('/academic')->assertOk();
    }

    public function test_sensei_cannot_manage_classes(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);

        $this->actingAs($sensei)
            ->post('/academic/classes', ['nama' => 'Kelas Sensei'])
            ->assertForbidden();
    }

    public function test_admin_can_open_academic_pages(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id]);

        $this->actingAs($admin)->get('/academic/classes')->assertOk();
        $this->actingAs($admin)->get('/academic/students')->assertOk();
        $this->actingAs($admin)->get('/academic/students/create')->assertOk();
        $this->actingAs($admin)->get('/academic/students/'.$student->id)->assertOk();
        $this->actingAs($admin)->get('/academic/students/'.$student->id.'/edit')->assertOk();
        $this->actingAs($admin)->get('/academic/students/import')->assertOk();
    }

    public function test_sensei_can_read_students_but_cannot_edit(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $student = Student::factory()->create();

        $this->actingAs($sensei)->get('/academic/students')->assertOk();
        $this->actingAs($sensei)->get('/academic/students/'.$student->id)->assertOk();
        $this->actingAs($sensei)->get('/academic/students/'.$student->id.'/edit')->assertForbidden();
    }

    public function test_admin_and_sensei_can_open_assessment_pages(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $class = SchoolClass::factory()->create(['nama' => 'Agustus 2026']);
        Student::factory()->create(['kelas_id' => $class->id]);
        $period = AssessmentPeriod::factory()->create();
        ExamType::factory()->create();
        ExamType::factory()->shiken($class)->create();

        foreach ([$admin, $sensei] as $user) {
            $this->actingAs($user)->get('/academic/periods')->assertOk();
            $this->actingAs($user)->get('/academic/exam-types')->assertOk();

            foreach (['ujikom', 'shiken', 'kanji', 'kotoba'] as $kategori) {
                $this->actingAs($user)->get('/academic/assessments?period_id='.$period->id.'&kelas_id='.$class->id.'&kategori='.$kategori)
                    ->assertOk();
            }
        }
    }

    public function test_student_cannot_open_assessment_pages(): void
    {
        $student = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);

        $this->actingAs($student)->get('/academic/assessments')->assertForbidden();
        $this->actingAs($student)->get('/academic/periods')->assertForbidden();
    }
}
