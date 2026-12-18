<?php

namespace Database\Factories;

use App\Models\ExamType;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamType>
 */
class ExamTypeFactory extends Factory
{
    protected $model = ExamType::class;

    public function definition(): array
    {
        return [
            'kategori' => 'ujikom',
            'kelas_id' => fn () => SchoolClass::withoutEvents(
                fn () => SchoolClass::factory()->create()
            )->id,
            'slot' => 1,
            'kode' => fake()->unique()->bothify('UJK-####'),
            'label' => 'Ujikom '.fake()->numberBetween(1, 2),
            'urutan' => 1,
            'bab_awal' => 1,
            'bab_akhir' => 25,
            'max_remedial' => 2,
            'aktif' => true,
        ];
    }

    public function shiken(?SchoolClass $class = null): static
    {
        return $this->state(fn () => [
            'kategori' => 'shiken',
            'kelas_id' => $class?->id ?? SchoolClass::factory(),
            'slot' => null,
            'kode' => fake()->unique()->bothify('SHK-####'),
            'label' => 'Shiken '.fake()->numberBetween(1, 9),
            'urutan' => 1,
            'max_remedial' => 0,
        ]);
    }
}
