<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\ExamType;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExamTypeController extends Controller
{
    public function index(): View
    {
        Gate::authorize('staff');

        $examTypes = ExamType::with('schoolClass')
            ->withCount('scores')
            ->orderByDesc('kategori')
            ->orderBy('urutan')
            ->orderBy('label')
            ->get();

        return view('academic.exam-types.index', [
            'examTypes' => $examTypes,
            'classes' => SchoolClass::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $this->validated($request);
        $data['aktif'] = true;

        ExamType::create($data);

        return back()->with('success', 'Jenis ujian berhasil dibuat.');
    }

    public function update(Request $request, ExamType $examType): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $this->validated($request, $examType);
        $data['aktif'] = $request->boolean('aktif');

        if ($examType->scores()->exists()) {
            $changed = collect($data)
                ->except('aktif')
                ->contains(function ($value, string $key) use ($examType) {
                    return (string) $value !== (string) ($examType->getRawOriginal($key) ?? '');
                });

            if ($changed) {
                return back()->withErrors([
                    'exam_type' => 'Jenis ujian sudah memiliki nilai. Hanya status aktif yang dapat diubah.',
                ]);
            }

            $examType->update(['aktif' => $data['aktif']]);

            return back()->with('success', 'Status jenis ujian berhasil diperbarui.');
        }

        $examType->update($data);

        return back()->with('success', 'Jenis ujian berhasil diperbarui.');
    }

    public function toggle(Request $request, ExamType $examType): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'aktif' => ['required', 'boolean'],
        ]);

        $examType->update(['aktif' => (bool) $data['aktif']]);

        return back()->with('success', 'Status jenis ujian berhasil diperbarui.');
    }

    public function destroy(ExamType $examType): RedirectResponse
    {
        Gate::authorize('admin');

        if ($examType->scores()->exists()) {
            return back()->withErrors([
                'exam_type' => 'Jenis ujian sudah memiliki nilai dan tidak dapat dihapus. Nonaktifkan saja.',
            ]);
        }

        $examType->delete();

        return back()->with('success', 'Jenis ujian berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?ExamType $examType = null): array
    {
        $data = $request->validate([
            'kategori' => ['required', Rule::in(['ujikom', 'shiken'])],
            'kelas_id' => ['nullable', 'integer', 'exists:classes,id'],
            'kode' => [
                'required',
                'string',
                'max:60',
                Rule::unique('exam_types', 'kode')
                    ->where(fn ($query) => $query->where('kategori', $request->input('kategori')))
                    ->ignore($examType?->id),
            ],
            'label' => ['required', 'string', 'max:120'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'bab_awal' => ['nullable', 'integer', 'between:1,50'],
            'bab_akhir' => ['nullable', 'integer', 'between:1,50'],
            'max_remedial' => ['nullable', 'integer', 'between:0,2'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $data['urutan'] = $request->integer('urutan');

        if ($data['kategori'] === 'shiken') {
            if (empty($data['kelas_id'])) {
                throw ValidationException::withMessages([
                    'kelas_id' => 'Kelas wajib dipilih untuk Shiken.',
                ]);
            }

            if (! isset($data['bab_awal'], $data['bab_akhir'])) {
                throw ValidationException::withMessages([
                    'bab_awal' => 'Rentang bab wajib diisi untuk Shiken.',
                ]);
            }

            if ($data['bab_akhir'] < $data['bab_awal']) {
                throw ValidationException::withMessages([
                    'bab_akhir' => 'Bab akhir harus lebih besar atau sama dengan bab awal.',
                ]);
            }

            $data['max_remedial'] = 0;
        } else {
            $data['kelas_id'] = null;
            $data['max_remedial'] = $data['max_remedial'] ?? 2;
        }

        return $data;
    }
}
