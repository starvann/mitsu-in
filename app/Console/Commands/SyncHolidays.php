<?php

namespace App\Console\Commands;

use App\Services\Academic\HolidayService;
use Illuminate\Console\Command;

class SyncHolidays extends Command
{
    protected $signature = 'app:sync-holidays
        {--year= : Tahun yang disinkronkan (default: tahun berjalan)}
        {--next : Sinkronkan tahun berjalan dan tahun depan}';

    protected $description = 'Sinkronkan hari libur nasional dari tanggalmerah.upset.dev.';

    public function handle(HolidayService $holidays): int
    {
        $year = $this->option('year')
            ? (int) $this->option('year')
            : (int) now()->year;

        $years = $this->option('next') ? [$year, $year + 1] : [$year];
        $failed = false;

        foreach ($years as $target) {
            try {
                $result = $holidays->sync($target);
                $this->info("Tahun {$target}: {$result['total']} hari libur ({$result['created']} baru, {$result['updated']} diperbarui).");
            } catch (\Throwable $exception) {
                $failed = true;
                $holidays->logFailure($target, $exception);
                $this->error("Tahun {$target} gagal: {$exception->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
