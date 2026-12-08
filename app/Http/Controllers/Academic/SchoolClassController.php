<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SchoolClassController extends Controller
{
    public function index()
    {
        Gate::authorize('staff');

        $classes = SchoolClass::withCount('students')
            ->orderBy('nama')
            ->get();

        return view('academic.classes.index', compact('classes'));
    }

    public function store(Request $request)
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120', Rule::unique('classes', 'nama')],
            'tanggal_mulai' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string'],
        ]);

        SchoolClass::create($data);

        return back()->with('success', 'Kelas berhasil dibuat.');
    }

    public function update(Request $request, SchoolClass $class)
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120', Rule::unique('classes', 'nama')->ignore($class->id)],
            'tanggal_mulai' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $class->update($data);

        return back()->with('success', 'Kelas berhasil diperbarui.');
    }

    public function destroy(SchoolClass $class)
    {
        Gate::authorize('admin');

        if ($class->students()->exists()) {
            return back()->withErrors(['class' => 'Kelas masih memiliki siswa dan tidak dapat dihapus.']);
        }

        if ($class->examTypes()->whereHas('scores')->exists()) {
            return back()->withErrors(['class' => 'Kelas memiliki Shiken dengan nilai. Hapus nilai atau nonaktifkan Shiken terlebih dahulu.']);
        }

        $class->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }
}
