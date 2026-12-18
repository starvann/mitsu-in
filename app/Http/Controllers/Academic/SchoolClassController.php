<?php

namespace App\Http\Controllers\Academic;

use App\Enums\ClassStatus;
use App\Http\Controllers\Controller;
use App\Models\ClassStatusLog;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Services\Academic\AssessmentConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(): View
    {
        Gate::authorize('staff');

        $classes = SchoolClass::withCount('students')
            ->with(['ujikomTypes', 'shikenTypes', 'statusLogs.changedBy'])
            ->chronological()
            ->get();

        return view('academic.classes.index', [
            'classes' => $classes,
            'statuses' => ClassStatus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $this->validated($request);

        DB::transaction(function () use ($data): void {
            $class = SchoolClass::create($data + ['status' => ClassStatus::AKTIF->value]);
            $this->logStatus($class, null, ClassStatus::AKTIF->value, 'Kelas dibuat.');
        });

        return back()->with('success', 'Kelas berhasil dibuat beserta konfigurasi Ujikom 1 dan 2.');
    }

    public function update(Request $request, SchoolClass $class): RedirectResponse
    {
        Gate::authorize('admin');

        $class->update($this->validated($request, $class));

        return back()->with('success', 'Kelas berhasil diperbarui.');
    }

    public function updateStatus(Request $request, SchoolClass $class): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'status' => ['required', Rule::in(array_column(ClassStatus::cases(), 'value'))],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $class->status?->value ?? ClassStatus::AKTIF->value;
        $new = $data['status'];

        if ($old === $new) {
            return back()->with('success', 'Status kelas tidak berubah.');
        }

        DB::transaction(function () use ($class, $old, $new, $data): void {
            $class->update([
                'status' => $new,
                'tanggal_selesai' => $new === ClassStatus::SELESAI->value
                    ? ($class->tanggal_selesai ?? now()->toDateString())
                    : null,
            ]);

            $this->logStatus($class, $old, $new, $data['catatan'] ?? null);
        });

        return back()->with('success', $new === ClassStatus::SELESAI->value
            ? 'Kelas ditandai Selesai. Nilai hanya dapat dibaca oleh Sensei.'
            : 'Kelas dibuka kembali berstatus Aktif.');
    }

    public function copyConfig(Request $request, SchoolClass $class, AssessmentConfigService $config): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'source_class_id' => ['required', 'integer', 'exists:classes,id'],
            'parts' => ['required', 'array', 'min:1'],
            'parts.*' => [Rule::in(['ujikom', 'shiken'])],
        ]);

        $source = SchoolClass::findOrFail($data['source_class_id']);

        try {
            $config->copyConfig($source, $class, $data['parts']);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', 'Konfigurasi kelas berhasil disalin dari '.$source->nama.'.');
    }

    public function destroy(SchoolClass $class): RedirectResponse
    {
        Gate::authorize('admin');

        if ($class->students()->withTrashed()->exists()) {
            return back()->withErrors(['class' => 'Kelas masih memiliki siswa (termasuk arsip) dan tidak dapat dihapus.']);
        }

        if (ExamType::query()->where('kelas_id', $class->id)->whereHas('scores')->exists()) {
            return back()->withErrors(['class' => 'Kelas memiliki nilai ujian dan tidak dapat dihapus.']);
        }

        DB::transaction(function () use ($class): void {
            ExamType::query()->where('kelas_id', $class->id)->delete();
            $class->delete();
        });

        return back()->with('success', 'Kelas berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?SchoolClass $class = null): array
    {
        $nama = trim((string) $request->input('nama'));

        $request->merge(['nama' => $nama]);

        return $request->validate([
            'nama' => [
                'required',
                'string',
                'max:120',
                function (string $attribute, mixed $value, $fail) use ($class): void {
                    $exists = SchoolClass::query()
                        ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim((string) $value))])
                        ->when($class, fn ($query) => $query->where('id', '!=', $class->id))
                        ->exists();

                    if ($exists) {
                        $fail('Nama kelas sudah digunakan (perbandingan tidak membedakan huruf besar/kecil).');
                    }
                },
            ],
            'tanggal_mulai' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string'],
        ]);
    }

    private function logStatus(SchoolClass $class, ?string $old, string $new, ?string $note): void
    {
        ClassStatusLog::create([
            'class_id' => $class->id,
            'status_lama' => $old ?? $new,
            'status_baru' => $new,
            'catatan' => $note,
            'changed_by' => auth()->id(),
            'created_at' => now(),
        ]);
    }
}
