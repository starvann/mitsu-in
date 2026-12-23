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
        Gate::authorize('superadmin');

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

    public function dryRun(AttendanceSettingsService $settings, AutoAlphaService $autoAlpha): RedirectResponse
    {
        Gate::authorize('superadmin');

        $time = $settings->settings()['auto_alpha']['time'];
        $now = now();
        $due = $now->format('H:i') >= $time;

        $target = $due ? today() : today()->subDay();
        $label = $due ? "hari ini (jadwal {$time} sudah lewat)" : "kemarin (jadwal {$time} belum lewat)";

        $result = $autoAlpha->run($target, true);

        if (! $result['processed']) {
            return back()->withErrors(['auto_alpha' => "Tidak ada yang perlu diproses: {$label} bukan hari kerja."]);
        }

        return back()->with('success', "Dry-run {$label}: {$result['created']} calon baris alpha, {$result['skipped']} sudah punya catatan.");
    }
}
