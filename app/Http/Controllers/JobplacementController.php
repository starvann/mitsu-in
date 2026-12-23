<?php

namespace App\Http\Controllers;

use App\Enums\JobStatus;
use App\Models\Student;
use App\Services\StudentJobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobplacementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('jobplacement');

        $keyword = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $students = Student::query()
            ->with(['job', 'user', 'branch', 'schoolClass'])
            ->when($keyword !== '', fn ($query) => $query->cari($keyword))
            ->when($status !== '', function ($query) use ($status) {
                $query->whereHas('job', fn ($job) => $job->where('status', $status));
            })
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        return view('users.dashboard.jobplacement.index', [
            'students' => $students,
            'keyword' => $keyword,
            'status' => $status,
            'statuses' => JobStatus::cases(),
        ]);
    }

    public function update(Request $request, Student $student, StudentJobService $jobs): RedirectResponse
    {
        Gate::authorize('jobplacement');

        $data = $request->validate([
            'status' => ['required', Rule::in(array_column(JobStatus::cases(), 'value'))],
            'tanggal_lulus_job' => ['nullable', 'date'],
        ]);

        $jobs->updateStudentJobWithDate($student, JobStatus::from($data['status']), $data['tanggal_lulus_job'] ?? null);

        return back()->with('success', 'Status dan tanggal lolos job siswa berhasil diperbarui.');
    }
}
