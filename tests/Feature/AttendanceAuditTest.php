<?php

namespace Tests\Feature;

use App\Models\AttendanceChangeLog;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceAuditTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    public function test_daily_upsert_and_delete_are_logged(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();

        $this->actingAs($admin)->post('/academic/attendances', [
            'student_id' => $student->id,
            'tanggal' => '2026-12-07',
            'status' => 'hadir',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendance_change_logs', [
            'student_id' => $student->id,
            'jenis' => 'harian',
            'nilai_baru' => 'hadir',
            'oleh' => $admin->id,
        ]);

        $attendance = StudentAttendance::query()->firstOrFail();

        $this->actingAs($admin)->delete('/academic/attendances/'.$attendance->id)->assertRedirect();

        $this->assertDatabaseHas('attendance_change_logs', [
            'student_id' => $student->id,
            'jenis' => 'harian',
            'nilai_lama' => 'hadir',
            'nilai_baru' => null,
        ]);
    }

    public function test_snapshot_and_restore_are_logged_as_mode_changes(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));

        $admin = $this->admin();
        $student = Student::factory()->create();

        $this->actingAs($admin)->post('/academic/attendances/monthly/snapshot', [
            'student_id' => $student->id,
            'bulan' => '2026-12',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/academic/attendances/monthly/restore', [
            'student_id' => $student->id,
            'bulan' => '2026-12',
        ])->assertRedirect();

        $logs = AttendanceChangeLog::query()->where('jenis', 'mode')->orderBy('id')->get();

        $this->assertCount(2, $logs);
        $this->assertSame('otomatis', $logs[0]->nilai_lama);
        $this->assertSame('manual', $logs[0]->nilai_baru);
        $this->assertSame('manual', $logs[1]->nilai_lama);
        $this->assertSame('otomatis', $logs[1]->nilai_baru);
    }
}
