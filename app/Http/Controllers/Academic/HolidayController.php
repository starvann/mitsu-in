<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Services\Academic\AttendanceSettingsService;
use App\Services\Academic\HolidayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(Request $request, HolidayService $holidays, AttendanceSettingsService $settings): View
    {
        Gate::authorize('admin');

        $year = (int) $request->query('year', now()->year);

        return view('academic.settings.holidays', [
            'year' => $year,
            'years' => range(now()->year - 1, now()->year + 1),
            'holidays' => $holidays->forYear($year),
            'lastFetchedAt' => $holidays->lastFetchedAt(),
            'autoAlpha' => $settings->settings()['auto_alpha'],
        ]);
    }

    public function sync(Request $request, HolidayService $holidays): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
        ]);

        try {
            $result = $holidays->sync($data['year']);
        } catch (\Throwable $exception) {
            $holidays->logFailure($data['year'], $exception);

            return back()->withErrors(['sync' => "Gagal sinkronisasi hari libur: {$exception->getMessage()}"]);
        }

        return back()->with('success', "{$result['total']} hari libur tersinkron ({$result['created']} baru, {$result['updated']} diperbarui).");
    }
}
