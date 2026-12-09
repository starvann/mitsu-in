<?php

namespace Database\Factories;

use App\Models\JobAchievement;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobAchievement>
 */
class JobAchievementFactory extends Factory
{
    protected $model = JobAchievement::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'status' => 'Belum Ikut',
            'so' => null,
            'jenis_pekerjaan' => null,
            'penempatan' => null,
            'nama_perusahaan' => null,
            'tanggal_interview' => null,
        ];
    }
}
