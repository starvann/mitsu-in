<?php

namespace App\Http\Controllers\Academic;

use App\Enums\Gender;
use App\Enums\JobStatus;
use App\Enums\StudentPresence;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\JobAchievement;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('staff');

        $keyword = trim((string) $request->query('q', ''));
        $urutan = (string) $request->query('urutan', 'nama');
        $kolom = $request->query('kolom') === 'nonaktif' ? 'nonaktif' : 'aktif';
        $terhapus = $request->boolean('terhapus');

        $students = Student::with(['branch', 'schoolClass', 'user', 'job', 'jft'])
            ->when($terhapus, fn ($query) => $query->onlyTrashed())
            ->when(! $terhapus && $kolom === 'aktif', fn ($query) => $query->where('status', StudentStatus::AKTIF->value))
            ->when(! $terhapus && $kolom === 'nonaktif', fn ($query) => $query->where('status', '!=', StudentStatus::AKTIF->value))
            ->cari($keyword)
            ->when($request->input('kelas_id') === 'none', fn ($query) => $query->whereNull('kelas_id'))
            ->when($request->filled('kelas_id') && $request->input('kelas_id') !== 'none', fn ($query) => $query->where('kelas_id', $request->input('kelas_id')))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->input('branch_id')))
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

        $documentUrls = [];
        if (Gate::allows('admin')) {
            foreach ($students as $student) {
                $documentUrls[$student->id] = $this->documentUrls($student);
            }
        }

        return view('academic.students.index', [
            'students' => $students,
            'documentUrls' => $documentUrls,
            'classes' => SchoolClass::chronological()->get(),
            'branches' => Branch::query()->orderBy('nama')->get(),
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

        $student->load(['branch', 'schoolClass', 'user', 'job', 'jft', 'referrer']);
        $summary = $report->build($student, now()->startOfMonth());

        $availableAccounts = User::where('role', 'stdn')
            ->where('status', 'accepted')
            ->whereDoesntHave('studentProfile')
            ->orderBy('nama')
            ->get();

        return view('academic.students.show', [
            'student' => $student,
            'availableAccounts' => $availableAccounts,
            'referrers' => User::where('role', User::ROLE_REFERRER)->where('status', 'accepted')->orderBy('nama')->get(),
            'summary' => $summary,
            'documentUrls' => $this->documentUrls($student),
        ]);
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
        $isAdmin = Gate::allows('admin');

        return response()->json([
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'nama' => $student->nama,
                'kelas' => $student->namaKelas(),
                'branch' => $student->branch?->nama,
                'status' => $student->status?->label(),
                'gender' => $student->jenis_kelamin?->label(),
                'ttl' => $student->ttl,
                'no_hp' => $student->no_hp,
                'alamat' => $student->alamat,
                'sekolah_asal' => $student->sekolah_asal,
                'status_keberadaan' => $student->status_keberadaan?->label(),
                'tanggal_masuk' => $student->tanggal_masuk?->format('d/m/Y'),
                'tanggal_lulus_job' => $student->tanggal_lulus_job?->format('d/m/Y'),
                'foto' => $isAdmin ? ($this->documentUrls($student)['dok_pas_foto'] ?? null) : null,
                'inisial' => mb_strtoupper(mb_substr($student->nama, 0, 2)),
            ],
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
            'documents' => $isAdmin ? array_filter($this->documentUrls($student)) : [],
            'can_edit' => $isAdmin,
        ]);
    }

    public function create()
    {
        Gate::authorize('admin');

        return view('academic.students.form', [
            'student' => new Student,
            'classes' => SchoolClass::chronological()->get(),
            'branches' => Branch::query()->orderBy('nama')->get(),
            'statuses' => StudentStatus::cases(),
            'presences' => StudentPresence::cases(),
            'genders' => Gender::cases(),
            'documentLabels' => Student::DOCUMENT_FIELDS,
            'documentUrls' => [],
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('admin');

        $data = $this->validated($request);

        $student = Student::create(collect($data)->except($this->documentFields())->all());
        $this->storeDocuments($request, $student);

        return redirect()->route('academic.students.index')->with('success', 'Siswa berhasil ditambahkan.');
    }

    public function edit(Student $student)
    {
        Gate::authorize('admin');

        return view('academic.students.form', [
            'student' => $student,
            'classes' => SchoolClass::chronological()->get(),
            'branches' => Branch::query()->orderBy('nama')->get(),
            'statuses' => StudentStatus::cases(),
            'presences' => StudentPresence::cases(),
            'genders' => Gender::cases(),
            'documentLabels' => Student::DOCUMENT_FIELDS,
            'documentUrls' => $this->documentUrls($student),
        ]);
    }

    public function update(Request $request, Student $student)
    {
        Gate::authorize('admin');

        $data = $this->validated($request, $student);
        $student->update(collect($data)->except($this->documentFields())->all());
        $this->storeDocuments($request, $student);

        return redirect()->route('academic.students.show', $student)->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student)
    {
        Gate::authorize('admin');

        if ($this->hasHistory($student)) {
            return back()->withErrors([
                'student' => 'Siswa memiliki riwayat akademik dan tidak dapat dihapus. Ubah status siswa menjadi nonaktif untuk mempertahankan riwayat.',
            ]);
        }

        $student->delete();

        return redirect()->route('academic.students.index')->with('success', 'Siswa berhasil dihapus (dapat dipulihkan).');
    }

    public function restore(int $id)
    {
        Gate::authorize('admin');

        $student = Student::withTrashed()
            ->withoutGlobalScope(Student::VISIBILITY_SCOPE)
            ->findOrFail($id);
        $student->restore();

        return redirect()->route('academic.students.show', $student)->with('success', 'Siswa berhasil dipulihkan.');
    }

    public function document(Student $student, string $field): StreamedResponse
    {
        Gate::authorize('student_documents');

        abort_unless(array_key_exists($field, Student::DOCUMENT_FIELDS), 404);

        $path = (string) ($student->{$field} ?? '');

        abort_if($path === '' || $student->hasLegacyDocumentUrl($field) || str_starts_with($path, 'data:'), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, basename($path));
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

        $linked = Student::withTrashed()
            ->withoutGlobalScope(Student::VISIBILITY_SCOPE)
            ->where('user_id', $user->id)
            ->where('id', '!=', $student->id)
            ->exists();

        if ($linked) {
            return back()->withErrors(['user_id' => 'Akun tersebut sudah tertaut ke siswa lain.']);
        }

        $student->update([
            'user_id' => $user->id,
            'branch_id' => $student->branch_id ?? $user->userDetail?->branch_id,
        ]);

        return back()->with('success', 'Akun berhasil ditautkan.');
    }

    public function unlinkAccount(Student $student)
    {
        Gate::authorize('admin');

        $student->update(['user_id' => null]);

        return back()->with('success', 'Tautan akun berhasil dilepas.');
    }

    public function createAccount(Request $request, Student $student)
    {
        Gate::authorize('superadmin');

        if ($student->user_id !== null || $student->user()->exists()) {
            return back()->withErrors(['account' => 'Siswa ini sudah memiliki akun.']);
        }

        $data = $request->validate([
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'tanggal_lahir' => ['required', Rule::date()->before(today()->subYears(16))],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        DB::transaction(function () use ($student, $data): void {
            $referrerCode = $student->referrer?->kode_ref_saya;
            $user = User::create([
                'nama' => $student->nama,
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'no_hp' => $student->no_hp,
                'tanggal_lahir' => $data['tanggal_lahir'],
                'gender' => $student->jenis_kelamin?->value === 'Perempuan' ? 'perempuan' : 'laki-laki',
                'role' => User::ROLE_STUDENT,
                'status' => 'accepted',
                'kode_ref' => $referrerCode,
            ]);
            $student->update(['user_id' => $user->id]);
        });

        return redirect()->route('academic.students.show', $student)->with('success', 'Akun siswa berhasil dibuat dan ditautkan.');
    }

    public function updateReferrer(Request $request, Student $student)
    {
        Gate::authorize('superadmin');

        $request->merge([
            'referrer_id' => $request->filled('referrer_id') ? $request->input('referrer_id') : null,
        ]);

        $data = $request->validate([
            'referrer_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query->where('role', User::ROLE_REFERRER)->where('status', 'accepted')
                ),
            ],
        ]);

        $student->update(['referrer_id' => $data['referrer_id'] ?? null]);

        return back()->with('success', 'Referrer siswa berhasil diperbarui.');
    }

    /**
     * @return array<int, string>
     */
    private function documentFields(): array
    {
        return array_keys(Student::DOCUMENT_FIELDS);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Student $student = null): array
    {
        $request->merge(['nis' => trim((string) $request->input('nis'))]);

        $rules = [
            'nis' => [
                'required',
                'string',
                'max:40',
                function (string $attribute, mixed $value, $fail) use ($student): void {
                    $exists = Student::withTrashed()
                        ->withoutGlobalScope(Student::VISIBILITY_SCOPE)
                        ->whereRaw('LOWER(TRIM(nis)) = ?', [mb_strtolower(trim((string) $value))])
                        ->when($student, fn ($query) => $query->where('id', '!=', $student->id))
                        ->exists();

                    if ($exists) {
                        $fail('NIS sudah digunakan (perbandingan tidak membedakan huruf besar/kecil).');
                    }
                },
            ],
            'nama' => ['required', 'string', 'max:200'],
            'jenis_kelamin' => ['required', Rule::in(array_column(Gender::cases(), 'value'))],
            'ttl' => ['nullable', 'string', 'max:200'],
            'alamat' => ['nullable', 'string'],
            'sekolah_asal' => ['nullable', 'string', 'max:200'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'kelas_id' => ['nullable', 'integer', 'exists:classes,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'tanggal_masuk' => ['nullable', 'date'],
            'tanggal_lulus_job' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_column(StudentStatus::cases(), 'value'))],
            'status_keberadaan' => ['nullable', Rule::in(array_column(StudentPresence::cases(), 'value'))],
            'catatan' => ['nullable', 'string'],
        ];

        foreach ($this->documentFields() as $field) {
            $rules[$field] = $request->hasFile($field)
                ? ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120']
                : ['nullable', 'string', 'max:2000'];
        }

        $data = $request->validate($rules);

        if (! Gate::allows('jobplacement')) {
            unset($data['tanggal_lulus_job']);
            $jobPassed = $student?->job?->status === JobStatus::LOLOS_JOB;

            if ($jobPassed) {
                $data['status'] = StudentStatus::LOLOS_JOB->value;
            } elseif (($data['status'] ?? null) === StudentStatus::LOLOS_JOB->value
                && $student?->status !== StudentStatus::LOLOS_JOB) {
                $data['status'] = $student?->status?->value ?? StudentStatus::AKTIF->value;
            }
        }

        if (($data['status'] ?? null) === StudentStatus::AKTIF->value && empty($data['kelas_id'])) {
            throw ValidationException::withMessages([
                'kelas_id' => 'Siswa aktif wajib memiliki kelas resmi. Pilih kelas terlebih dahulu.',
            ]);
        }

        $data['kelas_id'] = $data['kelas_id'] ?? null;

        foreach ($this->documentFields() as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = null;
            }
        }

        return $data;
    }

    private function storeDocuments(Request $request, Student $student): void
    {
        foreach ($this->documentFields() as $field) {
            if (! $request->hasFile($field)) {
                continue;
            }

            /** @var UploadedFile $file */
            $file = $request->file($field);
            $old = (string) ($student->{$field} ?? '');

            if ($old !== '' && $student->hasStoredDocument($field)) {
                Storage::disk('local')->delete($old);
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            $path = $file->storeAs(
                'student-documents/'.$student->id,
                $field.'-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.'.$extension,
                'local',
            );

            $student->forceFill([$field => $path])->save();
        }
    }

    /**
     * @return array<string, string|null>
     */
    private function documentUrls(Student $student): array
    {
        if (! Gate::allows('admin')) {
            return [];
        }

        $urls = [];

        foreach ($this->documentFields() as $field) {
            $value = (string) ($student->{$field} ?? '');

            if ($value === '') {
                $urls[$field] = null;

                continue;
            }

            if ($student->hasLegacyDocumentUrl($field)) {
                $urls[$field] = $value;

                continue;
            }

            if (! $student->hasStoredDocument($field)) {
                $urls[$field] = null;

                continue;
            }

            $urls[$field] = URL::temporarySignedRoute(
                'academic.students.document',
                now()->addMinutes(5),
                ['student' => $student->id, 'field' => $field],
            );
        }

        return $urls;
    }

    private function hasHistory(Student $student): bool
    {
        return $student->examScores()->exists()
            || $student->chapterScores()->exists()
            || $student->attendances()->exists()
            || $student->monthlyAttendances()->exists()
            || $student->violations()->exists()
            || $student->runningSessions()->exists()
            || $student->jft()->exists()
            || $student->job()->exists()
            || $student->gradeChangeLogs()->exists();
    }
}
