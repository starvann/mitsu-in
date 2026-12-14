<?php

namespace Database\Factories;

use App\Models\RunningSession;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RunningSession>
 */
class RunningSessionFactory extends Factory
{
    protected $model = RunningSession::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'minggu' => 1,
            'tanggal' => today()->toDateString(),
            'jarak_km' => 5,
            'waktu_menit' => 30,
            'catatan' => null,
            'diinput_oleh' => null,
        ];
    }
}
