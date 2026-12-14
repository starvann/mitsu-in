<?php

namespace App\Console\Commands;

use App\Services\Academic\BackupService;
use Illuminate\Console\Command;
use RuntimeException;

class ExportMitsuBackup extends Command
{
    protected $signature = 'academic:backup-export
                            {file? : Lokasi berkas tujuan (.json)}';

    protected $description = 'Ekspor backup akademik lengkap Mitsu-in (JSON)';

    public function handle(BackupService $backup): int
    {
        $file = $this->argument('file') ?: storage_path('app/mitsu-in-backup-'.now()->format('Y-m-d-His').'.json');
        $directory = dirname($file);

        if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
            $this->error("Direktori tidak dapat dibuat: {$directory}");

            return self::FAILURE;
        }

        try {
            $payload = $backup->export();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $written = @file_put_contents(
            $file,
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );

        if ($written === false) {
            $this->error("Berkas tidak dapat ditulis: {$file}");

            return self::FAILURE;
        }

        $this->info("Backup akademik ditulis ke {$file}");
        $this->line('Siswa: '.$payload['counts']['students']
            .', nilai ujian: '.$payload['counts']['exam_scores']
            .', pelanggaran: '.$payload['counts']['violations']
            .', sesi lari: '.$payload['counts']['running_sessions']);

        return self::SUCCESS;
    }
}
