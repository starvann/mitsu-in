<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AssessmentCategory;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Academic\GradeService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function index(Request $request, GradeService $grade): View
    {
        Gate::authorize('staff');

        $periods = AssessmentPeriod::orderByDesc('urutan')->orderByDesc('created_at')->orderByDesc('id')->get();
        $period = $periods->firstWhere('id', (int) $request->input('period_id')) ?? $periods->first();

        $kategori = AssessmentCategory::tryFrom((string) $request->input('kategori'))
            ?? AssessmentCategory::UJIKOM;

        $classes = SchoolClass::withCount([
            'students' => fn ($query) => $query->where('status', StudentStatus::AKTIF->value),
        ])
            ->orderBy('nama')
            ->get();

        $kelasId = $this->resolveClassId($request, $classes);
        $keyword = trim((string) $request->query('q', ''));

        $students = Student::query()
            ->aktif()
            ->cari($keyword)
            ->when($kelasId === 'none', fn ($query) => $query->whereNull('kelas_id'))
            ->when($kelasId !== 'none' && $kelasId !== 'all', fn ($query) => $query->where('kelas_id', (int) $kelasId))
            ->orderBy('nama')
            ->get();

        $examTypes = $this->examTypes($kategori, $kelasId);
        $examValues = [];
        $examAverages = [];

        if ($period && $examTypes->isNotEmpty() && $students->isNotEmpty()) {
            $scores = ExamScore::query()
                ->where('period_id', $period->id)
                ->whereIn('student_id', $students->pluck('id'))
                ->whereIn('exam_type_id', $examTypes->pluck('id'))
                ->get();

            foreach ($scores as $score) {
                if ($score->nilai === null) {
                    continue;
                }

                $examValues[$score->student_id][$score->exam_type_id][$score->percobaan] = (float) $score->nilai;
            }

            foreach ($students as $student) {
                foreach ($examTypes as $type) {
                    $values = $examValues[$student->id][$type->id] ?? [];
                    ksort($values);

                    $examAverages[$student->id][$type->id] = $type->kategori === AssessmentCategory::SHIKEN
                        ? ($values[0] ?? null)
                        : $grade->average($values);
                }
            }
        }

        $chapterValues = [];
        $chapterAverages = [];

        if ($this->isChapterCategory($kategori) && $period && $students->isNotEmpty()) {
            $scores = ChapterScore::query()
                ->where('period_id', $period->id)
                ->where('kategori', $kategori->value)
                ->whereIn('student_id', $students->pluck('id'))
                ->get();

            foreach ($scores as $score) {
                if ($score->nilai === null) {
                    continue;
                }

                $chapterValues[$score->student_id][$score->bab] = (float) $score->nilai;
            }

            foreach ($students as $student) {
                $chapterAverages[$student->id] = $grade->average($chapterValues[$student->id] ?? []);
            }
        }

        return view('academic.assessments.index', [
            'periods' => $periods,
            'period' => $period,
            'kategori' => $kategori,
            'classes' => $classes,
            'kelasId' => $kelasId,
            'keyword' => $keyword,
            'students' => $students,
            'examTypes' => $examTypes,
            'examValues' => $examValues,
            'examAverages' => $examAverages,
            'chapterValues' => $chapterValues,
            'chapterAverages' => $chapterAverages,
            'readOnly' => $period?->isLocked() && ! Gate::allows('admin'),
            'grade' => $grade,
            'categories' => AssessmentCategory::cases(),
        ]);
    }

    /**
     * @param  Collection<int, SchoolClass>  $classes
     */
    private function resolveClassId(Request $request, $classes): string
    {
        $kelasId = (string) $request->input('kelas_id', '');

        if ($kelasId === '') {
            $first = $classes->first(fn (SchoolClass $class) => $class->students_count > 0);
            $kelasId = $first ? (string) $first->id : 'none';
        }

        if ($kelasId === 'all') {
            return 'all';
        }

        if ($kelasId !== 'none' && ! $classes->contains(fn (SchoolClass $class) => (string) $class->id === $kelasId)) {
            return 'none';
        }

        return $kelasId;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, ExamType>
     */
    private function examTypes(AssessmentCategory $kategori, string $kelasId)
    {
        if ($kategori === AssessmentCategory::UJIKOM) {
            return ExamType::query()
                ->where('kategori', AssessmentCategory::UJIKOM->value)
                ->where('aktif', true)
                ->orderBy('urutan')
                ->orderBy('label')
                ->get();
        }

        if ($kategori === AssessmentCategory::SHIKEN && $kelasId === 'all') {
            return ExamType::query()
                ->where('kategori', AssessmentCategory::SHIKEN->value)
                ->whereNotNull('kelas_id')
                ->where('aktif', true)
                ->orderBy('urutan')
                ->orderBy('label')
                ->get();
        }

        if ($kategori === AssessmentCategory::SHIKEN && $kelasId !== 'none') {
            return ExamType::query()
                ->where('kategori', AssessmentCategory::SHIKEN->value)
                ->where('kelas_id', (int) $kelasId)
                ->where('aktif', true)
                ->orderBy('urutan')
                ->orderBy('label')
                ->get();
        }

        return ExamType::query()->whereKey([])->get();
    }

    private function isChapterCategory(AssessmentCategory $kategori): bool
    {
        return in_array($kategori, [AssessmentCategory::KANJI, AssessmentCategory::KOTOBA], true);
    }
}
