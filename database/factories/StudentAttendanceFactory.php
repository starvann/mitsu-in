<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentAttendance>
 */
class StudentAttendanceFactory extends Factory
{
    protected $model = StudentAttendance::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'tanggal' => today()->subDays(fake()->numberBetween(0, 20))->toDateString(),
            'status' => 'hadir',
            'sumber' => 'manual',
            'catatan' => null,
            'dicatat_oleh' => null,
        ];
    }
}
