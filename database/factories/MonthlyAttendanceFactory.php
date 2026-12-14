<?php

namespace Database\Factories;

use App\Models\MonthlyAttendance;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonthlyAttendance>
 */
class MonthlyAttendanceFactory extends Factory
{
    protected $model = MonthlyAttendance::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'periode' => now()->startOfMonth()->toDateString(),
            'total_hari' => 22,
            'hadir' => 20,
            'sakit' => 1,
            'izin' => 1,
            'darurat' => 0,
            'alpha' => 0,
            'catatan' => null,
            'diinput_oleh' => null,
        ];
    }
}
