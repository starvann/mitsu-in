<?php

namespace App\Console\Commands;

use App\Services\Academic\AttendanceAuditService;
use App\Services\Academic\AttendanceSettingsService;
use App\Services\Academic\AutoAlphaService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AutoAlpha extends Command
{
    protected $signature = 'app:auto-alpha
        {--date= : Proses satu tanggal (Y-m-d), default kemarin}
        {--from= : Tanggal awal rentang catch-up}
        {--to= : Tanggal akhir rentang catch-up}
        {--dry-run : Tampilkan jumlah calon baris tanpa menulis}
        {--force : Jalankan walau toggle auto-alpha sedang nonaktif}';

    protected $description = 'Tandai alpha siswa aktif yang belum punya catatan presensi pada hari kerja yang sudah lewat.';

    public function handle(AutoAlphaService $autoAlpha, AttendanceSettingsService $settings, AttendanceAuditService $audit): int
    {
        if (! $this->option('force') && ! $settings->autoAlphaEnabled()) {
            $this->warn('Auto-alpha sedang nonaktif. Aktifkan lewat Pengaturan Presensi atau jalankan dengan --force.');

            return self::SUCCESS;
        }

        $dates = $this->dates();

        if ($dates === []) {
            $this->error('Rentang tanggal tidak valid.');

            return self::FAILURE;
        }

        $totalCreated = 0;
        $dryRun = (bool) $this->option('dry-run');

        foreach ($dates as $date) {
            $result = $autoAlpha->run($date, $dryRun);

            if (! $result['processed']) {
                $this->line("{$date->toDateString()}: dilewati ({$result['reason']}).");

                continue;
            }

            $totalCreated += $result['created'];
            $label = $dryRun ? 'calon baris' : 'baris dibuat';
            $this->line("{$date->toDateString()}: {$result['created']} {$label}, {$result['skipped']} dilewati (sudah ada).");
        }

        if (! $dryRun) {
            $settings->markRun(now());

            if ($totalCreated > 0) {
                $audit->log(null, 'auto', null, null, null, null, "Auto-alpha: {$totalCreated} baris", null);
            }
        }

        $this->info(($dryRun ? 'Dry-run selesai: ' : 'Selesai: ')."{$totalCreated} baris alpha.");

        return self::SUCCESS;
    }

    /**
     * @return array<int, Carbon>
     */
    private function dates(): array
    {
        if ($this->option('date')) {
            return [Carbon::parse($this->option('date'))->startOfDay()];
        }

        if ($this->option('from')) {
            $from = Carbon::parse($this->option('from'))->startOfDay();
            $to = Carbon::parse($this->option('to') ?: $this->option('from'))->startOfDay();

            if ($to->lt($from)) {
                return [];
            }

            $dates = [];
            for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
                $dates[] = $date->copy();
            }

            return $dates;
        }

        return [today()->subDay()->startOfDay()];
    }
}
