<?php

namespace Database\Factories;

use App\Models\AssessmentPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentPeriod>
 */
class AssessmentPeriodFactory extends Factory
{
    protected $model = AssessmentPeriod::class;

    public function definition(): array
    {
        return [
            'label' => 'Periode '.fake()->unique()->numerify('####'),
            'urutan' => 0,
            'status' => 'berjalan',
        ];
    }

    public function locked(): static
    {
        return $this->state(fn () => [
            'status' => 'selesai',
            'locked_at' => now(),
        ]);
    }
}
