<?php

namespace App\Http\Controllers\Academic;

use App\Enums\JobStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Violation;
use App\Services\Academic\AttendanceRecapService;
use App\Services\Academic\DisciplineService;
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
    ) {
        Gate::authorize('staff');

        $classes = SchoolClass::orderBy('nama')->get();
        $kelasId = (string) $request->query('kelas_id', '');
        $month = $this->monthFrom($request->input('bulan'));

        $students = Student::query()
            ->with(['schoolClass', 'jft', 'job'])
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
            'openPeriods' => AssessmentPeriod::where('status', 'berjalan')->count(),
            'attendancePercent' => $attendancePercent,
            'totalPoints' => $totalPoints,
            'jftPercent' => $jftPercent,
            'jftCount' => $jftRows->count(),
            'jobLolos' => $students->filter(fn (Student $student) => $student->job?->status === JobStatus::LOLOS_JOB)->count(),
            'classDistribution' => $this->distribution($students, fn (Student $student) => $student->namaKelas()),
            'statusDistribution' => $this->statusDistribution($students),
            'jftDistribution' => $this->jftDistribution($students, $jft),
            'jobDistribution' => $this->jobDistribution($students),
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

    private function monthFrom(?string $value): Carbon
    {
        if ($value && preg_match('/^\d{4}-\d{2}$/', $value)) {
            return Carbon::createFromFormat('Y-m', $value)->startOfMonth();
        }

        return now()->startOfMonth();
    }
}
