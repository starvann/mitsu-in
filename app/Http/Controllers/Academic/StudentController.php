<?php

namespace App\Http\Controllers\Academic;

use App\Enums\Gender;
use App\Enums\StudentPresence;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\JobAchievement;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('staff');

        $keyword = trim((string) $request->query('q', ''));
        $urutan = (string) $request->query('urutan', 'nama');
        $kolom = $request->query('kolom') === 'nonaktif' ? 'nonaktif' : 'aktif';
        $terhapus = $request->boolean('terhapus');

        $students = Student::with(['schoolClass', 'user', 'job', 'jft'])
            ->when($terhapus, fn ($query) => $query->onlyTrashed())
            ->when(! $terhapus && $kolom === 'aktif', fn ($query) => $query->where('status', StudentStatus::AKTIF->value))
            ->when(! $terhapus && $kolom === 'nonaktif', fn ($query) => $query->where('status', '!=', StudentStatus::AKTIF->value))
            ->cari($keyword)
            ->when($request->input('kelas_id') === 'none', fn ($query) => $query->whereNull('kelas_id'))
            ->when($request->filled('kelas_id') && $request->input('kelas_id') !== 'none', fn ($query) => $query->where('kelas_id', $request->input('kelas_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('status_keberadaan'), fn ($query) => $query->where('status_keberadaan', $request->input('status_keberadaan')))
            ->when($request->filled('angkatan'), fn ($query) => $query->where('angkatan', $request->input('angkatan')))
            ->when($request->filled('job'), fn ($query) => $query->whereHas('job', fn ($job) => $job->where('jenis_pekerjaan', $request->input('job'))))
            ->when($urutan === 'no-asc', fn ($query) => $query->orderByRaw('no_urut IS NULL')->orderBy('no_urut'))
            ->when($urutan === 'no-desc', fn ($query) => $query->orderByRaw('no_urut IS NULL')->orderByDesc('no_urut'))
            ->when($urutan === 'nis', fn ($query) => $query->orderBy('nis'))
            ->when(! in_array($urutan, ['no-asc', 'no-desc', 'nis'], true), fn ($query) => $query->orderBy('nama'))
            ->paginate(25)
            ->withQueryString();

        return view('academic.students.index', [
            'students' => $students,
            'classes' => SchoolClass::orderBy('nama')->get(),
            'keyword' => $keyword,
            'urutan' => $urutan,
            'kolom' => $kolom,
            'terhapus' => $terhapus,
            'activeCount' => Student::query()->where('status', StudentStatus::AKTIF->value)->count(),
            'nonActiveCount' => Student::query()->where('status', '!=', StudentStatus::AKTIF->value)->count(),
            'statuses' => StudentStatus::cases(),
            'presences' => StudentPresence::cases(),
            'angkatans' => Student::query()->whereNotNull('angkatan')->where('angkatan', '!=', '')->distinct()->orderBy('angkatan')->pluck('angkatan'),
            'jobs' => JobAchievement::query()->whereNotNull('jenis_pekerjaan')->where('jenis_pekerjaan', '!=', '')->distinct()->orderBy('jenis_pekerjaan')->pluck('jenis_pekerjaan'),
        ]);
    }

    public function show(Student $student, ReportService $report)
    {
        Gate::authorize('staff');

        $student->load(['schoolClass', 'user', 'job', 'jft']);
        $summary = $report->build($student, now()->startOfMonth());

        $availableAccounts = User::where('role', 'stdn')
            ->where('status', 'accepted')
            ->whereDoesntHave('studentProfile')
            ->orderBy('nama')
            ->get();

        return view('academic.students.show', compact('student', 'availableAccounts', 'summary'));
    }

    public function summary(Student $student, ReportService $report): JsonResponse
    {
        Gate::authorize('staff');

        $student->load([
            'schoolClass',
            'job',
            'jft',
            'violations' => fn ($query) => $query->orderByDesc('tanggal')->limit(6),
        ]);

        $summary = $report->build($student, now()->startOfMonth());

        return response()->json([
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'nama' => $student->nama,
                'kelas' => $student->namaKelas(),
                'status' => $student->status?->label(),
                'gender' => $student->jenis_kelamin?->label(),
                'ttl' => $student->ttl,
                'no_hp' => $student->no_hp,
                'alamat' => $student->alamat,
                'sekolah_asal' => $student->sekolah_asal,
                'status_keberadaan' => $student->status_keberadaan?->label(),
                'tanggal_masuk' => $student->tanggal_masuk?->format('d/m/Y'),
                'tanggal_lulus_job' => $student->tanggal_lulus_job?->format('d/m/Y'),
                'foto' => $student->dok_pas_foto,
                'inisial' => mb_strtoupper(mb_substr($student->nama, 0, 2)),
            ],
            'period' => $summary['period']?->label,
            'month' => $summary['month']->locale('id')->translatedFormat('F Y'),
            'scores' => [
                'ujikom' => $summary['ujikom'],
                'shiken' => $summary['shiken'],
                'kanji' => $summary['kanji'],
                'kotoba' => $summary['kotoba'],
            ],
            'attendance' => $summary['attendance'],
            'discipline' => $summary['discipline'],
            'jft' => [
                'poin' => $summary['jft']['poin'],
                'tanggal_ujian' => $summary['jft']['tanggal_ujian']?->format('d/m/Y'),
                'nomor_registrasi' => $summary['jft']['nomor_registrasi'],
                'kategori' => $summary['jft']['category']['label'] ?? null,
            ],
            'job' => [
                'status' => $student->job?->status?->label() ?? 'Belum Ikut',
                'so' => $student->job?->so,
                'jenis_pekerjaan' => $student->job?->jenis_pekerjaan,
                'penempatan' => $student->job?->penempatan,
                'nama_perusahaan' => $student->job?->nama_perusahaan,
                'tanggal_interview' => $student->job?->tanggal_interview?->format('d/m/Y'),
            ],
            'violations' => $student->violations->map(fn ($violation): array => [
                'tanggal' => $violation->tanggal?->format('d/m/Y'),
                'jenis' => $violation->jenis_pelanggaran,
                'poin' => $violation->poin,
                'tindakan' => $violation->tindakan,
                'status' => $violation->status_tindakan?->label(),
            ])->values()->all(),
            'documents' => collect([
                'Pas foto' => $student->dok_pas_foto,
                'KTP' => $student->dok_ktp,
                'Akta' => $student->dok_akta,
                'Ijazah' => $student->dok_ijazah,
                'Surat izin orang tua' => $student->dok_surat_izin_ortu,
                'MCU 1' => $student->dok_mcu1,
            ])->filter()->all(),
            'can_edit' => auth()->user()?->role === 'admn' && auth()->user()?->status === 'accepted',
        ]);
    }

    public function create()
    {
        Gate::authorize('admin');

        return view('academic.students.form', [
            'student' => new Student,
            'classes' => SchoolClass::orderBy('nama')->get(),
            'statuses' => StudentStatus::cases(),
            'presences' => StudentPresence::cases(),
            'genders' => Gender::cases(),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('admin');

        $data = $this->validated($request);

        Student::create($data);

        return redirect()->route('academic.students.index')->with('success', 'Siswa berhasil ditambahkan.');
    }

    public function edit(Student $student)
    {
        Gate::authorize('admin');

        return view('academic.students.form', [
            'student' => $student,
            'classes' => SchoolClass::orderBy('nama')->get(),
            'statuses' => StudentStatus::cases(),
            'presences' => StudentPresence::cases(),
            'genders' => Gender::cases(),
        ]);
    }

    public function update(Request $request, Student $student)
    {
        Gate::authorize('admin');

        $data = $this->validated($request, $student);
        $student->update($data);

        return redirect()->route('academic.students.show', $student)->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student)
    {
        Gate::authorize('admin');

        $student->delete();

        return redirect()->route('academic.students.index')->with('success', 'Siswa berhasil dihapus (dapat dipulihkan).');
    }

    public function restore(int $id)
    {
        Gate::authorize('admin');

        $student = Student::withTrashed()->findOrFail($id);
        $student->restore();

        return redirect()->route('academic.students.show', $student)->with('success', 'Siswa berhasil dipulihkan.');
    }

    public function linkAccount(Request $request, Student $student)
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::findOrFail($data['user_id']);

        if ($user->role !== 'stdn' || $user->status !== 'accepted') {
            return back()->withErrors(['user_id' => 'Akun harus berperan siswa dan sudah diterima.']);
        }

        $linked = Student::withTrashed()->where('user_id', $user->id)->where('id', '!=', $student->id)->exists();

        if ($linked) {
            return back()->withErrors(['user_id' => 'Akun tersebut sudah tertaut ke siswa lain.']);
        }

        $student->update(['user_id' => $user->id]);

        return back()->with('success', 'Akun berhasil ditautkan.');
    }

    public function unlinkAccount(Student $student)
    {
        Gate::authorize('admin');

        $student->update(['user_id' => null]);

        return back()->with('success', 'Tautan akun berhasil dilepas.');
    }

    private function validated(Request $request, ?Student $student = null): array
    {
        $data = $request->validate([
            'nis' => [
                'required', 'string', 'max:40',
                Rule::unique('students', 'nis')->ignore($student?->id),
            ],
            'nama' => ['required', 'string', 'max:200'],
            'jenis_kelamin' => ['required', Rule::in(array_column(Gender::cases(), 'value'))],
            'ttl' => ['nullable', 'string', 'max:200'],
            'alamat' => ['nullable', 'string'],
            'sekolah_asal' => ['nullable', 'string', 'max:200'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'kelas_id' => ['nullable', 'integer', 'exists:classes,id'],
            'tanggal_masuk' => ['nullable', 'date'],
            'tanggal_lulus_job' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_column(StudentStatus::cases(), 'value'))],
            'status_keberadaan' => ['nullable', Rule::in(array_column(StudentPresence::cases(), 'value'))],
            'dok_pas_foto' => ['nullable', 'string'],
            'dok_ktp' => ['nullable', 'string'],
            'dok_akta' => ['nullable', 'string'],
            'dok_ijazah' => ['nullable', 'string'],
            'dok_surat_izin_ortu' => ['nullable', 'string'],
            'dok_mcu1' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
        ]);

        $data['kelas_id'] = $data['kelas_id'] ?? null;

        return $data;
    }
}
