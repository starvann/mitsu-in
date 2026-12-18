<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Periode penilaian Rev 1.1 dibekukan menjadi arsip baca-saja.
 */
class AssessmentPeriodController extends Controller
{
    public function index(): View
    {
        Gate::authorize('staff');

        $periods = AssessmentPeriod::with('lockedBy')
            ->withCount(['archivedExamScores', 'archivedChapterScores'])
            ->orderByDesc('urutan')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('academic.periods.index', compact('periods'));
    }

    public function store(): RedirectResponse
    {
        return $this->frozen();
    }

    public function update(AssessmentPeriod $period): RedirectResponse
    {
        return $this->frozen();
    }

    public function destroy(AssessmentPeriod $period): RedirectResponse
    {
        return $this->frozen();
    }

    public function lock(AssessmentPeriod $period): RedirectResponse
    {
        return $this->frozen();
    }

    public function unlock(AssessmentPeriod $period): RedirectResponse
    {
        return $this->frozen();
    }

    private function frozen(): RedirectResponse
    {
        Gate::authorize('admin');

        return back()->withErrors([
            'period' => 'Periode penilaian telah dibekukan sebagai arsip baca-saja. Penilaian kini berbasis kelas (Aktif/Selesai).',
        ]);
    }
}
