<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\Academic\StudentExporter;
use App\Services\Academic\StudentImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class StudentImportController extends Controller
{
    public function form()
    {
        Gate::authorize('admin');

        return view('academic.students.import');
    }

    public function preview(Request $request, StudentImportService $service)
    {
        Gate::authorize('admin');

        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['json', 'csv', 'xlsx'], true)) {
            return back()->withErrors(['file' => 'Format berkas harus JSON, CSV, atau XLSX.']);
        }

        try {
            $result = $service->readFile($file->getRealPath(), $extension);
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        $summary = $service->summarise($result['rows']);
        $token = Str::uuid()->toString();

        Cache::put('academic_import_'.$token, [
            'rows' => $result['rows'],
            'source' => $result['source'],
        ], now()->addMinutes(30));

        return view('academic.students.import', [
            'preview' => $result,
            'summary' => $summary,
            'token' => $token,
        ]);
    }

    public function store(Request $request, StudentImportService $service)
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'token' => ['required', 'string'],
            'mode' => ['required', 'in:add,update'],
        ]);

        $payload = Cache::pull('academic_import_'.$data['token']);

        if (! $payload) {
            return redirect()->route('academic.students.import.form')
                ->withErrors(['file' => 'Sesi pratinjau sudah kedaluwarsa. Silakan unggah ulang.']);
        }

        $stats = $service->apply($payload['rows'], $data['mode'], Auth::id());

        return redirect()->route('academic.students.index')->with(
            'success',
            "Impor selesai: {$stats['dibuat']} dibuat, {$stats['diperbarui']} diperbarui, "
            ."{$stats['dilewati']} dilewati, {$stats['gagal']} gagal."
        );
    }

    public function export(StudentExporter $exporter)
    {
        Gate::authorize('admin');

        $students = Student::with(['schoolClass', 'job'])->orderBy('nama')->get();

        return $exporter->csv($students);
    }

    public function template(StudentExporter $exporter)
    {
        Gate::authorize('admin');

        return $exporter->template();
    }
}
