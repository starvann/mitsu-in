<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Student;
use App\Models\UserDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BranchController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('superadmin');

        Branch::create(['nama' => $this->validatedName($request)]);

        return back()->with('success', 'Cabang berhasil ditambahkan.');
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        Gate::authorize('superadmin');

        $branch->update(['nama' => $this->validatedName($request, $branch)]);

        return back()->with('success', 'Cabang berhasil diperbarui.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        Gate::authorize('superadmin');

        if (Branch::query()->count() <= 1) {
            return back()->withErrors(['branch' => 'Minimal satu cabang harus tersedia.']);
        }

        $inUse = Student::withTrashed()->where('branch_id', $branch->id)->exists()
            || UserDetail::query()->where('branch_id', $branch->id)->exists();

        if ($inUse) {
            return back()->withErrors(['branch' => 'Cabang tidak dapat dihapus karena masih digunakan oleh siswa atau pengguna.']);
        }

        $branch->delete();

        return back()->with('success', 'Cabang berhasil dihapus.');
    }

    private function validatedName(Request $request, ?Branch $branch = null): string
    {
        $request->merge([
            'nama' => trim((string) $request->input('nama')),
        ]);

        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, $fail) use ($branch): void {
                    $exists = Branch::query()
                        ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim((string) $value))])
                        ->when($branch, fn ($query) => $query->where('id', '!=', $branch->id))
                        ->exists();

                    if ($exists) {
                        $fail('Nama cabang sudah digunakan.');
                    }
                },
            ],
        ]);

        return $data['nama'];
    }
}
