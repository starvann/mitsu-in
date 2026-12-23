<?php

namespace App\Http\Controllers\Academic;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\JftAchievement;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Academic\JftService;
use App\Services\StudentJobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AchievementController extends Controller
{
    public function index(Request $request, JftService $jft): View
    {
        Gate::authorize('staff');

        $classes = SchoolClass::chronological()->get();
        $kelasId = $this->resolveClassId($request, $classes);
        $keyword = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $students = Student::query()
            ->with(['schoolClass', 'jft', 'job'])
            ->aktif()
            ->cari($keyword)
            ->when($kelasId === 'none', fn ($query) => $query->whereNull('kelas_id'))
            ->when($kelasId !== 'none' && $kelasId !== 'all', fn ($query) => $query->where('kelas_id', (int) $kelasId))
            ->when($status !== '', function ($query) use ($status) {
                $query->where(function ($inner) use ($status) {
                    $inner->whereHas('job', fn ($job) => $job->where('status', $status));

                    if ($status === JobStatus::BELUM_IKUT->value) {
                        $inner->orWhereDoesntHave('job');
                    }
                });
            })
            ->orderBy('nama')
            ->get();

        return view('academic.achievements.index', [
            'classes' => $classes,
            'kelasId' => $kelasId,
            'keyword' => $keyword,
            'status' => $status,
            'students' => $students,
            'jobStatuses' => JobStatus::cases(),
            'jftService' => $jft,
        ]);
    }

    public function save(Request $request, StudentJobService $jobs): RedirectResponse
    {
        Gate::authorize('staff');
        $canManageJob = Gate::allows('jobplacement');

        $rules = [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'poin' => ['required', 'integer', 'min:0', 'max:250'],
            'tanggal_ujian' => ['nullable', 'date'],
            'nomor_registrasi' => ['nullable', 'string', 'max:80'],
        ];
        if ($canManageJob) {
            $rules += [
                'status' => ['required', Rule::in(array_column(JobStatus::cases(), 'value'))],
                'so' => ['nullable', 'string', 'max:120'],
                'jenis_pekerjaan' => ['nullable', 'string', 'max:120'],
                'penempatan' => ['nullable', 'string', 'max:120'],
                'nama_perusahaan' => ['nullable', 'string', 'max:160'],
                'tanggal_interview' => ['nullable', 'date'],
            ];
        }
        $data = $request->validate($rules);

        $jft = JftAchievement::firstOrNew(['student_id' => $data['student_id']]);
        $jft->fill([
            'poin' => $data['poin'],
            'tanggal_ujian' => $data['tanggal_ujian'] ?? null,
            'nomor_registrasi' => $data['nomor_registrasi'] ?? null,
        ]);

        if (! $jft->exists || $jft->isDirty()) {
            $jft->save();
        }

        if ($canManageJob) {
            $student = Student::findOrFail($data['student_id']);
            $jobs->updateStudentJob($student, [
                'status' => $data['status'],
                'so' => $data['so'] ?? null,
                'jenis_pekerjaan' => $data['jenis_pekerjaan'] ?? null,
                'penempatan' => $data['penempatan'] ?? null,
                'nama_perusahaan' => $data['nama_perusahaan'] ?? null,
                'tanggal_interview' => $data['tanggal_interview'] ?? null,
            ]);
        }

        return back()->with('success', 'Perubahan capaian berhasil disimpan.');
    }

    public function upsertJft(Request $request): RedirectResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'poin' => ['required', 'integer', 'min:0', 'max:250'],
            'tanggal_ujian' => ['nullable', 'date'],
            'nomor_registrasi' => ['nullable', 'string', 'max:80'],
        ]);

        JftAchievement::updateOrCreate(
            ['student_id' => $data['student_id']],
            [
                'poin' => $data['poin'],
                'tanggal_ujian' => $data['tanggal_ujian'] ?? null,
                'nomor_registrasi' => $data['nomor_registrasi'] ?? null,
            ],
        );

        return back()->with('success', 'Capaian JFT berhasil disimpan.');
    }

    public function upsertJob(Request $request, StudentJobService $jobs): RedirectResponse
    {
        Gate::authorize('jobplacement');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'status' => ['required', Rule::in(array_column(JobStatus::cases(), 'value'))],
            'so' => ['nullable', 'string', 'max:120'],
            'jenis_pekerjaan' => ['nullable', 'string', 'max:120'],
            'penempatan' => ['nullable', 'string', 'max:120'],
            'nama_perusahaan' => ['nullable', 'string', 'max:160'],
            'tanggal_interview' => ['nullable', 'date'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $jobs->updateStudentJob($student, [
            'status' => $data['status'],
            'so' => $data['so'] ?? null,
            'jenis_pekerjaan' => $data['jenis_pekerjaan'] ?? null,
            'penempatan' => $data['penempatan'] ?? null,
            'nama_perusahaan' => $data['nama_perusahaan'] ?? null,
            'tanggal_interview' => $data['tanggal_interview'] ?? null,
        ]);

        return back()->with('success', 'Capaian job berhasil disimpan.');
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
}
