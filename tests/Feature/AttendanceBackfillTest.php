<?php

namespace Tests\Feature;

use App\Models\Presence;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceBackfillTest extends TestCase
{
    use RefreshDatabase;

    private function linkedStudent(): Student
    {
        $user = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);

        return Student::factory()->create(['user_id' => $user->id]);
    }

    public function test_backfill_copies_legacy_presence_once(): void
    {
        $student = $this->linkedStudent();

        Presence::create([
            'user_id' => $student->user_id,
            'status' => 'hadir',
            'created_at' => '2026-12-09 08:00:00',
            'updated_at' => '2026-12-09 08:00:00',
        ]);

        $this->artisan('app:backfill-attendances')->assertSuccessful();

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'tanggal' => '2026-12-09',
            'status' => 'hadir',
            'sumber' => 'legacy',
        ]);

        $this->artisan('app:backfill-attendances')->assertSuccessful();
        $this->assertDatabaseCount('student_attendances', 1);
    }

    public function test_backfill_keeps_latest_presence_per_day_and_skips_existing_rows(): void
    {
        $student = $this->linkedStudent();

        Presence::create([
            'user_id' => $student->user_id,
            'status' => 'izin',
            'created_at' => '2026-12-09 07:00:00',
            'updated_at' => '2026-12-09 07:00:00',
        ]);
        Presence::create([
            'user_id' => $student->user_id,
            'status' => 'hadir',
            'created_at' => '2026-12-09 09:00:00',
            'updated_at' => '2026-12-09 09:00:00',
        ]);

        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => '2026-12-08',
            'status' => 'hadir',
            'sumber' => 'manual',
        ]);

        $this->artisan('app:backfill-attendances')->assertSuccessful();

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'tanggal' => '2026-12-09',
            'status' => 'hadir',
            'sumber' => 'legacy',
        ]);
        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'tanggal' => '2026-12-08',
            'sumber' => 'manual',
        ]);
    }

    public function test_dry_run_does_not_write(): void
    {
        $student = $this->linkedStudent();

        Presence::create([
            'user_id' => $student->user_id,
            'status' => 'hadir',
            'created_at' => '2026-12-09 08:00:00',
            'updated_at' => '2026-12-09 08:00:00',
        ]);

        $this->artisan('app:backfill-attendances', ['--dry-run' => true])->assertSuccessful();

        $this->assertDatabaseCount('student_attendances', 0);
    }
}
