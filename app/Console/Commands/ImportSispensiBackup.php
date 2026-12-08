<?php

namespace App\Console\Commands;

use App\Services\Academic\StudentImportService;
use Illuminate\Console\Command;
use RuntimeException;

class ImportSispensiBackup extends Command
{
    protected $signature = 'academic:import-backup
                            {file : Lokasi berkas backup Sispensi (.json)}
                            {--mode=update : Mode impor: add atau update}';

    protected $description = 'Impor data siswa dari backup Sispensi (JSON)';

    public function handle(StudentImportService $service): int
    {
        $path = $this->argument('file');
        $mode = $this->option('mode');

        if (! is_file($path)) {
            $this->error("Berkas tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        if (! in_array($mode, ['add', 'update'], true)) {
            $this->error('Mode harus "add" atau "update".');

            return self::FAILURE;
        }

        try {
            $result = $service->readBackup($path);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $summary = $service->summarise($result['rows']);
        $this->info(
            "Pratinjau: {$summary['total']} baris valid, {$summary['baru']} baru, "
            ."{$summary['diperbarui']} sudah ada, ".count($result['issues']).' bermasalah.'
        );

        $stats = $service->apply($result['rows'], $mode);

        $this->info(
            "Selesai: {$stats['dibuat']} dibuat, {$stats['diperbarui']} diperbarui, "
            ."{$stats['dilewati']} dilewati, {$stats['gagal']} gagal."
        );

        return self::SUCCESS;
    }
}
