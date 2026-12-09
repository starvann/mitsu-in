<?php

namespace Tests\Feature;

use App\Models\JftAchievement;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_open_dashboard_with_filtered_kpis(): void
    {
        $admin = User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
        $classA = SchoolClass::factory()->create(['nama' => 'Kelas A']);
        $classB = SchoolClass::factory()->create(['nama' => 'Kelas B']);
        $studentA = Student::factory()->create(['kelas_id' => $classA->id]);
        Student::factory()->create(['kelas_id' => $classB->id]);
        Student::factory()->create(['kelas_id' => null]);

        StudentAttendance::factory()->create([
            'student_id' => $studentA->id,
            'tanggal' => now()->startOfMonth()->toDateString(),
            'status' => 'hadir',
        ]);
        Violation::factory()->create([
            'student_id' => $studentA->id,
            'poin' => 15,
        ]);
        JftAchievement::factory()->create([
            'student_id' => $studentA->id,
            'poin' => 200,
        ]);

        $this->actingAs($admin)
            ->get('/academic?kelas_id='.$classA->id)
            ->assertOk()
            ->assertViewHas('totalStudents', 1)
            ->assertViewHas('totalPoints', 15)
            ->assertViewHas('jftPercent', 100)
            ->assertViewHas('classDistribution', fn ($distribution) => $distribution['Kelas A'] === 1);
    }

    public function test_sensei_can_open_dashboard_but_student_cannot(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $student = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);

        $this->actingAs($sensei)->get('/academic')->assertOk();
        $this->actingAs($student)->get('/academic')->assertForbidden();
    }
}
