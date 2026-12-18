<?php

namespace App\Http\Controllers\Academic;

use App\Enums\StudentStatus;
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
        $classes = SchoolClass::chronological()->get();
        $kelasId = $this->resolveClassId($request, $classes);
        $tab = $request->input('tab') === 'nonaktif' ? 'nonaktif' : 'aktif';
        $keyword = trim((string) $request->query('q', ''));

        $students = Student::query()
            ->when($tab === 'aktif', fn ($query) => $query->aktif())
            ->when($tab === 'nonaktif', fn ($query) => $query->where('status', '!=', StudentStatus::AKTIF->value))
            ->cari($keyword)
            ->when($kelasId === 'none', fn ($query) => $query->whereNull('kelas_id'))
            ->when($kelasId !== 'none' && $kelasId !== 'all', fn ($query) => $query->where('kelas_id', (int) $kelasId))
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
            'tab' => $tab,
            'keyword' => $keyword,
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

    public function saveWeeks(Request $request): RedirectResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'weeks' => ['required', 'array'],
            'weeks.*.tanggal' => ['nullable', 'date'],
            'weeks.*.jarak_km' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            'weeks.*.waktu_menit' => ['nullable', 'numeric', 'gt:0', 'max:1440'],
            'weeks.*.catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $month = Carbon::createFromFormat('Y-m', $data['bulan'])->startOfMonth();

        foreach (range(1, 4) as $week) {
            $row = $data['weeks'][$week] ?? [];
            $filled = collect(['jarak_km', 'waktu_menit'])
                ->contains(fn (string $key): bool => filled($row[$key] ?? null));

            $key = ['student_id' => $data['student_id'], 'bulan' => $month->toDateString(), 'minggu' => $week];

            if (! $filled) {
                RunningSession::query()->where($key)->delete();

                continue;
            }

            if (blank($row['tanggal'] ?? null) || blank($row['jarak_km'] ?? null) || blank($row['waktu_menit'] ?? null)) {
                throw ValidationException::withMessages([
                    "weeks.$week" => 'Lengkapi tanggal, jarak, dan waktu untuk minggu ini.',
                ]);
            }

            $date = Carbon::parse($row['tanggal']);

            if (! $date->isSameMonth($month)) {
                throw ValidationException::withMessages([
                    "weeks.$week.tanggal" => 'Tanggal harus berada pada bulan penilaian yang dipilih.',
                ]);
            }

            RunningSession::updateOrCreate($key, [
                'tanggal' => $date->toDateString(),
                'jarak_km' => $row['jarak_km'],
                'waktu_menit' => $row['waktu_menit'],
                'catatan' => $row['catatan'] ?? null,
                'diinput_oleh' => auth()->id(),
            ]);
        }

        return back()->with('success', 'Catatan fisik lari berhasil disimpan.');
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
