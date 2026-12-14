<?php

namespace App\Services\Academic;

use App\Enums\AssessmentCategory;
use App\Models\AssessmentPeriod;
use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\Student;

class GradeService
{
    /**
     * Rata-rata nilai yang terisi. Nilai kosong diabaikan.
     *
     * @param  array<int, mixed>  $values
     */
    public function average(array $values): ?float
    {
        $filled = [];

        foreach ($values as $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $filled[] = (float) $value;
        }

        if ($filled === []) {
            return null;
        }

        return round(array_sum($filled) / count($filled), 2);
    }

    public function letterGrade(?float $average): ?string
    {
        if ($average === null) {
            return null;
        }

        return match (true) {
            $average >= 90 => 'A',
            $average >= 80 => 'B',
            $average >= 70 => 'C',
            $average >= 50 => 'D',
            default => 'E',
        };
    }

    public function shikenLolos(?float $score): bool
    {
        return $score !== null && $score >= 75;
    }

    public function ujikomKompeten(?float $score): bool
    {
        return $score !== null && $score >= 80;
    }

    /**
     * Rata-rata Ujikom dari seluruh percobaan yang terisi.
     */
    public function examAverage(Student $student, ExamType $type, AssessmentPeriod $period): ?float
    {
        $values = ExamScore::query()
            ->where('student_id', $student->id)
            ->where('exam_type_id', $type->id)
            ->where('period_id', $period->id)
            ->whereNotNull('nilai')
            ->pluck('nilai')
            ->all();

        return $this->average($values);
    }

    /**
     * Nilai Shiken diambil dari percobaan awal (0).
     */
    public function shikenScore(Student $student, ExamType $type, AssessmentPeriod $period): ?float
    {
        $score = ExamScore::query()
            ->where('student_id', $student->id)
            ->where('exam_type_id', $type->id)
            ->where('period_id', $period->id)
            ->where('percobaan', 0)
            ->first();

        return $score?->nilai !== null ? (float) $score->nilai : null;
    }

    /**
     * Rata-rata Kanji/Kotoba dari seluruh bab yang terisi.
     */
    public function chapterAverage(Student $student, AssessmentCategory $category, AssessmentPeriod $period): ?float
    {
        $values = ChapterScore::query()
            ->where('student_id', $student->id)
            ->where('kategori', $category->value)
            ->where('period_id', $period->id)
            ->whereNotNull('nilai')
            ->pluck('nilai')
            ->all();

        return $this->average($values);
    }
}
