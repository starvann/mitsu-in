<?php

namespace App\Services\Academic;

use App\Models\GradeChangeLog;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;

class GradeAuditService
{
    /**
     * @param  array<string, mixed>  $identity  exam_type_id, kategori, bab, percobaan
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>  $context
     */
    public function log(
        string $aksi,
        string $table,
        int $recordId,
        Student $student,
        array $identity = [],
        ?array $before = null,
        ?array $after = null,
        array $context = [],
    ): void {
        GradeChangeLog::create([
            'tabel' => $table,
            'record_id' => $recordId,
            'aksi' => $aksi,
            'student_id' => $student->id,
            'kelas_id' => $student->kelas_id,
            'exam_type_id' => $identity['exam_type_id'] ?? null,
            'kategori' => $identity['kategori'] ?? null,
            'bab' => $identity['bab'] ?? null,
            'percobaan' => $identity['percobaan'] ?? null,
            'nilai_lama' => $before['nilai'] ?? null,
            'nilai_baru' => $after['nilai'] ?? null,
            'before' => $before,
            'after' => $after,
            'konteks' => $context === [] ? null : $context,
            'changed_by' => Auth::id(),
            'created_at' => now(),
        ]);
    }
}
