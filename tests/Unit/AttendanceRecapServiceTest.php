<?php

namespace Tests\Unit;

use App\Models\MonthlyAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\Academic\AttendanceRecapService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceRecapServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_work_days_and_percentage(): void
    {
        $service = new AttendanceRecapService;

        $this->assertSame(23, $service->workDays(Carbon::parse('2026-12-01')));
        $this->assertSame(100, $service->percentage(['total_hari' => 0, 'hadir' => 0]));
        $this->assertSame(75, $service->percentage(['total_hari' => 20, 'hadir' => 15]));
    }

    public function test_manual_monthly_recap_overrides_automatic_daily_count(): void
    {
        $student = Student::factory()->create();

        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => '2026-12-01',
            'status' => 'hadir',
        ]);
        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => '2026-12-02',
            'status' => 'hadir',
        ]);

        $service = new AttendanceRecapService;
        $automatic = $service->resolve($student, Carbon::parse('2026-12-01'));

        $this->assertSame('otomatis', $automatic['sumber']);
        $this->assertSame(2, $automatic['hadir']);
        $this->assertSame(23, $automatic['total_hari']);

        MonthlyAttendance::factory()->create([
            'student_id' => $student->id,
            'periode' => '2026-12-01',
            'total_hari' => 20,
            'hadir' => 15,
            'sakit' => 2,
            'izin' => 1,
            'darurat' => 0,
            'alpha' => 2,
        ]);

        $manual = $service->resolve($student, Carbon::parse('2026-12-01'));

        $this->assertSame('manual', $manual['sumber']);
        $this->assertSame(15, $manual['hadir']);
        $this->assertSame(75, $manual['persen']);

        $many = $service->resolveMany(collect([$student]), Carbon::parse('2026-12-01'));
        $this->assertSame($manual['hadir'], $many[$student->id]['hadir']);
    }
}
