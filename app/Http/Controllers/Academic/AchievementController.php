<?php

namespace App\Http\Controllers\Academic;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\JftAchievement;
use App\Models\JobAchievement;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Academic\JftService;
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

        $classes = SchoolClass::orderBy('nama')->get();
        $kelasId = $this->resolveClassId($request, $classes);

        $students = Student::query()
            ->with(['schoolClass', 'jft', 'job'])
            ->aktif()
            ->when($kelasId === 'none', fn ($query) => $query->whereNull('kelas_id'))
            ->when($kelasId !== 'none', fn ($query) => $query->where('kelas_id', (int) $kelasId))
            ->orderBy('nama')
            ->get();

        return view('academic.achievements.index', [
            'classes' => $classes,
            'kelasId' => $kelasId,
            'students' => $students,
            'jobStatuses' => JobStatus::cases(),
            'jftService' => $jft,
        ]);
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

    public function upsertJob(Request $request): RedirectResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'status' => ['required', Rule::in(array_column(JobStatus::cases(), 'value'))],
            'so' => ['nullable', 'string', 'max:120'],
            'jenis_pekerjaan' => ['nullable', 'string', 'max:120'],
            'penempatan' => ['nullable', 'string', 'max:120'],
            'nama_perusahaan' => ['nullable', 'string', 'max:160'],
            'tanggal_interview' => ['nullable', 'date'],
        ]);

        JobAchievement::updateOrCreate(
            ['student_id' => $data['student_id']],
            [
                'status' => $data['status'],
                'so' => $data['so'] ?? null,
                'jenis_pekerjaan' => $data['jenis_pekerjaan'] ?? null,
                'penempatan' => $data['penempatan'] ?? null,
                'nama_perusahaan' => $data['nama_perusahaan'] ?? null,
                'tanggal_interview' => $data['tanggal_interview'] ?? null,
            ],
        );

        return back()->with('success', 'Capaian job berhasil disimpan.');
    }

    /**
     * @param  Collection<int, SchoolClass>  $classes
     */
    private function resolveClassId(Request $request, $classes): string
    {
        $kelasId = (string) $request->input('kelas_id', '');

        if ($kelasId === '') {
            $first = $classes->first();
            $kelasId = $first ? (string) $first->id : 'none';
        }

        if ($kelasId !== 'none' && ! $classes->contains(fn (SchoolClass $class) => (string) $class->id === $kelasId)) {
            return 'none';
        }

        return $kelasId;
    }
}
