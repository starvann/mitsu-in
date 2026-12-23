<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AssessmentCategory;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\Academic\AssessmentSettingService;
use App\Services\Academic\AttendanceSettingsService;
use App\Services\Academic\HolidayService;
use App\Services\Academic\LegacyMigrationSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(
        Request $request,
        HolidayService $holidays,
        AttendanceSettingsService $attendance,
        LegacyMigrationSettingsService $importSettings,
        AssessmentSettingService $assessmentSettings,
    ): View {
        Gate::authorize('superadmin');

        $year = (int) $request->query('year', now()->year);

        return view('academic.settings.index', [
            'year' => $year,
            'years' => range(now()->year - 1, now()->year + 1),
            'holidays' => $holidays->forYear($year),
            'lastFetchedAt' => $holidays->lastFetchedAt(),
            'autoAlpha' => $attendance->settings()['auto_alpha'],
            'importSettings' => $importSettings->settings(),
            'assessmentSettings' => $assessmentSettings->settings(),
            'assessmentCategories' => AssessmentCategory::cases(),
            'branches' => Branch::query()
                ->withCount(['students', 'userDetails'])
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function updateImport(Request $request, LegacyMigrationSettingsService $settings): RedirectResponse
    {
        Gate::authorize('superadmin');

        $request->validate([
            'allow_reimport' => ['nullable', 'boolean'],
        ]);

        $settings->updateAllowsReimport($request->boolean('allow_reimport'));

        return back()->with('success', 'Pengaturan impor Sispensi disimpan.');
    }
}
