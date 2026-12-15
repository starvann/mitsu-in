<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Services\Academic\AttendanceSettingsService;
use App\Services\Academic\AutoAlphaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceSettingsController extends Controller
{
    public function update(Request $request, AttendanceSettingsService $settings): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'time' => ['required', 'date_format:H:i'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:1,7'],
        ]);

        $settings->updateAutoAlpha([
            'enabled' => $request->boolean('enabled'),
            'time' => $data['time'],
            'days' => $data['days'],
        ]);

        return back()->with('success', 'Pengaturan auto-alpha disimpan.');
    }

    public function dryRun(AutoAlphaService $autoAlpha): RedirectResponse
    {
        Gate::authorize('admin');

        $result = $autoAlpha->run(today()->subDay(), true);

        if (! $result['processed']) {
            return back()->withErrors(['auto_alpha' => 'Kemarin bukan hari kerja, tidak ada yang perlu diproses.']);
        }

        return back()->with('success', "Dry-run kemarin: {$result['created']} calon baris alpha, {$result['skipped']} sudah punya catatan.");
    }
}
