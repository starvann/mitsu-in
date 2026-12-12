<?php

namespace App\Console\Commands;

use App\Services\Academic\BackupService;
use Illuminate\Console\Command;
use RuntimeException;

class ImportMitsuBackup extends Command
{
    protected $signature = 'academic:backup-import
                            {file : Lokasi berkas backup Mitsu-in (.json)}';

    protected $description = 'Pulihkan backup akademik Mitsu-in (JSON)';

    public function handle(BackupService $backup): int
    {
        $path = $this->argument('file');

        if (! is_file($path)) {
            $this->error("Berkas tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        try {
            $payload = $backup->readFile($path);
            $stats = $backup->import($payload);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(
            "Restore selesai: {$stats['dibuat']} dibuat, {$stats['diperbarui']} diperbarui, "
            ."{$stats['dilewati']} dilewati."
        );

        return self::SUCCESS;
    }
}
