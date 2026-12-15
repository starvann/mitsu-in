<?php

namespace App\Http\Controllers\Academic;

use App\Enums\StudentStatus;
use App\Enums\ViolationStatus;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Services\Academic\DisciplineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ViolationController extends Controller
{
    public function index(Request $request, DisciplineService $discipline): View
    {
        Gate::authorize('staff');

        $keyword = trim((string) $request->query('q', ''));
        $kelasId = (string) $request->query('kelas_id', '');
        $status = (string) $request->query('status', '');
        $tab = $request->input('tab') === 'nonaktif' ? 'nonaktif' : 'aktif';

        $students = Student::query()
            ->with('schoolClass')
            ->when($tab === 'aktif', fn ($query) => $query->aktif())
            ->when($tab === 'nonaktif', fn ($query) => $query->where('status', '!=', StudentStatus::AKTIF->value))
            ->when($kelasId === 'none', fn ($query) => $query->whereNull('kelas_id'))
            ->when($kelasId !== '' && $kelasId !== 'none', fn ($query) => $query->where('kelas_id', (int) $kelasId))
            ->orderBy('nama')
            ->get();

        $studentIds = $students->pluck('id');

        $violations = Violation::query()
            ->with(['student.schoolClass', 'recordedBy'])
            ->whereIn('student_id', $studentIds)
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($inner) use ($keyword) {
                    $inner->where('jenis_pelanggaran', 'like', '%'.$keyword.'%')
                        ->orWhereHas('student', fn ($student) => $student->cari($keyword));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status_tindakan', $status))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $totals = Violation::query()
            ->whereIn('student_id', $studentIds)
            ->dihitung()
            ->selectRaw('student_id, SUM(poin) as total')
            ->groupBy('student_id')
            ->pluck('total', 'student_id');

        $students = $students
            ->filter(fn (Student $student) => (int) ($totals[$student->id] ?? 0) > 0)
            ->sortByDesc(fn (Student $student) => (int) $totals[$student->id])
            ->values();

        $violationTypes = ViolationType::orderBy('nama')->get();

        return view('academic.violations.index', [
            'classes' => SchoolClass::orderBy('nama')->get(),
            'kelasId' => $kelasId,
            'tab' => $tab,
            'keyword' => $keyword,
            'status' => $status,
            'statuses' => ViolationStatus::cases(),
            'violations' => $violations,
            'violationTypes' => $violationTypes,
            'activeViolationTypes' => $violationTypes->where('aktif', true)->values(),
            'students' => Student::query()
                ->aktif()
                ->when($kelasId === 'none', fn ($query) => $query->whereNull('kelas_id'))
                ->when($kelasId !== '' && $kelasId !== 'none', fn ($query) => $query->where('kelas_id', (int) $kelasId))
                ->orderBy('nama')
                ->get(),
            'disciplineStudents' => $students,
            'totals' => $totals,
            'discipline' => $discipline,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'violation_type_id' => [
                'required',
                'integer',
                Rule::exists('violation_types', 'id')->where(fn ($query) => $query->where('aktif', true)),
            ],
            'tanggal' => ['required', 'date'],
            'tindakan' => ['nullable', 'string', 'max:200'],
            'jangka_waktu' => ['nullable', 'string', 'max:60'],
            'status_tindakan' => ['required', Rule::in(array_column(ViolationStatus::cases(), 'value'))],
            'bukti_path' => ['nullable', 'string', 'max:2000'],
            'keterangan_bukti' => ['nullable', 'string', 'max:2000'],
        ]);

        $type = ViolationType::findOrFail($data['violation_type_id']);
        unset($data['violation_type_id']);

        $data['jenis_pelanggaran'] = $type->nama;
        $data['poin'] = $type->poin;
        $data['diinput_oleh'] = auth()->id();

        Violation::create($data);

        return back()->with('success', 'Pelanggaran berhasil dicatat.');
    }

    public function update(Request $request, Violation $violation): RedirectResponse
    {
        Gate::authorize('staff');

        $violation->update($this->validated($request));

        return back()->with('success', 'Pelanggaran berhasil diperbarui.');
    }

    public function destroy(Violation $violation): RedirectResponse
    {
        Gate::authorize('admin');

        $violation->delete();

        return back()->with('success', 'Pelanggaran berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'tanggal' => ['required', 'date'],
            'jenis_pelanggaran' => ['required', 'string', 'max:200'],
            'poin' => ['required', 'integer', 'min:0', 'max:1000'],
            'tindakan' => ['nullable', 'string', 'max:200'],
            'jangka_waktu' => ['nullable', 'string', 'max:60'],
            'status_tindakan' => ['required', Rule::in(array_column(ViolationStatus::cases(), 'value'))],
            'bukti_path' => ['nullable', 'string', 'max:2000'],
            'keterangan_bukti' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
