<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AssessmentCategory;
use App\Http\Controllers\Academic\Concerns\ManagesGrades;
use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Models\ChapterScore;
use App\Models\Student;
use App\Services\Academic\GradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ChapterScoreController extends Controller
{
    use ManagesGrades;

    public function upsert(Request $request, GradeService $grade): JsonResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'kategori' => ['required', Rule::in([
                AssessmentCategory::KANJI->value,
                AssessmentCategory::KOTOBA->value,
            ])],
            'period_id' => ['required', 'integer', 'exists:assessment_periods,id'],
            'bab' => ['required', 'integer', 'between:1,50'],
            'nilai' => ['nullable', 'numeric', 'between:0,100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $period = AssessmentPeriod::findOrFail($data['period_id']);
        $kategori = AssessmentCategory::from($data['kategori']);
        $bab = (int) $data['bab'];

        $this->ensurePeriodWritable($period);

        $score = ChapterScore::firstOrNew([
            'student_id' => $student->id,
            'kategori' => $kategori->value,
            'period_id' => $period->id,
            'bab' => $bab,
        ]);

        $nilai = $data['nilai'] ?? null;

        if ($nilai === null || $nilai === '') {
            if ($score->exists) {
                $this->ensureCanClear($score->diinput_oleh === null ? null : (int) $score->diinput_oleh, $period);

                $before = $this->snapshot($score);
                $recordId = (int) $score->id;
                $score->delete();

                $this->logGradeChange($period, 'chapter_scores', $recordId, $student->id, $before, null);
            }
        } else {
            $before = $score->exists ? $this->snapshot($score) : null;
            $unchanged = $score->exists && (float) $score->nilai === (float) $nilai;

            if (! $unchanged) {
                $score->fill([
                    'nilai' => $nilai,
                    'diinput_oleh' => auth()->id(),
                ])->save();

                $this->logGradeChange($period, 'chapter_scores', (int) $score->id, $student->id, $before, $this->snapshot($score));
            }
        }

        $nilai = ChapterScore::query()
            ->where('student_id', $student->id)
            ->where('kategori', $kategori->value)
            ->where('period_id', $period->id)
            ->where('bab', $bab)
            ->value('nilai');

        $nilai = $nilai === null ? null : (float) $nilai;
        $average = $grade->chapterAverage($student, $kategori, $period);

        return response()->json([
            'ok' => true,
            'nilai' => $nilai,
            'average' => $average,
            'letter' => $grade->letterGrade($average),
            'badge' => null,
            'badge_class' => 'badge-muted',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ChapterScore $score): array
    {
        return [
            'nilai' => $score->nilai === null ? null : (float) $score->nilai,
            'kategori' => $score->kategori?->value,
            'bab' => (int) $score->bab,
            'period_id' => (int) $score->period_id,
        ];
    }
}
