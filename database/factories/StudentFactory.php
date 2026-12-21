<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'nis' => fake()->unique()->numerify('TST-####-###'),
            'nama' => fake()->name(),
            'jenis_kelamin' => fake()->randomElement(['Laki-laki', 'Perempuan']),
            'branch_id' => fn () => Branch::query()->where('nama', 'MITSU BATANG')->value('id')
                ?? Branch::factory()->create()->id,
            'status' => 'Aktif',
        ];
    }

    public function lolosJob(): static
    {
        return $this->state(fn () => [
            'status' => 'Lolos Job',
            'status_keberadaan' => 'Masih di Jepang',
        ]);
    }
}
