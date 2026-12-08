<?php

namespace Database\Seeders;

use App\Models\ExamType;
use Illuminate\Database\Seeder;

class AcademicExamTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'kategori' => 'ujikom',
                'kelas_id' => null,
                'kode' => 'ujikom_1',
                'label' => 'Ujikom 1 (Bab 1–25)',
                'urutan' => 1,
                'bab_awal' => 1,
                'bab_akhir' => 25,
                'max_remedial' => 2,
                'aktif' => true,
            ],
            [
                'kategori' => 'ujikom',
                'kelas_id' => null,
                'kode' => 'ujikom_2',
                'label' => 'Ujikom 2 (Bab 26–50)',
                'urutan' => 2,
                'bab_awal' => 26,
                'bab_akhir' => 50,
                'max_remedial' => 2,
                'aktif' => true,
            ],
        ];

        foreach ($types as $type) {
            ExamType::updateOrCreate(
                ['kategori' => $type['kategori'], 'kode' => $type['kode']],
                $type
            );
        }
    }
}
