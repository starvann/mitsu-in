<?php

namespace App\Services\Academic;

use App\Models\Student;
use App\Models\Violation;

class DisciplineService
{
    public function totalPoints(Student|int $student): int
    {
        $studentId = $student instanceof Student ? $student->id : $student;

        return (int) Violation::query()
            ->where('student_id', $studentId)
            ->dihitung()
            ->sum('poin');
    }

    /**
     * @return array{label:string,class:string,level:int}
     */
    public function level(int $points): array
    {
        return match (true) {
            $points === 0 => ['label' => 'Tertib & Disiplin', 'class' => 'badge-ok', 'level' => 0],
            $points <= 24 => ['label' => 'Teguran Lisan', 'class' => 'badge-warn', 'level' => 1],
            $points <= 49 => ['label' => 'Peringatan 1 (SP1)', 'class' => 'badge-warn', 'level' => 2],
            $points <= 74 => ['label' => 'Peringatan 2 (SP2)', 'class' => 'badge-danger', 'level' => 3],
            default => ['label' => 'Peringatan Keras (SP3 / Evaluasi)', 'class' => 'badge-danger', 'level' => 4],
        };
    }
}
