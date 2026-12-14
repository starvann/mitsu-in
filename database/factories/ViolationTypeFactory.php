<?php

namespace Database\Factories;

use App\Models\ViolationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ViolationType>
 */
class ViolationTypeFactory extends Factory
{
    protected $model = ViolationType::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->unique()->bothify('Jenis pelanggaran ####'),
            'poin' => 10,
            'aktif' => true,
            'dibuat_oleh' => null,
        ];
    }
}
