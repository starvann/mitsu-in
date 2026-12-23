<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AssessmentCategory;
use App\Http\Controllers\Controller;
use App\Services\Academic\AssessmentSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AssessmentSettingController extends Controller
{
    public function update(Request $request, AssessmentSettingService $settings): RedirectResponse
    {
        Gate::authorize('superadmin');

        $rules = [
            'rumus' => ['nullable', 'string', 'max:500'],
        ];

        foreach (AssessmentCategory::cases() as $category) {
            $key = $category->value;
            $rules["nilai_maks.$key"] = ['nullable', 'numeric', 'min:0', 'max:9999'];
            $rules["ambang_lulus.$key"] = ['nullable', 'numeric', 'min:0', 'max:9999'];
        }

        $data = $request->validate($rules);

        foreach (AssessmentCategory::cases() as $category) {
            $key = $category->value;
            $max = $data['nilai_maks'][$key] ?? null;
            $threshold = $data['ambang_lulus'][$key] ?? null;

            if ($max !== null && $threshold !== null && (float) $threshold > (float) $max) {
                throw ValidationException::withMessages([
                    "ambang_lulus.$key" => 'Ambang tidak boleh melebihi nilai maksimum '.$category->label().'.',
                ]);
            }
        }

        $settings->update(
            $data['nilai_maks'] ?? [],
            $data['ambang_lulus'] ?? [],
            $data['rumus'] ?? null,
        );

        return back()->with('success', 'Pengaturan penilaian berhasil disimpan dan langsung berlaku.');
    }
}
