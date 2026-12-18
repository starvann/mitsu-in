<?php

namespace App\Http\Controllers\Academic;

use App\Enums\JobStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Violation;
use App\Services\Academic\AttendanceRecapService;
use App\Services\Academic\DisciplineService;
use App\Services\Academic\GradeService;
use App\Services\Academic\JftService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class AcademicDashboardController extends Controller
{
    public function index(
        Request $request,
        AttendanceRecapService $attendance,
        DisciplineService $discipline,
        JftService $jft,
        GradeService $grade,
    ) {
        Gate::authorize('staff');

        $classes = SchoolClass::orderBy('nama')->get();
        $kelasId = (string) $request->query('kelas_id', '');

        if ($kelasId === 'all') {
            $kelasId = '';
        }

        $month = $this->monthFrom($request->input('bulan'));

        $students = Student::query()
            ->with(['schoolClass', 'jft', 'job', 'examScores'])
            ->when($kelasId === 'none', fn ($query) => $query->whereNull('kelas_id'))
            ->when($kelasId !== '' && $kelasId !== 'none', fn ($query) => $query->where('kelas_id', (int) $kelasId))
            ->orderBy('nama')
            ->get();

        $studentIds = $students->pluck('id');
        $recaps = $attendance->resolveMany($students, $month);

        $attendancePercent = $this->attendancePercent($students, $recaps);
        $totalPoints = (int) Violation::query()
            ->whereIn('student_id', $studentIds)
            ->dihitung()
            ->sum('poin');

        $jftRows = $students->filter(fn (Student $student) => $student->jft?->poin !== null);
        $jftPercent = $jftRows->isEmpty()
            ? null
            : (int) round($jftRows->filter(fn (Student $student) => $student->jft->poin >= 200)->count() / $jftRows->count() * 100);

        return view('academic.dashboard', [
            'classes' => $classes,
            'kelasId' => $kelasId,
            'month' => $month,
            'totalStudents' => $students->count(),
            'totalClasses' => SchoolClass::count(),
            'activeStudents' => $students->filter(fn (Student $student) => $student->status === StudentStatus::AKTIF)->count(),
            'linkedAccounts' => $students->filter(fn (Student $student) => $student->user_id !== null)->count(),
            'assessmentSummaries' => $this->assessmentSummaries($classes, $kelasId, $grade),
            'attendancePercent' => $attendancePercent,
            'totalPoints' => $totalPoints,
            'jftPercent' => $jftPercent,
            'jftCount' => $jftRows->count(),
            'jftA2Count' => $jftRows->filter(fn (Student $student) => $student->jft->poin >= 200)->count(),
            'jobLolos' => $students->filter(fn (Student $student) => $student->status === StudentStatus::LOLOS_JOB
                || $student->job?->status === JobStatus::LOLOS_JOB)->count(),
            'drilldownStudents' => $students->map(function (Student $student) use ($jft): array {
                $category = $jft->category($student->jft?->poin);
                $registered = $student->tanggal_masuk ?? $student->created_at;

                return [
                    'id' => $student->id,
                    'nama' => $student->nama,
                    'nis' => $student->nis,
                    'kelas' => $student->namaKelas(),
                    'gender' => $student->jenis_kelamin?->label() ?? '—',
                    'status' => $student->status?->label() ?? '—',
                    'jft' => $student->jft?->poin,
                    'jftLevel' => $category['level'] ?? null,
                    'jftLabel' => $category['label'] ?? '—',
                    'jftClass' => $category['class'] ?? null,
                    'job' => $student->job?->jenis_pekerjaan,
                    'jobStatus' => $student->job?->status?->label(),
                    'so' => $student->job?->so,
                    'wa' => $student->no_hp,
                    'sekolah' => $student->sekolah_asal,
                    'rata2' => $student->examScores->isEmpty()
                        ? null
                        : round((float) $student->examScores->avg('nilai'), 1),
                    'regYm' => $registered?->format('Y-n'),
                    'regLabel' => $registered?->locale('id')->translatedFormat('F Y'),
                ];
            })->values()->all(),
            'classDistribution' => $this->distribution($students, fn (Student $student) => $student->namaKelas()),
            'statusDistribution' => $this->statusDistribution($students),
            'jftDistribution' => $this->jftDistribution($students, $jft),
            'jobDistribution' => $this->jobDistribution($students),
            'registrationTrend' => $this->registrationTrend($students, $month),
            'lolosJobBreakdown' => $this->lolosJobBreakdown($students),
            'attendanceTrend' => $this->attendanceTrend($students, $month, $attendance),
            'topViolations' => $this->topViolations($studentIds),
            'discipline' => $discipline,
            'recentStudents' => Student::with('schoolClass')->latest()->limit(8)->get(),
        ]);
    }

    /**
     * @param  Collection<int, Student>  $students
     * @param  array<int, array{total_hari:int,hadir:int,persen:int}>  $recaps
     */
    private function attendancePercent($students, array $recaps): ?int
    {
        $totalDays = 0;
        $present = 0;

        foreach ($students as $student) {
            $recap = $recaps[$student->id] ?? null;

            if (! $recap) {
                continue;
            }

            $totalDays += $recap['total_hari'];
            $present += $recap['hadir'];
        }

        if ($students->isEmpty() || $totalDays === 0) {
            return null;
        }

        return (int) round($present / $totalDays * 100);
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<string, int>
     */
    private function distribution($students, callable $key): array
    {
        return $students
            ->groupBy($key)
            ->map(fn (Collection $group) => $group->count())
            ->sortDesc()
            ->all();
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<string, int>
     */
    private function statusDistribution($students): array
    {
        $counts = $this->distribution($students, fn (Student $student) => $student->status?->label() ?? 'Tanpa status');

        foreach (StudentStatus::cases() as $status) {
            $counts[$status->label()] ??= 0;
        }

        return $counts;
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<string, int>
     */
    private function jftDistribution($students, JftService $jft): array
    {
        $counts = [];

        foreach ([null, 'Bawah A1', 'A1', 'A2.1', 'A2'] as $bucket) {
            $counts[$bucket ?? 'Belum ada data'] = 0;
        }

        foreach ($students as $student) {
            $category = $jft->category($student->jft?->poin);

            if (! $category) {
                continue;
            }

            $key = match ($category['level']) {
                'A2' => 'A2',
                'A2.1' => 'A2.1',
                'A1' => 'A1',
                default => 'Bawah A1',
            };

            $counts[$key]++;
        }

        return $counts;
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<string, int>
     */
    private function jobDistribution($students): array
    {
        $counts = [];

        foreach (JobStatus::cases() as $status) {
            $counts[$status->label()] = 0;
        }

        foreach ($students as $student) {
            $label = $student->job?->status?->label() ?? JobStatus::BELUM_IKUT->label();
            $counts[$label] = ($counts[$label] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array{year:int,years:array<int,int>,months:array<int,array{label:string,full:string,value:int}>,total:int}
     */
    private function registrationTrend($students, Carbon $month): array
    {
        $year = $month->year;
        $years = [];
        $monthValues = array_fill(1, 12, 0);

        foreach ($students as $student) {
            $date = $student->tanggal_masuk ?? $student->created_at;

            if (! $date) {
                continue;
            }

            $years[$date->year] = ($years[$date->year] ?? 0) + 1;

            if ($date->year === $year) {
                $monthValues[$date->month]++;
            }
        }

        $years[$year] ??= 0;
        ksort($years);

        $months = [];

        for ($i = 1; $i <= 12; $i++) {
            $target = Carbon::create($year, $i, 1);
            $months[] = [
                'label' => $target->locale('id')->translatedFormat('M'),
                'full' => $target->locale('id')->translatedFormat('F Y'),
                'ym' => $year.'-'.$i,
                'value' => $monthValues[$i],
            ];
        }

        return [
            'year' => $year,
            'years' => $years,
            'months' => $months,
            'total' => array_sum($monthValues),
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array{total:int,pekerjaan:array<string,int>,kelamin:array<string,int>,so:array<string,int>}
     */
    private function lolosJobBreakdown($students): array
    {
        $lolosJob = $students->filter(fn (Student $student) => $student->status === StudentStatus::LOLOS_JOB
            || $student->job?->status === JobStatus::LOLOS_JOB);

        $grouped = function (callable $key) use ($lolosJob): array {
            return $lolosJob
                ->groupBy($key)
                ->map(fn (Collection $group) => $group->count())
                ->sortDesc()
                ->all();
        };

        return [
            'total' => $lolosJob->count(),
            'pekerjaan' => $grouped(fn (Student $student) => $student->job?->jenis_pekerjaan ?: 'Belum diisi'),
            'kelamin' => $grouped(fn (Student $student) => $student->jenis_kelamin?->label() ?? 'Tidak diketahui'),
            'so' => $grouped(fn (Student $student) => $student->job?->so ?: 'Tanpa SO'),
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, array{label:string,value:?int}>
     */
    private function attendanceTrend($students, Carbon $month, AttendanceRecapService $attendance): array
    {
        $trend = [];

        for ($i = 5; $i >= 0; $i--) {
            $target = $month->copy()->subMonths($i)->startOfMonth();
            $recaps = $attendance->resolveMany($students, $target);
            $trend[] = [
                'label' => $target->locale('id')->translatedFormat('M Y'),
                'value' => $this->attendancePercent($students, $recaps),
            ];
        }

        return $trend;
    }

    /**
     * @param  Collection<int, int>  $studentIds
     * @return array<int, array{label:string,value:int}>
     */
    private function topViolations($studentIds): array
    {
        return Violation::query()
            ->whereIn('student_id', $studentIds)
            ->dihitung()
            ->selectRaw('jenis_pelanggaran, SUM(poin) as total')
            ->groupBy('jenis_pelanggaran')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn (Violation $violation) => [
                'label' => $violation->jenis_pelanggaran,
                'value' => (int) $violation->total,
            ])
            ->all();
    }

    /**
     * @param  Collection<int, SchoolClass>  $classes
     * @return array<int, array<string, mixed>>
     */
    private function assessmentSummaries($classes, string $kelasId, GradeService $grade): array
    {
        $classes = $classes->when(
            $kelasId !== '' && $kelasId !== 'none',
            fn ($items) => $items->where('id', (int) $kelasId)
        );

        $summaries = [];

        foreach ($classes as $class) {
            $studentIds = Student::query()->where('kelas_id', $class->id)->pluck('id');

            $activeCount = Student::query()
                ->where('kelas_id', $class->id)
                ->where('status', StudentStatus::AKTIF->value)
                ->count();

            $typeIds = ExamType::query()->where('kelas_id', $class->id)->pluck('id');
            $shikenTotal = ExamType::query()
                ->where('kelas_id', $class->id)
                ->where('kategori', 'shiken')
                ->where('aktif', true)
                ->count() * $activeCount;
            $ujikomTotal = ExamType::query()
                ->where('kelas_id', $class->id)
                ->where('kategori', 'ujikom')
                ->count() * 3 * $activeCount;

            $filled = ExamScore::query()
                ->join('students', 'students.id', '=', 'exam_scores.student_id')
                ->leftJoin('exam_types', 'exam_types.id', '=', 'exam_scores.exam_type_id')
                ->where('students.kelas_id', $class->id)
                ->where('students.status', StudentStatus::AKTIF->value)
                ->whereNotNull('exam_scores.nilai')
                ->selectRaw("SUM(CASE WHEN exam_types.kategori = 'shiken' AND exam_types.aktif = 1 AND exam_scores.percobaan = 0 THEN 1 ELSE 0 END) as shiken_filled")
                ->selectRaw("SUM(CASE WHEN exam_types.kategori = 'ujikom' THEN 1 ELSE 0 END) as ujikom_filled")
                ->first();

            $chapterFilled = ChapterScore::query()
                ->join('students', 'students.id', '=', 'chapter_scores.student_id')
                ->where('students.kelas_id', $class->id)
                ->where('students.status', StudentStatus::AKTIF->value)
                ->whereNotNull('chapter_scores.nilai')
                ->selectRaw('chapter_scores.kategori, COUNT(*) as total')
                ->groupBy('chapter_scores.kategori')
                ->pluck('total', 'kategori');

            $summaries[] = [
                'id' => $class->id,
                'nama' => $class->nama,
                'status' => $class->status?->label() ?? 'Aktif',
                'status_value' => $class->status?->value ?? 'aktif',
                'active_students' => $activeCount,
                'total_students' => $studentIds->count(),
                'shiken_filled' => (int) ($filled->shiken_filled ?? 0),
                'shiken_total' => $shikenTotal,
                'ujikom_filled' => (int) ($filled->ujikom_filled ?? 0),
                'ujikom_total' => $ujikomTotal,
                'kotoba_filled' => (int) ($chapterFilled['kotoba'] ?? 0),
                'kotoba_total' => $activeCount * 50,
                'kanji_filled' => (int) ($chapterFilled['kanji'] ?? 0),
                'kanji_total' => $activeCount * 50,
                'kotoba_avg' => $grade->classChapterAverage($class->id, \App\Enums\AssessmentCategory::KOTOBA),
                'kanji_avg' => $grade->classChapterAverage($class->id, \App\Enums\AssessmentCategory::KANJI),
                'shiken_count' => ExamType::query()
                    ->where('kelas_id', $class->id)
                    ->where('kategori', 'shiken')
                    ->count(),
            ];
        }

        return $summaries;
    }

    private function monthFrom(?string $value): Carbon
    {
        if ($value && preg_match('/^\d{4}-\d{2}$/', $value)) {
            return Carbon::createFromFormat('Y-m', $value)->startOfMonth();
        }

        return now()->startOfMonth();
    }
}
