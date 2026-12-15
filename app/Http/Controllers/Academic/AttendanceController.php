<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AttendanceStatus;
use App\Enums\StudentStatus;
use App\Enums\ViolationStatus;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\ViolationType;
use App\Services\Academic\AttendanceAuditService;
use App\Services\Academic\AttendanceRecapService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('staff');

        $date = $request->filled('tanggal')
            ? Carbon::parse($request->input('tanggal'))
            : today();

        $classes = SchoolClass::orderBy('nama')->get();
        $kelasId = $this->resolveClassId($request, $classes);
        $tab = $this->resolveStatusTab($request);
        $keyword = trim((string) $request->query('q', ''));

        $students = $this->studentsQuery($kelasId, $tab, $keyword)
            ->orderBy('nama')
            ->get();

        $attendances = StudentAttendance::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->whereDate('tanggal', $date->toDateString())
            ->get()
            ->keyBy('student_id');

        return view('academic.attendances.index', [
            'date' => $date,
            'classes' => $classes,
            'kelasId' => $kelasId,
            'tab' => $tab,
            'keyword' => $keyword,
            'students' => $students,
            'attendances' => $attendances,
            'statuses' => AttendanceStatus::cases(),
            'violationTypes' => $this->activeViolationTypes(),
            'violationStatuses' => ViolationStatus::cases(),
        ]);
    }

    public function upsert(Request $request, AttendanceAuditService $audit): RedirectResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'tanggal' => ['required', 'date'],
            'status' => ['required', Rule::in(array_column(AttendanceStatus::cases(), 'value'))],
            'catatan' => ['nullable', 'string', 'max:384'],
        ]);

        $existing = StudentAttendance::query()
            ->where('student_id', $data['student_id'])
            ->whereDate('tanggal', $data['tanggal'])
            ->first();

        StudentAttendance::updateOrCreate(
            [
                'student_id' => $data['student_id'],
                'tanggal' => $data['tanggal'],
            ],
            [
                'status' => $data['status'],
                'sumber' => 'manual',
                'catatan' => $data['catatan'] ?? null,
                'dicatat_oleh' => auth()->id(),
            ],
        );

        $audit->log(
            Student::find($data['student_id']),
            'harian',
            Carbon::parse($data['tanggal']),
            null,
            $existing?->status?->value,
            $data['status'],
            'Upsert harian oleh staf',
            auth()->id(),
        );

        return back()->with('success', 'Presensi harian berhasil disimpan.');
    }

    public function destroy(StudentAttendance $attendance, AttendanceAuditService $audit): RedirectResponse
    {
        Gate::authorize('admin');

        $audit->log(
            $attendance->student,
            'harian',
            $attendance->tanggal,
            null,
            $attendance->status?->value,
            null,
            'Hapus presensi harian',
            auth()->id(),
        );

        $attendance->delete();

        return back()->with('success', 'Catatan presensi berhasil dihapus.');
    }

    public function monthly(Request $request, AttendanceRecapService $recap): View
    {
        Gate::authorize('staff');

        $month = $recap->monthFrom($request->input('bulan'));
        $classes = SchoolClass::orderBy('nama')->get();
        $kelasId = $this->resolveClassId($request, $classes);
        $tab = $this->resolveStatusTab($request);
        $keyword = trim((string) $request->query('q', ''));

        $students = $this->studentsQuery($kelasId, $tab, $keyword)
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        $recaps = $recap->resolveMany($students->getCollection(), $month);

        return view('academic.attendances.monthly', [
            'month' => $month,
            'classes' => $classes,
            'kelasId' => $kelasId,
            'tab' => $tab,
            'keyword' => $keyword,
            'students' => $students,
            'recaps' => $recaps,
            'violationTypes' => $this->activeViolationTypes(),
            'violationStatuses' => ViolationStatus::cases(),
        ]);
    }

    public function saveMonthly(Request $request, AttendanceRecapService $recap, AttendanceAuditService $audit): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $this->validateMonthly($request);

        $sum = $data['hadir'] + $data['sakit'] + $data['izin'] + $data['darurat'] + $data['alpha'];

        if ($sum > $data['total_hari']) {
            throw ValidationException::withMessages([
                'total_hari' => 'Jumlah hadir, sakit, izin, darurat, dan alpha tidak boleh melebihi total hari.',
            ]);
        }

        $student = Student::findOrFail($data['student_id']);
        $month = $recap->monthFrom($data['bulan']);

        $recap->saveManual($student, $month, $data, auth()->id());

        $audit->log(
            $student,
            'bulanan',
            null,
            $month,
            null,
            "hadir={$data['hadir']}, sakit={$data['sakit']}, izin={$data['izin']}, darurat={$data['darurat']}, alpha={$data['alpha']}",
            'Ubah rekap manual',
            auth()->id(),
        );

        return back()->with('success', 'Rekap bulanan disimpan sebagai manual.');
    }

    public function snapshot(Request $request, AttendanceRecapService $recap, AttendanceAuditService $audit): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $month = $recap->monthFrom($data['bulan']);

        $recap->snapshot($student, $month, auth()->id());

        $audit->log($student, 'mode', null, $month, 'otomatis', 'manual', 'Jadikan manual', auth()->id());

        return back()->with('success', 'Rekap otomatis disalin menjadi manual.');
    }

    public function restore(Request $request, AttendanceRecapService $recap, AttendanceAuditService $audit): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $month = $recap->monthFrom($data['bulan']);

        $recap->restoreAuto($student, $month);

        $audit->log($student, 'mode', null, $month, 'manual', 'otomatis', 'Kembalikan otomatis', auth()->id());

        return back()->with('success', 'Rekap manual dihapus. Rekap otomatis dipakai kembali.');
    }

    public function bulkManual(Request $request, AttendanceRecapService $recap, AttendanceAuditService $audit): RedirectResponse
    {
        Gate::authorize('admin');

        return $this->bulkMode($request, $recap, $audit, 'manual');
    }

    public function bulkAuto(Request $request, AttendanceRecapService $recap, AttendanceAuditService $audit): RedirectResponse
    {
        Gate::authorize('admin');

        return $this->bulkMode($request, $recap, $audit, 'otomatis');
    }

    /**
     * Terapkan mode rekap (manual/otomatis) ke seluruh siswa pada filter aktif.
     */
    private function bulkMode(Request $request, AttendanceRecapService $recap, AttendanceAuditService $audit, string $mode): RedirectResponse
    {
        $data = $request->validate([
            'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'kelas_id' => ['nullable', 'string'],
            'tab' => ['nullable', 'string'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $month = $recap->monthFrom($data['bulan']);
        $classes = SchoolClass::orderBy('nama')->get();
        $kelasId = $this->resolveClassId($request, $classes);
        $tab = $this->resolveStatusTab($request);
        $keyword = trim((string) ($data['q'] ?? ''));

        $count = 0;

        $this->studentsQuery($kelasId, $tab, $keyword)
            ->chunkById(200, function (Collection $students) use ($recap, $audit, $month, $mode, &$count): void {
                foreach ($students as $student) {
                    if ($mode === 'manual') {
                        $recap->snapshot($student, $month, auth()->id());
                        $audit->log($student, 'mode', null, $month, null, 'manual', 'Bulk jadikan manual', auth()->id());
                    } else {
                        $recap->restoreAuto($student, $month);
                        $audit->log($student, 'mode', null, $month, 'manual', 'otomatis', 'Bulk kembalikan otomatis', auth()->id());
                    }

                    $count++;
                }
            });

        $label = $mode === 'manual' ? 'manual' : 'otomatis';

        return back()->with('success', "Rekap {$count} siswa dijadikan {$label}.");
    }

    /**
     * @param  Collection<int, SchoolClass>  $classes
     */
    private function resolveClassId(Request $request, $classes): string
    {
        $kelasId = (string) $request->input('kelas_id', '');

        if ($kelasId === '') {
            return 'all';
        }

        if ($kelasId === 'all') {
            return 'all';
        }

        if ($kelasId !== 'none' && ! $classes->contains(fn (SchoolClass $class) => (string) $class->id === $kelasId)) {
            return 'none';
        }

        return $kelasId;
    }

    private function resolveStatusTab(Request $request): string
    {
        return $request->input('tab') === 'nonaktif' ? 'nonaktif' : 'aktif';
    }

    /**
     * @return Builder<Student>
     */
    private function studentsQuery(string $kelasId, string $tab, string $keyword = ''): Builder
    {
        return Student::query()
            ->cari($keyword)
            ->when($tab === 'aktif', fn ($query) => $query->where('status', StudentStatus::AKTIF->value))
            ->when($tab === 'nonaktif', fn ($query) => $query->where('status', '!=', StudentStatus::AKTIF->value))
            ->when($kelasId === 'none', fn ($query) => $query->whereNull('kelas_id'))
            ->when($kelasId !== 'none' && $kelasId !== 'all', fn ($query) => $query->where('kelas_id', (int) $kelasId));
    }

    /**
     * @return Collection<int, ViolationType>
     */
    private function activeViolationTypes(): Collection
    {
        return ViolationType::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function validateMonthly(Request $request): array
    {
        return $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'total_hari' => ['required', 'integer', 'min:0', 'max:31'],
            'hadir' => ['required', 'integer', 'min:0', 'max:31'],
            'sakit' => ['required', 'integer', 'min:0', 'max:31'],
            'izin' => ['required', 'integer', 'min:0', 'max:31'],
            'darurat' => ['required', 'integer', 'min:0', 'max:31'],
            'alpha' => ['required', 'integer', 'min:0', 'max:31'],
            'catatan' => ['nullable', 'string', 'max:384'],
        ]);
    }
}
