<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Services\Academic\AssessmentConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExamTypeController extends Controller
{
    public function index(AssessmentConfigService $config): View
    {
        Gate::authorize('staff');

        $classes = SchoolClass::query()
            ->with([
                'ujikomTypes' => fn ($query) => $query->withCount('scores'),
                'shikenTypes' => fn ($query) => $query->withCount('scores'),
            ])
            ->chronological()
            ->get();

        foreach ($classes as $class) {
            $config->ensureUjikomForClass($class);
        }

        $classes->load([
            'ujikomTypes' => fn ($query) => $query->withCount('scores'),
            'shikenTypes' => fn ($query) => $query->withCount('scores'),
        ]);

        $examTypes = ExamType::with('schoolClass')
            ->withCount('scores')
            ->orderByDesc('kategori')
            ->orderBy('kelas_id')
            ->orderBy('urutan')
            ->orderBy('label')
            ->get();

        return view('academic.exam-types.index', [
            'classes' => $classes,
            'examTypes' => $examTypes,
        ]);
    }

    public function store(Request $request, AssessmentConfigService $config): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:classes,id'],
            'bab_awal' => ['nullable', 'integer', 'between:1,50'],
            'bab_akhir' => ['required', 'integer', 'between:1,50'],
            'label' => ['nullable', 'string', 'max:120'],
        ]);

        $class = SchoolClass::findOrFail($data['kelas_id']);

        try {
            $config->createShiken(
                $class,
                (int) $data['bab_akhir'],
                isset($data['bab_awal']) ? (int) $data['bab_awal'] : null,
                $data['label'] ?? null,
            );
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        return back()->with('success', 'Shiken berhasil ditambahkan pada kelas '.$class->nama.'.');
    }

    public function update(Request $request, ExamType $examType, AssessmentConfigService $config): RedirectResponse
    {
        Gate::authorize('admin');

        if ($examType->isUjikom()) {
            $data = $request->validate([
                'bab_awal' => ['nullable', 'integer', 'between:1,50'],
                'bab_akhir' => ['nullable', 'integer', 'between:1,50'],
                'label' => ['nullable', 'string', 'max:120'],
            ]);

            try {
                $config->updateUjikom(
                    $examType,
                    isset($data['bab_awal']) ? (int) $data['bab_awal'] : null,
                    isset($data['bab_akhir']) ? (int) $data['bab_akhir'] : null,
                    $data['label'] ?? null,
                );
            } catch (ValidationException $exception) {
                return back()->withInput()->withErrors($exception->errors());
            }

            return back()->with('success', 'Konfigurasi Ujikom berhasil diperbarui.');
        }

        $data = $request->validate([
            'bab_awal' => ['required', 'integer', 'between:1,50'],
            'bab_akhir' => ['required', 'integer', 'between:1,50'],
            'label' => ['nullable', 'string', 'max:120'],
            'confirm' => ['nullable', 'boolean'],
        ]);

        try {
            $config->updateShiken(
                $examType,
                (int) $data['bab_awal'],
                (int) $data['bab_akhir'],
                $data['label'] ?? null,
                $request->boolean('confirm'),
            );
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        return back()->with('success', 'Konfigurasi Shiken berhasil diperbarui.');
    }

    public function toggle(Request $request, ExamType $examType, AssessmentConfigService $config): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'aktif' => ['required', 'boolean'],
        ]);

        try {
            $config->toggleShiken($examType, (bool) $data['aktif']);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', 'Status Shiken berhasil diperbarui.');
    }

    public function destroy(ExamType $examType, AssessmentConfigService $config): RedirectResponse
    {
        Gate::authorize('admin');

        try {
            $config->deleteShiken($examType);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', 'Shiken berhasil dihapus.');
    }
}
