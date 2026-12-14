<?php

namespace App\Http\Controllers\Academic;

use App\Enums\PeriodStatus;
use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessmentPeriodController extends Controller
{
    public function index(): View
    {
        Gate::authorize('staff');

        $periods = AssessmentPeriod::with('lockedBy')
            ->withCount(['examScores', 'chapterScores'])
            ->orderByDesc('urutan')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('academic.periods.index', compact('periods'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $this->validated($request);

        AssessmentPeriod::create($data + [
            'status' => PeriodStatus::BERJALAN->value,
        ]);

        return back()->with('success', 'Periode penilaian berhasil dibuat.');
    }

    public function update(Request $request, AssessmentPeriod $period): RedirectResponse
    {
        Gate::authorize('admin');

        $period->update($this->validated($request, $period));

        return back()->with('success', 'Periode penilaian berhasil diperbarui.');
    }

    public function destroy(AssessmentPeriod $period): RedirectResponse
    {
        Gate::authorize('admin');

        if ($period->examScores()->exists() || $period->chapterScores()->exists()) {
            return back()->withErrors([
                'period' => 'Periode masih memiliki nilai. Kosongkan nilai terlebih dahulu.',
            ]);
        }

        $period->delete();

        return back()->with('success', 'Periode penilaian berhasil dihapus.');
    }

    public function lock(AssessmentPeriod $period): RedirectResponse
    {
        Gate::authorize('admin');

        $period->update([
            'status' => PeriodStatus::SELESAI->value,
            'locked_at' => now(),
            'locked_by' => auth()->id(),
        ]);

        return back()->with('success', 'Periode dikunci. Sensei hanya dapat membaca nilai.');
    }

    public function unlock(AssessmentPeriod $period): RedirectResponse
    {
        Gate::authorize('admin');

        $period->update([
            'status' => PeriodStatus::BERJALAN->value,
            'locked_at' => null,
            'locked_by' => null,
        ]);

        return back()->with('success', 'Periode dibuka kembali.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?AssessmentPeriod $period = null): array
    {
        $data = $request->validate([
            'label' => [
                'required',
                'string',
                'max:120',
                Rule::unique('assessment_periods', 'label')->ignore($period?->id),
            ],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string'],
        ]);

        $data['urutan'] = $request->integer('urutan');

        return $data;
    }
}
