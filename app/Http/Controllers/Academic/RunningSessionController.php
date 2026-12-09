<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\RunningSession;
use App\Models\SchoolClass;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RunningSessionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('staff');

        $month = $this->monthFrom($request->input('bulan'));
        $classes = SchoolClass::orderBy('nama')->get();
        $kelasId = $this->resolveClassId($request, $classes);

        $students = Student::query()
            ->aktif()
            ->when($kelasId === 'none', fn ($query) => $query->whereNull('kelas_id'))
            ->when($kelasId !== 'none', fn ($query) => $query->where('kelas_id', (int) $kelasId))
            ->orderBy('nama')
            ->get();

        $sessions = RunningSession::query()
            ->with(['student', 'recordedBy'])
            ->whereIn('student_id', $students->pluck('id'))
            ->whereDate('bulan', $month->toDateString())
            ->orderBy('minggu')
            ->orderBy('id')
            ->get();

        return view('academic.running.index', [
            'month' => $month,
            'classes' => $classes,
            'kelasId' => $kelasId,
            'students' => $students,
            'sessions' => $sessions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('staff');

        $data = $this->validated($request);
        $this->assertUniqueWeek($data);

        RunningSession::create($data + ['diinput_oleh' => auth()->id()]);

        return back()->with('success', 'Sesi lari berhasil disimpan.');
    }

    public function update(Request $request, RunningSession $running): RedirectResponse
    {
        Gate::authorize('staff');

        $data = $this->validated($request);
        $this->assertUniqueWeek($data, $running->id);

        $running->update($data);

        return back()->with('success', 'Sesi lari berhasil diperbarui.');
    }

    public function destroy(RunningSession $running): RedirectResponse
    {
        Gate::authorize('staff');

        $running->delete();

        return back()->with('success', 'Sesi lari berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'minggu' => ['required', 'integer', 'between:1,4'],
            'tanggal' => ['required', 'date'],
            'jarak_km' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'waktu_menit' => ['required', 'numeric', 'gt:0', 'max:1440'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertUniqueWeek(array $data, ?int $ignoreId = null): void
    {
        $month = Carbon::parse($data['tanggal'])->startOfMonth()->toDateString();

        $exists = RunningSession::query()
            ->where('student_id', $data['student_id'])
            ->whereDate('bulan', $month)
            ->where('minggu', $data['minggu'])
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'minggu' => 'Siswa ini sudah memiliki sesi lari pada minggu tersebut.',
            ]);
        }
    }

    private function monthFrom(?string $value): Carbon
    {
        if ($value && preg_match('/^\d{4}-\d{2}$/', $value)) {
            return Carbon::createFromFormat('Y-m', $value)->startOfMonth();
        }

        return now()->startOfMonth();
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
