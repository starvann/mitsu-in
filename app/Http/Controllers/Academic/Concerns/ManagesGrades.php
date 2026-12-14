<?php

namespace App\Http\Controllers\Academic\Concerns;

use App\Models\AssessmentPeriod;
use App\Models\GradeChangeLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

trait ManagesGrades
{
    /**
     * Sensei tidak boleh menulis nilai pada periode yang sudah dikunci.
     */
    protected function ensurePeriodWritable(AssessmentPeriod $period): void
    {
        abort_if($period->isLocked() && ! Gate::allows('admin'), 403, 'Periode sudah dikunci.');
    }

    /**
     * Sensei hanya boleh mengosongkan nilai yang ia input sendiri pada periode berjalan.
     */
    protected function ensureCanClear(?int $enteredBy, AssessmentPeriod $period): void
    {
        if (Gate::allows('admin')) {
            return;
        }

        abort_if($period->isLocked(), 403, 'Periode sudah dikunci.');
        abort_if($enteredBy !== Auth::id(), 403, 'Nilai ini diinput oleh pengguna lain.');
    }

    /**
     * Catat perubahan nilai oleh admin pada periode terkunci.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    protected function logGradeChange(
        AssessmentPeriod $period,
        string $table,
        int $recordId,
        int $studentId,
        ?array $before,
        ?array $after,
    ): void {
        if (! $period->isLocked() || ! Gate::allows('admin')) {
            return;
        }

        GradeChangeLog::create([
            'tabel' => $table,
            'record_id' => $recordId,
            'student_id' => $studentId,
            'changed_by' => Auth::id(),
            'before' => $before,
            'after' => $after,
            'created_at' => now(),
        ]);
    }
}
