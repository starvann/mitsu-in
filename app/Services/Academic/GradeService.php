<?php

namespace App\Services\Academic;

use App\Enums\AssessmentCategory;
use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\Student;

class GradeService
{
    /**
     * Rata-rata nilai yang terisi. Nilai kosong diabaikan (bukan nol).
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

    /**
     * Rata-rata Shiken siswa dari seluruh Shiken yang terisi (nilai mentah).
     */
    public function shikenAverage(Student $student, ?int $kelasId = null): ?float
    {
        $kelasId ??= $student->kelas_id;

        if (! $kelasId) {
            return null;
        }

        $typeIds = ExamType::query()
            ->where('kelas_id', $kelasId)
            ->where('kategori', AssessmentCategory::SHIKEN->value)
            ->where('aktif', true)
            ->pluck('id');

        $values = ExamScore::query()
            ->where('student_id', $student->id)
            ->whereIn('exam_type_id', $typeIds)
            ->where('percobaan', 0)
            ->whereNotNull('nilai')
            ->pluck('nilai')
            ->all();

        return $this->average($values);
    }

    /**
     * Rata-rata Kanji/Kotoba dari seluruh bab yang terisi.
     */
    public function chapterAverage(Student $student, AssessmentCategory $category): ?float
    {
        $values = ChapterScore::query()
            ->where('student_id', $student->id)
            ->where('kategori', $category->value)
            ->whereNotNull('nilai')
            ->pluck('nilai')
            ->all();

        return $this->average($values);
    }

    /**
     * Rata-rata kelas untuk satu kategori bab, hanya dari nilai terisi siswa aktif.
     */
    public function classChapterAverage(int $kelasId, AssessmentCategory $category): ?float
    {
        $values = ChapterScore::query()
            ->join('students', 'students.id', '=', 'chapter_scores.student_id')
            ->where('students.kelas_id', $kelasId)
            ->where('students.status', 'Aktif')
            ->where('students.deleted_at', null)
            ->where('chapter_scores.kategori', $category->value)
            ->whereNotNull('chapter_scores.nilai')
            ->pluck('chapter_scores.nilai')
            ->all();

        return $this->average($values);
    }
}
