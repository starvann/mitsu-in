<?php

namespace Database\Factories;

use App\Models\JftAchievement;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JftAchievement>
 */
class JftAchievementFactory extends Factory
{
    protected $model = JftAchievement::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'poin' => 160,
            'tanggal_ujian' => today()->subMonth()->toDateString(),
            'nomor_registrasi' => 'JFT-'.fake()->numerify('######'),
        ];
    }
}
