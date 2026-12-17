<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\LegacyMigrationRequest;
use App\LegacyMigrationService;
use App\Models\LegacyMigration;
use App\Services\Academic\LegacyMigrationSettingsService;
use App\Services\Academic\StudentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class LegacyMigrationController extends Controller
{
    public function form(LegacyMigrationSettingsService $settings): mixed
    {
        Gate::authorize('admin');

        $migrations = LegacyMigration::query()
            ->with('user')
            ->latest('completed_at')
            ->limit(10)
            ->get();

        return view('academic.students.migration', [
            'migrations' => $migrations,
            'allowReimport' => $settings->allowsReimport(),
            'hasMigration' => $migrations->isNotEmpty(),
        ]);
    }

    public function store(LegacyMigrationRequest $request, LegacyMigrationService $service, StudentImportService $importer): RedirectResponse
    {
        Gate::authorize('admin');

        try {
            $service->migrate($request->file('file'), hash_file('sha256', $request->file('file')->getRealPath()), $importer);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        return redirect()->route('academic.students.index')->with('success', 'Migrasi Sispensi selesai.');
    }
}
