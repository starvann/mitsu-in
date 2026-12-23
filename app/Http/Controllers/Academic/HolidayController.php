<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Services\Academic\HolidayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class HolidayController extends Controller
{
    public function sync(Request $request, HolidayService $holidays): RedirectResponse
    {
        Gate::authorize('superadmin');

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
