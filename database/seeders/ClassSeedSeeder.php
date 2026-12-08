<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class ClassSeedSeeder extends Seeder
{
    private const BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function run(): void
    {
        $path = database_path('seeders/data/sispensi_backup.json');

        if (! is_file($path)) {
            $this->command?->warn('Berkas backup Sispensi tidak ditemukan; seeder kelas dilewati.');

            return;
        }

        $payload = json_decode((string) file_get_contents($path), true);
        $students = $payload['activeStudents'] ?? [];

        $classes = collect($students)
            ->pluck('kelas')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        foreach ($classes as $name) {
            SchoolClass::firstOrCreate(
                ['nama' => $name],
                ['tanggal_mulai' => $this->tanggalMulai($name)]
            );
        }
    }

    private function tanggalMulai(string $name): ?string
    {
        if (! preg_match('/^([A-Za-z]+)\s+(\d{4})$/', $name, $match)) {
            return null;
        }

        foreach (self::BULAN as $number => $label) {
            if (strcasecmp($label, $match[1]) === 0) {
                return sprintf('%04d-%02d-01', $match[2], $number);
            }
        }

        return null;
    }
}
