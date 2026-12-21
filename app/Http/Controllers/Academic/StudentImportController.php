<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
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
            'classSuggestions' => $service->suggestedClasses($result['rows']),
            'classes' => SchoolClass::query()->chronological()->get(),
        ]);
    }

    public function store(Request $request, StudentImportService $service)
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'token' => ['required', 'string'],
            'mode' => ['required', 'in:add,update'],
            'class_new' => ['nullable', 'array'],
            'class_new.*' => ['nullable', 'string', 'max:120'],
            'class_existing' => ['nullable', 'array'],
            'class_existing.*' => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        $payload = Cache::pull('academic_import_'.$data['token']);

        if (! $payload) {
            return redirect()->route('academic.students.import.form')
                ->withErrors(['file' => 'Sesi pratinjau sudah kedaluwarsa. Silakan unggah ulang.']);
        }

        $classNew = $data['class_new'] ?? [];
        $classExisting = $data['class_existing'] ?? [];

        $rows = array_map(function (array $row) use ($classNew, $classExisting): array {
            $key = base64_encode((string) ($row['kelas'] ?? ''));
            $newName = trim((string) ($classNew[$key] ?? ''));

            if ($newName !== '') {
                $row['kelas'] = $newName;
                unset($row['kelas_id']);
            } elseif (! empty($classExisting[$key])) {
                $row['kelas_id'] = (int) $classExisting[$key];
            }

            return $row;
        }, $payload['rows']);

        $stats = $service->apply($rows, $data['mode'], Auth::id());

        return redirect()->route('academic.students.index')->with(
            'success',
            "Impor selesai: {$stats['dibuat']} dibuat, {$stats['diperbarui']} diperbarui, "
            ."{$stats['dilewati']} dilewati, {$stats['gagal']} gagal."
        );
    }

    public function export(Request $request, StudentExporter $exporter)
    {
        Gate::authorize('staff');

        $students = Student::with(['branch', 'schoolClass', 'job'])->orderBy('nama')->get();

        if ($request->query('format') === 'xlsx') {
            return $exporter->xlsx($students);
        }

        return $exporter->csv($students);
    }

    public function template(StudentExporter $exporter)
    {
        Gate::authorize('admin');

        return $exporter->template();
    }
}
