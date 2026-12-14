<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Services\BrandingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BrandingController extends Controller
{
    public function edit(BrandingService $branding)
    {
        Gate::authorize('admin');

        return view('academic.settings.branding', [
            'branding' => $branding->shared(),
        ]);
    }

    public function update(Request $request, BrandingService $branding): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:80'],
            'app_subname' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $current = $branding->settings();
        $logoPath = $current['logo_path'];

        if ($request->hasFile('logo')) {
            $branding->deleteLogo($logoPath);
            $logoPath = $request->file('logo')->store('branding', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $branding->deleteLogo($logoPath);
            $logoPath = null;
        }

        $branding->update([
            'app_name' => $data['app_name'],
            'app_subname' => $data['app_subname'] ?? '',
            'logo_path' => $logoPath,
        ]);

        return back()->with('success', 'Branding berhasil diperbarui.');
    }

    public function reset(BrandingService $branding): RedirectResponse
    {
        Gate::authorize('admin');

        $branding->reset();

        return back()->with('success', 'Branding dikembalikan ke bawaan.');
    }
}
