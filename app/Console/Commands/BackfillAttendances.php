<?php

namespace App\Console\Commands;

use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillAttendances extends Command
{
    protected $signature = 'app:backfill-attendances
        {--from= : Batasi tanggal presensi lama (Y-m-d)}
        {--to= : Batasi tanggal presensi lama (Y-m-d)}
        {--dry-run : Hitung calon baris tanpa menulis}';

    protected $description = 'Salin presensi lama (tabel presences) ke presensi harian siswa yang akunnya tertaut, sekali jalan.';

    public function handle(): int
    {
        $query = DB::table('presences')
            ->join('students', 'students.user_id', '=', 'presences.user_id')
            ->select('students.id as student_id', 'presences.status', 'presences.alasan', 'presences.created_at')
            ->orderBy('presences.created_at');

        if ($this->option('from')) {
            $query->whereDate('presences.created_at', '>=', Carbon::parse($this->option('from'))->toDateString());
        }

        if ($this->option('to')) {
            $query->whereDate('presences.created_at', '<=', Carbon::parse($this->option('to'))->toDateString());
        }

        $latest = $query->get()
            ->groupBy(fn ($row): string => $row->student_id.'|'.Carbon::parse($row->created_at)->toDateString())
            ->map(fn ($rows) => $rows->last());

        if ($latest->isEmpty()) {
            $this->info('Tidak ada presensi lama untuk disalin.');

            return self::SUCCESS;
        }

        $existing = StudentAttendance::query()
            ->whereIn('student_id', $latest->pluck('student_id')->unique())
            ->get(['student_id', 'tanggal'])
            ->mapWithKeys(fn (StudentAttendance $row): array => [$row->student_id.'|'.$row->tanggal->toDateString() => true]);

        $dryRun = (bool) $this->option('dry-run');
        $now = now();
        $rows = [];
        $skipped = 0;

        foreach ($latest as $key => $row) {
            if ($existing->has($key)) {
                $skipped++;

                continue;
            }

            $rows[] = [
                'student_id' => $row->student_id,
                'tanggal' => Carbon::parse($row->created_at)->toDateString(),
                'status' => $row->status,
                'sumber' => 'legacy',
                'catatan' => $row->alasan ?: 'impor presensi lama',
                'dicatat_oleh' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (! $dryRun && $rows !== []) {
            foreach (array_chunk($rows, 500) as $chunk) {
                StudentAttendance::query()->insert($chunk);
            }
        }

        $label = $dryRun ? 'calon baris' : 'baris dibuat';
        $this->info(count($rows)." {$label}, {$skipped} dilewati (sudah ada).");

        return self::SUCCESS;
    }
}
