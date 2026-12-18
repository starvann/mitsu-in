<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AssessmentCategory;
use App\Enums\ClassStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\GradeChangeLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Academic\GradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public const TABS = ['ringkasan', 'shiken', 'ujikom', 'kotoba', 'kanji'];

    public function index(Request $request, GradeService $grade): View
    {
        Gate::authorize('staff');

        $classes = SchoolClass::query()
            ->withCount([
                'students' => fn ($query) => $query->where('status', StudentStatus::AKTIF->value),
            ])
            ->orderBy('nama')
            ->get();

        $class = $this->resolveClass($request, $classes);

        $tab = (string) $request->input('tab', 'ringkasan');
        if (! in_array($tab, self::TABS, true)) {
            $tab = 'ringkasan';
        }

        $keyword = trim((string) $request->query('q', ''));

        if (! $class) {
            return view('academic.assessments.index', [
                'classes' => $classes,
                'class' => null,
                'kelasId' => null,
                'tab' => $tab,
                'keyword' => $keyword,
                'tabs' => self::TABS,
                'students' => collect(),
                'inactiveStudents' => collect(),
                'examTypes' => collect(),
                'shikenTypes' => collect(),
                'ujikomTypes' => collect(),
                'values' => [],
                'attempts' => [],
                'studentAverages' => [],
                'classColumnAverages' => [],
                'classAverage' => null,
                'chapterValues' => [],
                'block' => 1,
                'blocks' => range(1, 5),
                'overview' => null,
                'canEdit' => false,
                'classSelesai' => false,
                'grade' => $grade,
            ]);
        }

        session(['academic_last_class_id' => $class->id]);

        $isAdmin = Gate::allows('admin');
        $classSelesai = $class->isSelesai();
        $canEdit = $isAdmin || ! $classSelesai;

        $allStudents = Student::query()
            ->where('kelas_id', $class->id)
            ->when($keyword !== '', fn ($query) => $query->cari($keyword))
            ->orderByRaw("CASE WHEN status = ? THEN 0 ELSE 1 END", [StudentStatus::AKTIF->value])
            ->orderBy('nama')
            ->get();

        $students = $allStudents->filter(fn (Student $student) => $student->status === StudentStatus::AKTIF)->values();
        $inactiveStudents = $allStudents->filter(fn (Student $student) => $student->status !== StudentStatus::AKTIF)->values();

        $shikenTypes = ExamType::query()
            ->where('kelas_id', $class->id)
            ->where('kategori', AssessmentCategory::SHIKEN->value)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $ujikomTypes = ExamType::query()
            ->where('kelas_id', $class->id)
            ->where('kategori', AssessmentCategory::UJIKOM->value)
            ->orderBy('slot')
            ->orderBy('id')
            ->get();

        $activeStudentIds = $students->pluck('id');

        $values = [];
        $attempts = [];
        $chapterValues = [];
        $block = max(1, min(5, (int) $request->input('blok', 1)));
        $blockWasChosen = $request->filled('blok');
        $examTypes = collect();
        $studentAverages = [];
        $classColumnAverages = [];
        $classAverage = null;
        $overview = null;

        if ($tab === 'ringkasan') {
            $overview = $this->overview($class, $students, $shikenTypes, $ujikomTypes, $grade);
        }

        if ($tab === 'shiken') {
            $examTypes = $shikenTypes->where('aktif', true)->values();

            if ($examTypes->isNotEmpty() && $students->isNotEmpty()) {
                $allIds = $students->pluck('id');

                $scores = ExamScore::query()
                    ->whereIn('student_id', $allIds)
                    ->whereIn('exam_type_id', $examTypes->pluck('id'))
                    ->where('percobaan', 0)
                    ->get();

                foreach ($scores as $score) {
                    if ($score->nilai !== null) {
                        $values[$score->student_id][$score->exam_type_id] = (float) $score->nilai;
                    }
                }

                foreach ($students as $student) {
                    $studentAverages[$student->id] = $this->average($examTypes->map(fn ($type) => $values[$student->id][$type->id] ?? null)->all());
                }

                foreach ($examTypes as $type) {
                    $columnValues = $students->map(fn (Student $student) => $values[$student->id][$type->id] ?? null)->all();
                    $classColumnAverages[$type->id] = $this->average($columnValues);
                }

                $perStudentAverages = $students->map(fn (Student $student) => $studentAverages[$student->id] ?? null)->all();
                $classAverage = $this->average($perStudentAverages);
            }
        } elseif ($tab === 'ujikom') {
            $examTypes = $ujikomTypes;

            if ($examTypes->isNotEmpty() && $students->isNotEmpty()) {
                $scores = ExamScore::query()
                    ->whereIn('student_id', $students->pluck('id'))
                    ->whereIn('exam_type_id', $examTypes->pluck('id'))
                    ->get();

                foreach ($scores as $score) {
                    if ($score->nilai !== null) {
                        $attempts[$score->student_id][$score->exam_type_id][(int) $score->percobaan] = (float) $score->nilai;
                    }
                }

                foreach ($students as $student) {
                    foreach ($examTypes as $type) {
                        $perType = $attempts[$student->id][$type->id] ?? [];
                        ksort($perType);
                        $studentAverages[$student->id][$type->id] = $this->average(array_values($perType));
                    }
                }

                foreach ($examTypes as $type) {
                    foreach ([0, 1, 2] as $attempt) {
                        $columnValues = $students->map(fn (Student $student) => $attempts[$student->id][$type->id][$attempt] ?? null)->all();
                        $classColumnAverages[$type->id][$attempt] = $this->average($columnValues);
                    }
                }
            }
        } elseif (in_array($tab, ['kotoba', 'kanji'], true)) {
            $category = $tab === 'kotoba' ? AssessmentCategory::KOTOBA : AssessmentCategory::KANJI;

            if ($students->isNotEmpty()) {
                $scores = ChapterScore::query()
                    ->whereIn('student_id', $students->pluck('id'))
                    ->where('kategori', $category->value)
                    ->get();

                $lastBab = (int) ($scores->whereNotNull('nilai')->max('bab') ?? 0);
                if (! $blockWasChosen) {
                    $block = $lastBab > 0 ? (int) ceil($lastBab / 10) : 1;
                    $block = max(1, min(5, $block));
                }

                foreach ($scores as $score) {
                    if ($score->nilai === null) {
                        continue;
                    }
                    $chapterValues[$score->student_id][(int) $score->bab] = (float) $score->nilai;
                }

                foreach ($students as $student) {
                    $studentAverages[$student->id] = $grade->average($chapterValues[$student->id] ?? []);
                }

                $start = ($block - 1) * 10 + 1;
                for ($bab = $start; $bab <= $start + 9; $bab++) {
                    $columnValues = $students->map(fn (Student $student) => $chapterValues[$student->id][$bab] ?? null)->all();
                    $classColumnAverages[$bab] = $this->average($columnValues);
                }

                $classAverage = $grade->classChapterAverage($class->id, $category);
            }
        }

        $belum = (string) $request->query('belum', '');
        if ($belum !== '') {
            $students = $students->filter(function (Student $student) use ($belum, $values, $attempts, $chapterValues) {
                $parts = explode(':', $belum);

                return match ($parts[0] ?? '') {
                    'shiken' => ! isset($values[$student->id][(int) ($parts[1] ?? 0)]),
                    'ujikom' => ! isset($attempts[$student->id][(int) ($parts[1] ?? 0)][(int) ($parts[2] ?? 0)]),
                    'bab' => ! isset($chapterValues[$student->id][(int) ($parts[1] ?? 0)]),
                    default => true,
                };
            })->values();
        }

        return view('academic.assessments.index', [
            'classes' => $classes,
            'class' => $class,
            'kelasId' => (string) $class->id,
            'tab' => $tab,
            'keyword' => $keyword,
            'tabs' => self::TABS,
            'students' => $students,
            'inactiveStudents' => $inactiveStudents,
            'examTypes' => $examTypes,
            'shikenTypes' => $shikenTypes,
            'ujikomTypes' => $ujikomTypes,
            'values' => $values,
            'attempts' => $attempts,
            'studentAverages' => $studentAverages,
            'classColumnAverages' => $classColumnAverages,
            'classAverage' => $classAverage,
            'chapterValues' => $chapterValues,
            'block' => $block,
            'blocks' => range(1, 5),
            'overview' => $overview,
            'canEdit' => $canEdit,
            'classSelesai' => $classSelesai,
            'grade' => $grade,
        ]);
    }

    /**
     * @param  Collection<int, Student>  $students
     * @param  Collection<int, ExamType>  $shikenTypes
     * @param  Collection<int, ExamType>  $ujikomTypes
     * @return array<string, mixed>
     */
    private function overview(SchoolClass $class, $students, $shikenTypes, $ujikomTypes, GradeService $grade): array
    {
        $studentIds = $students->pluck('id');
        $activeCount = $students->count();

        $shikenActive = $shikenTypes->where('aktif', true);
        $shikenTotal = $shikenActive->count() * $activeCount;
        $shikenFilled = ExamScore::query()
            ->whereIn('student_id', $studentIds)
            ->whereIn('exam_type_id', $shikenActive->pluck('id'))
            ->where('percobaan', 0)
            ->whereNotNull('nilai')
            ->count();

        $ujikomTotal = $ujikomTypes->count() * 3 * $activeCount;
        $ujikomFilled = ExamScore::query()
            ->whereIn('student_id', $studentIds)
            ->whereIn('exam_type_id', $ujikomTypes->pluck('id'))
            ->whereNotNull('nilai')
            ->count();

        $chapterCounts = ChapterScore::query()
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('nilai')
            ->selectRaw('kategori, COUNT(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori');

        $scoresByStudent = ExamScore::query()
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('nilai')
            ->get(['student_id', 'exam_type_id', 'percobaan', 'nilai'])
            ->groupBy('student_id');

        $chapterByStudent = ChapterScore::query()
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('nilai')
            ->get(['student_id', 'kategori', 'bab'])
            ->groupBy('student_id');

        $shikenIds = $shikenActive->pluck('id')->all();
        $ujikomIds = $ujikomTypes->pluck('id')->all();

        $incomplete = [];

        foreach ($students as $student) {
            $scores = $scoresByStudent->get($student->id, collect());
            $chapters = $chapterByStudent->get($student->id, collect());
            $missing = [];

            if ($shikenActive->isNotEmpty()) {
                $filled = $scores->whereIn('exam_type_id', $shikenIds)->where('percobaan', 0)->count();
                if ($filled < $shikenActive->count()) {
                    $missing[] = 'Shiken '.($shikenActive->count() - $filled).' kolom';
                }
            }

            if ($ujikomTypes->isNotEmpty()) {
                $filled = $scores->whereIn('exam_type_id', $ujikomIds)->count();
                $expected = $ujikomTypes->count() * 3;
                if ($filled < $expected) {
                    $missing[] = 'Ujikom '.($expected - $filled).' kolom';
                }
            }

            $kotobaFilled = $chapters->where('kategori', AssessmentCategory::KOTOBA->value)->count();
            if ($kotobaFilled < 50) {
                $missing[] = 'Kotoba '.(50 - $kotobaFilled).' bab';
            }

            $kanjiFilled = $chapters->where('kategori', AssessmentCategory::KANJI->value)->count();
            if ($kanjiFilled < 50) {
                $missing[] = 'Kanji '.(50 - $kanjiFilled).' bab';
            }

            if ($missing !== []) {
                $incomplete[] = [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'nama' => $student->nama,
                    'missing' => $missing,
                ];
            }
        }

        $percent = fn (int $filled, int $total): ?float => $total > 0 ? round($filled / $total * 100, 1) : null;

        return [
            'active_students' => $activeCount,
            'incomplete' => $incomplete,
            'categories' => [
                'shiken' => [
                    'label' => 'Shiken',
                    'filled' => $shikenFilled,
                    'total' => $shikenTotal,
                    'percent' => $percent($shikenFilled, $shikenTotal),
                    'average' => $this->examAverageForClass($class, AssessmentCategory::SHIKEN),
                    'config' => $shikenActive->count().' Shiken',
                ],
                'ujikom' => [
                    'label' => 'Ujikom',
                    'filled' => $ujikomFilled,
                    'total' => $ujikomTotal,
                    'percent' => $percent($ujikomFilled, $ujikomTotal),
                    'average' => $this->examAverageForClass($class, AssessmentCategory::UJIKOM),
                    'config' => 'Ujikom 1 & 2',
                ],
                'kotoba' => [
                    'label' => 'Kotoba',
                    'filled' => (int) ($chapterCounts['kotoba'] ?? 0),
                    'total' => $activeCount * 50,
                    'percent' => $percent((int) ($chapterCounts['kotoba'] ?? 0), $activeCount * 50),
                    'average' => $grade->classChapterAverage($class->id, AssessmentCategory::KOTOBA),
                    'config' => '50 bab',
                ],
                'kanji' => [
                    'label' => 'Kanji',
                    'filled' => (int) ($chapterCounts['kanji'] ?? 0),
                    'total' => $activeCount * 50,
                    'percent' => $percent((int) ($chapterCounts['kanji'] ?? 0), $activeCount * 50),
                    'average' => $grade->classChapterAverage($class->id, AssessmentCategory::KANJI),
                    'config' => '50 bab',
                ],
            ],
        ];
    }

    private function examAverageForClass(SchoolClass $class, AssessmentCategory $category): ?float
    {
        $values = ExamScore::query()
            ->join('students', 'students.id', '=', 'exam_scores.student_id')
            ->join('exam_types', 'exam_types.id', '=', 'exam_scores.exam_type_id')
            ->where('students.kelas_id', $class->id)
            ->where('students.status', StudentStatus::AKTIF->value)
            ->where('exam_types.kelas_id', $class->id)
            ->where('exam_types.kategori', $category->value)
            ->whereNotNull('exam_scores.nilai')
            ->pluck('exam_scores.nilai')
            ->all();

        return $this->average($values);
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function average(array $values): ?float
    {
        $filled = array_values(array_filter($values, fn ($value) => $value !== null && $value !== ''));

        if ($filled === []) {
            return null;
        }

        return round(array_sum($filled) / count($filled), 2);
    }

    /**
     * @param  Collection<int, SchoolClass>  $classes
     */
    private function resolveClass(Request $request, $classes): ?SchoolClass
    {
        $kelasId = (string) $request->input('kelas_id', '');

        if ($kelasId !== '') {
            return $classes->firstWhere('id', (int) $kelasId);
        }

        $last = (int) session('academic_last_class_id', 0);
        if ($last && ($found = $classes->firstWhere('id', $last))) {
            return $found;
        }

        return $classes->first(fn (SchoolClass $class) => $class->status !== ClassStatus::SELESAI)
            ?? $classes->first();
    }

    /**
     * Riwayat perubahan satu sel nilai.
     */
    public function history(Request $request): JsonResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'jenis' => ['required', 'in:exam,chapter'],
            'exam_type_id' => ['nullable', 'integer', 'exists:exam_types,id'],
            'percobaan' => ['nullable', 'integer', 'between:0,2'],
            'kategori' => ['nullable', 'in:kotoba,kanji'],
            'bab' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $query = GradeChangeLog::query()
            ->with('changedBy')
            ->where('student_id', $data['student_id']);

        if ($data['jenis'] === 'exam') {
            $query->where('tabel', 'exam_scores')
                ->where('exam_type_id', $data['exam_type_id'] ?? null)
                ->where('percobaan', $data['percobaan'] ?? 0);
        } else {
            $query->where('tabel', 'chapter_scores')
                ->where('kategori', $data['kategori'] ?? null)
                ->where('bab', $data['bab'] ?? null);
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->limit(50)->get()->map(function (GradeChangeLog $log): array {
            return [
                'id' => $log->id,
                'aksi' => $log->aksi,
                'waktu' => $log->created_at?->toIso8601String(),
                'waktu_label' => $log->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i:s'),
                'pengguna' => $log->changedBy?->nama ?? 'Sistem',
                'nilai_lama' => $log->nilai_lama !== null ? (float) $log->nilai_lama : null,
                'nilai_baru' => $log->nilai_baru !== null ? (float) $log->nilai_baru : null,
                'konteks' => $log->konteks,
            ];
        })->values()->all();

        return response()->json(['logs' => $logs]);
    }
}
