<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\LegacyMigrationRequest;
use App\LegacyMigrationService;
use App\Models\LegacyMigration;
use App\Services\Academic\StudentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class LegacyMigrationController extends Controller
{
    public function form(): mixed
    {
        Gate::authorize('admin');

        return view('academic.students.migration', [
            'migration' => LegacyMigration::query()->latest('completed_at')->first(),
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

        return redirect()->route('academic.students.index')->with('success', 'Migrasi Sispensi selesai dan dikunci.');
    }
}
