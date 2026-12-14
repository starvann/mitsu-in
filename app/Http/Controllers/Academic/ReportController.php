<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Academic\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function student(Request $request, Student $student, ReportService $report)
    {
        $this->authorizeStudent($student);

        $month = $this->monthFrom($request->input('bulan'));
        $period = $this->periodFrom($request->input('period_id'));

        return view('academic.reports.student', [
            'data' => $report->build($student, $month, $period),
            'periods' => AssessmentPeriod::orderByDesc('urutan')->orderByDesc('created_at')->orderByDesc('id')->get(),
            'month' => $month,
        ]);
    }

    public function self(ReportService $report)
    {
        $student = auth()->user()?->studentProfile;

        abort_if(! $student, 403, 'Akun Anda belum tertaut ke data siswa.');

        return redirect()->route('academic.reports.student', $student);
    }

    public function classRecap(Request $request, ReportService $report)
    {
        Gate::authorize('staff');

        $classes = SchoolClass::withCount('students')->orderBy('nama')->get();
        $class = $this->resolveClass($request, $classes);
        $month = $this->monthFrom($request->input('bulan'));
        $period = $this->periodFrom($request->input('period_id'));

        $students = $this->classStudents($class);

        return view('academic.reports.class', [
            'classes' => $classes,
            'class' => $class,
            'kelasId' => $class ? (string) $class->id : 'all',
            'students' => $students,
            'rows' => $report->classRows($students, $month, $period),
            'periods' => AssessmentPeriod::orderByDesc('urutan')->orderByDesc('created_at')->orderByDesc('id')->get(),
            'period' => $period,
            'month' => $month,
        ]);
    }

    public function exportClass(Request $request, ReportService $report): StreamedResponse
    {
        Gate::authorize('staff');

        $classes = SchoolClass::query()->orderBy('nama')->get();
        $class = $this->resolveClass($request, $classes);
        $month = $this->monthFrom($request->input('bulan'));
        $period = $this->periodFrom($request->input('period_id'));

        $students = $this->classStudents($class);

        $rows = $report->classRows($students, $month, $period);
        $filename = 'rekap-kelas-'.($class?->nama ?? 'semua').'-'.$month->format('Y-m').'.csv';
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename);

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'NIS', 'Nama', 'Kelas', 'Status', 'Ujikom', 'Shiken', 'Kanji', 'Kotoba',
                'Kehadiran (%)', 'Poin Pelanggaran', 'Disiplin', 'JFT', 'Kategori JFT', 'Status Job',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['nis'],
                    $row['nama'],
                    $row['kelas'],
                    $row['status'],
                    $this->number($row['ujikom']),
                    $this->number($row['shiken']),
                    $this->number($row['kanji']),
                    $this->number($row['kotoba']),
                    $row['kehadiran'],
                    $row['poin'],
                    $row['disiplin'],
                    $row['jft'],
                    $row['jft_kategori'],
                    $row['job'],
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function authorizeStudent(Student $student): void
    {
        $user = auth()->user();

        abort_if(! $user, 403);

        $isStaff = in_array($user->role, ['admn', 'sensei'], true) && $user->status === 'accepted';
        $isSelf = $user->role === 'stdn' && $student->user_id === $user->id;

        abort_unless($isStaff || $isSelf, 403);
    }

    private function monthFrom(?string $value): Carbon
    {
        if ($value && preg_match('/^\d{4}-\d{2}$/', $value)) {
            return Carbon::createFromFormat('Y-m', $value)->startOfMonth();
        }

        return now()->startOfMonth();
    }

    private function periodFrom(?string $value): ?AssessmentPeriod
    {
        if ($value) {
            return AssessmentPeriod::find((int) $value);
        }

        return AssessmentPeriod::orderByDesc('urutan')->orderByDesc('id')->first();
    }

    /**
     * @param  Collection<int, SchoolClass>  $classes
     */
    private function resolveClass(Request $request, $classes): ?SchoolClass
    {
        $kelasId = (string) $request->input('kelas_id', '');

        if ($kelasId === 'all') {
            return null;
        }

        if ($kelasId === '') {
            return $classes->first();
        }

        return $classes->firstWhere('id', (int) $kelasId);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Student>
     */
    private function classStudents(?SchoolClass $class)
    {
        return Student::query()
            ->with(['schoolClass', 'jft', 'job'])
            ->when($class, fn ($query) => $query->where('kelas_id', $class->id))
            ->orderBy('nama')
            ->get();
    }

    private function number(?float $value): string
    {
        return $value === null ? '' : number_format($value, 2, ',', '.');
    }
}
