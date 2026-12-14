<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AssessmentCategory;
use App\Http\Controllers\Academic\Concerns\ManagesGrades;
use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\Student;
use App\Services\Academic\GradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ExamScoreController extends Controller
{
    use ManagesGrades;

    public function upsert(Request $request, GradeService $grade): JsonResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'exam_type_id' => ['required', 'integer', 'exists:exam_types,id'],
            'period_id' => ['required', 'integer', 'exists:assessment_periods,id'],
            'percobaan' => ['required', 'integer', 'min:0', 'max:2'],
            'nilai' => ['nullable', 'numeric', 'between:0,100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $type = ExamType::findOrFail($data['exam_type_id']);
        $period = AssessmentPeriod::findOrFail($data['period_id']);
        $attempt = (int) $data['percobaan'];

        if (! $type->aktif) {
            throw ValidationException::withMessages(['exam_type_id' => 'Jenis ujian tidak aktif.']);
        }

        if ($type->kategori === AssessmentCategory::SHIKEN) {
            if ((int) $student->kelas_id !== (int) $type->kelas_id) {
                throw ValidationException::withMessages([
                    'student_id' => 'Siswa bukan anggota kelas Shiken ini.',
                ]);
            }

            if ($attempt !== 0) {
                throw ValidationException::withMessages([
                    'percobaan' => 'Shiken hanya memiliki percobaan awal.',
                ]);
            }
        } elseif ($attempt > (int) $type->max_remedial) {
            throw ValidationException::withMessages([
                'percobaan' => 'Percobaan melebihi batas remedial jenis ujian ini.',
            ]);
        }

        $this->ensurePeriodWritable($period);

        $score = ExamScore::firstOrNew([
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'period_id' => $period->id,
            'percobaan' => $attempt,
        ]);

        $nilai = $data['nilai'] ?? null;

        if ($nilai === null || $nilai === '') {
            if ($score->exists) {
                $this->ensureCanClear($score->diinput_oleh === null ? null : (int) $score->diinput_oleh, $period);

                $before = $this->snapshot($score);
                $recordId = (int) $score->id;
                $score->delete();

                $this->logGradeChange($period, 'exam_scores', $recordId, $student->id, $before, null);
            }
        } else {
            $before = $score->exists ? $this->snapshot($score) : null;
            $unchanged = $score->exists && (float) $score->nilai === (float) $nilai;

            if (! $unchanged) {
                $score->fill([
                    'nilai' => $nilai,
                    'diinput_oleh' => auth()->id(),
                ])->save();

                $this->logGradeChange($period, 'exam_scores', (int) $score->id, $student->id, $before, $this->snapshot($score));
            }
        }

        $nilai = ExamScore::query()
            ->where('student_id', $student->id)
            ->where('exam_type_id', $type->id)
            ->where('period_id', $period->id)
            ->where('percobaan', $attempt)
            ->value('nilai');

        $nilai = $nilai === null ? null : (float) $nilai;
        $average = $type->kategori === AssessmentCategory::SHIKEN
            ? $grade->shikenScore($student, $type, $period)
            : $grade->examAverage($student, $type, $period);

        return response()->json($this->responsePayload($grade, $type, $nilai, $average));
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ExamScore $score): array
    {
        return [
            'nilai' => $score->nilai === null ? null : (float) $score->nilai,
            'percobaan' => (int) $score->percobaan,
            'exam_type_id' => (int) $score->exam_type_id,
            'period_id' => (int) $score->period_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function responsePayload(GradeService $grade, ExamType $type, ?float $nilai, ?float $average): array
    {
        $badge = null;
        $badgeClass = 'badge-muted';

        if ($average !== null) {
            $passed = $type->kategori === AssessmentCategory::SHIKEN
                ? $grade->shikenLolos($average)
                : $grade->ujikomKompeten($average);

            $badge = $type->kategori === AssessmentCategory::SHIKEN
                ? ($passed ? 'Lolos' : 'Belum')
                : ($passed ? 'Kompeten' : 'Belum');

            $badgeClass = $passed ? 'badge-ok' : 'badge-warn';
        }

        return [
            'ok' => true,
            'nilai' => $nilai,
            'average' => $average,
            'letter' => $grade->letterGrade($average),
            'badge' => $badge,
            'badge_class' => $badgeClass,
        ];
    }
}
