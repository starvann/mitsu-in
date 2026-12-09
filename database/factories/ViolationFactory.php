<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\Violation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Violation>
 */
class ViolationFactory extends Factory
{
    protected $model = Violation::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'tanggal' => today()->toDateString(),
            'jenis_pelanggaran' => fake()->randomElement(['Terlambat', 'Tidak mengerjakan tugas', 'Melanggar aturan seragam']),
            'poin' => 10,
            'tindakan' => 'Teguran lisan',
            'jangka_waktu' => null,
            'status_tindakan' => 'Sedang Berjalan',
            'bukti_path' => null,
            'keterangan_bukti' => null,
            'diinput_oleh' => null,
        ];
    }
}
