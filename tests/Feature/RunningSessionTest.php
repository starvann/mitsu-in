<?php

namespace Tests\Feature;

use App\Models\RunningSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RunningSessionTest extends TestCase
{
    use RefreshDatabase;

    private function sensei(): User
    {
        return User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
    }

    public function test_running_page_renders_and_shows_speed_badge(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id, 'nama' => 'Pelari Cepat']);

        RunningSession::factory()->create([
            'student_id' => $student->id,
            'tanggal' => now()->startOfMonth()->toDateString(),
            'jarak_km' => 10,
            'waktu_menit' => 30,
        ]);

        $this->actingAs($admin)
            ->get('/academic/running?kelas_id='.$class->id)
            ->assertOk()
            ->assertSee('Pelari Cepat')
            ->assertSee('20,00 km/jam');
    }

    public function test_teacher_can_save_four_weekly_sessions_at_once(): void
    {
        $sensei = $this->sensei();
        $student = Student::factory()->create();

        $weeks = [];

        for ($week = 1; $week <= 4; $week++) {
            $weeks[$week] = [
                'tanggal' => sprintf('2026-12-%02d', $week),
                'jarak_km' => 5 + $week,
                'waktu_menit' => 30,
            ];
        }

        $this->actingAs($sensei)->post('/academic/running/weeks', [
            'student_id' => $student->id,
            'bulan' => '2026-12',
            'weeks' => $weeks,
        ])->assertRedirect();

        $this->assertDatabaseCount('running_sessions', 4);

        $this->assertDatabaseHas('running_sessions', [
            'student_id' => $student->id,
            'minggu' => 4,
            'bulan' => '2026-12-01',
        ]);
    }

    public function test_clearing_a_week_row_removes_that_session_only(): void
    {
        $sensei = $this->sensei();
        $student = Student::factory()->create();

        RunningSession::factory()->create([
            'student_id' => $student->id,
            'minggu' => 1,
            'tanggal' => '2026-12-01',
        ]);
        RunningSession::factory()->create([
            'student_id' => $student->id,
            'minggu' => 2,
            'tanggal' => '2026-12-08',
        ]);

        $this->actingAs($sensei)->post('/academic/running/weeks', [
            'student_id' => $student->id,
            'bulan' => '2026-12',
            'weeks' => [
                1 => ['tanggal' => '2026-12-01'],
                2 => ['tanggal' => '2026-12-08', 'jarak_km' => 7, 'waktu_menit' => 35],
            ],
        ])->assertRedirect();

        $this->assertDatabaseCount('running_sessions', 1);
        $this->assertDatabaseHas('running_sessions', ['student_id' => $student->id, 'minggu' => 2]);
    }

    public function test_speed_is_computed_by_the_database(): void
    {
        $session = RunningSession::factory()->create([
            'jarak_km' => 5,
            'waktu_menit' => 30,
            'tanggal' => '2026-12-01',
        ]);

        $this->assertSame('10.00', $session->fresh()->kecepatan_kmh);

        $session->update(['jarak_km' => 10, 'waktu_menit' => 30]);

        $this->assertSame('20.00', $session->fresh()->kecepatan_kmh);
    }

    public function test_one_session_per_student_month_and_week(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($this->sensei())->post('/academic/running', [
            'student_id' => $student->id,
            'minggu' => 1,
            'tanggal' => '2026-12-01',
            'jarak_km' => 5,
            'waktu_menit' => 30,
        ])->assertRedirect();

        $this->actingAs($this->sensei())->post('/academic/running', [
            'student_id' => $student->id,
            'minggu' => 1,
            'tanggal' => '2026-12-08',
            'jarak_km' => 6,
            'waktu_menit' => 30,
        ])->assertSessionHasErrors('minggu');

        $this->assertDatabaseCount('running_sessions', 1);
    }

    public function test_different_week_and_month_are_allowed_and_update_does_not_conflict_with_itself(): void
    {
        $sensei = $this->sensei();
        $student = Student::factory()->create();

        $first = RunningSession::factory()->create([
            'student_id' => $student->id,
            'minggu' => 1,
            'tanggal' => '2026-12-01',
        ]);

        $this->actingAs($sensei)->put('/academic/running/'.$first->id, [
            'student_id' => $student->id,
            'minggu' => 1,
            'tanggal' => '2026-12-02',
            'jarak_km' => 8,
            'waktu_menit' => 40,
        ])->assertRedirect();

        $this->assertSame('12.00', $first->fresh()->kecepatan_kmh);

        $this->actingAs($sensei)->post('/academic/running', [
            'student_id' => $student->id,
            'minggu' => 1,
            'tanggal' => '2027-01-05',
            'jarak_km' => 6,
            'waktu_menit' => 30,
        ])->assertRedirect();

        $this->assertDatabaseCount('running_sessions', 2);
    }

    public function test_below_target_speed_is_still_saved(): void
    {
        $sensei = $this->sensei();
        $student = Student::factory()->create();
        $class = SchoolClass::factory()->create();
        $student->update(['kelas_id' => $class->id]);

        $this->actingAs($sensei)->post('/academic/running', [
            'student_id' => $student->id,
            'minggu' => 2,
            'tanggal' => '2026-12-08',
            'jarak_km' => 2,
            'waktu_menit' => 30,
        ])->assertRedirect();

        $this->assertDatabaseHas('running_sessions', [
            'student_id' => $student->id,
            'minggu' => 2,
        ]);
    }
}
