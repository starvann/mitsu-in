<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\ViolationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ViolationTypeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $this->validated($request);
        $data['aktif'] = true;
        $data['dibuat_oleh'] = auth()->id();

        ViolationType::create($data);

        return back()->with('success', 'Jenis pelanggaran berhasil ditambahkan.');
    }

    public function update(Request $request, ViolationType $violationType): RedirectResponse
    {
        Gate::authorize('admin');

        $violationType->update($this->validated($request, $violationType));

        return back()->with('success', 'Jenis pelanggaran berhasil diperbarui. Catatan lama tetap memakai nama dan poin saat dicatat.');
    }

    public function toggle(ViolationType $violationType): RedirectResponse
    {
        Gate::authorize('admin');

        $violationType->update(['aktif' => ! $violationType->aktif]);

        return back()->with(
            'success',
            $violationType->nama.' berhasil '.($violationType->aktif ? 'diaktifkan.' : 'dinonaktifkan.')
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?ViolationType $violationType = null): array
    {
        $request->merge(['nama' => trim((string) $request->input('nama'))]);

        return $request->validate([
            'nama' => [
                'required',
                'string',
                'max:120',
                Rule::unique('violation_types', 'nama')->ignore($violationType?->id),
            ],
            'poin' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);
    }
}
