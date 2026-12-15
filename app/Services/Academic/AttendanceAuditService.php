<?php

namespace App\Services\Academic;

use App\Models\AttendanceChangeLog;
use App\Models\Student;
use Carbon\CarbonInterface;

class AttendanceAuditService
{
    public function log(
        ?Student $student,
        string $jenis,
        ?CarbonInterface $date = null,
        ?CarbonInterface $period = null,
        ?string $old = null,
        ?string $new = null,
        ?string $note = null,
        ?int $userId = null,
    ): void {
        AttendanceChangeLog::query()->create([
            'student_id' => $student?->id,
            'jenis' => $jenis,
            'tanggal' => $date?->toDateString(),
            'periode' => $period?->startOfMonth()->toDateString(),
            'nilai_lama' => $old,
            'nilai_baru' => $new,
            'catatan' => $note,
            'oleh' => $userId,
        ]);
    }
}
