<?php

namespace App\Services\Academic;

use App\Models\Student;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class AutoAlphaService
{
    public function __construct(private HolidayService $holidays) {}

    public function isWorkingDay(CarbonInterface $date): bool
    {
        return ! $date->isWeekend() && ! $this->holidays->isHoliday($date);
    }

    /**
     * Tandai siswa aktif yang belum punya catatan presensi sebagai alpha.
     *
     * @return array{processed:bool,created:int,skipped:int,reason:?string}
     */
    public function run(CarbonInterface $date, bool $dryRun = false): array
    {
        $date = Carbon::parse($date)->startOfDay();

        if (! $this->isWorkingDay($date)) {
            return ['processed' => false, 'created' => 0, 'skipped' => 0, 'reason' => 'weekend/libur'];
        }

        $students = Student::query()
            ->aktif()
            ->whereDate('created_at', '<', $date->toDateString())
            ->where(function ($query) use ($date) {
                $query->whereNull('tanggal_masuk')
                    ->orWhereDate('tanggal_masuk', '<', $date->toDateString());
            })
            ->pluck('id');

        if ($students->isEmpty()) {
            return ['processed' => true, 'created' => 0, 'skipped' => 0, 'reason' => null];
        }

        $existing = StudentAttendance::query()
            ->whereIn('student_id', $students)
            ->whereDate('tanggal', $date->toDateString())
            ->pluck('student_id');

        $targets = $students->diff($existing);
        $skipped = $existing->count();

        if ($dryRun || $targets->isEmpty()) {
            return ['processed' => true, 'created' => $targets->count(), 'skipped' => $skipped, 'reason' => null];
        }

        $now = now();
        $rows = $targets->map(fn (int $studentId): array => [
            'student_id' => $studentId,
            'tanggal' => $date->toDateString(),
            'status' => 'alpha',
            'sumber' => 'auto',
            'dicatat_oleh' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            StudentAttendance::query()->insert($chunk);
        }

        return ['processed' => true, 'created' => count($rows), 'skipped' => $skipped, 'reason' => null];
    }
}
