<?php

namespace Database\Seeders;

use App\Services\Academic\StudentImportService;
use Illuminate\Database\Seeder;
use RuntimeException;

class StudentSeedSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/sispensi_backup.json');

        if (! is_file($path)) {
            $this->command?->warn('Berkas backup Sispensi tidak ditemukan; seeder siswa dilewati.');

            return;
        }

        try {
            $result = (new StudentImportService)->readBackup($path);
        } catch (RuntimeException $exception) {
            $this->command?->error($exception->getMessage());

            return;
        }

        $stats = (new StudentImportService)->apply($result['rows'], 'update');

        $this->command?->info(
            "Seed siswa: {$stats['dibuat']} dibuat, {$stats['diperbarui']} diperbarui, "
            ."{$stats['dilewati']} dilewati, {$stats['gagal']} gagal."
        );
    }
}
