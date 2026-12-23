<?php

namespace Tests\Feature;

use App\Models\JftAchievement;
use App\Models\JobAchievement;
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
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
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

    public function test_dashboard_builds_registration_and_lolos_job_charts(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);

        Student::factory()->create([
            'tanggal_masuk' => '2026-01-15',
            'jenis_kelamin' => 'Laki-laki',
        ]);

        $lolosJob = Student::factory()->lolosJob()->create([
            'tanggal_masuk' => '2025-03-10',
            'jenis_kelamin' => 'Perempuan',
        ]);

        JobAchievement::factory()->create([
            'student_id' => $lolosJob->id,
            'status' => 'Lolos Job',
            'jenis_pekerjaan' => 'Kaigo',
            'so' => 'SO Sakura',
        ]);

        $this->actingAs($admin)
            ->get('/academic?bulan=2026-01')
            ->assertOk()
            ->assertViewHas('registrationTrend', function (array $trend) {
                return $trend['year'] === 2026
                    && $trend['months'][0]['value'] === 1
                    && $trend['years'][2026] === 1
                    && $trend['years'][2025] === 1
                    && $trend['total'] === 1;
            })
            ->assertViewHas('lolosJobBreakdown', function (array $breakdown) {
                return $breakdown['total'] === 1
                    && $breakdown['pekerjaan']['Kaigo'] === 1
                    && $breakdown['kelamin']['Perempuan'] === 1
                    && $breakdown['so']['SO Sakura'] === 1;
            });
    }
}
