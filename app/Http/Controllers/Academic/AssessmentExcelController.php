<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AssessmentCategory;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Academic\AssessmentExcelService;
use App\Services\Academic\GradeEntryService;
use App\Services\Academic\XlsxWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssessmentExcelController extends Controller
{
    public function __construct(
        private AssessmentExcelService $excel,
        private XlsxWriter $writer,
    ) {}

    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:classes,id'],
            'tab' => ['required', Rule::in(['shiken', 'ujikom', 'kotoba', 'kanji'])],
        ]);

        $class = SchoolClass::findOrFail($data['kelas_id']);
        $matrix = $this->excel->matrix($class, $data['tab']);

        $filename = 'nilai-'.Str::slug($class->nama).'-'.$data['tab'].'.xlsx';

        return $this->writer->download($filename, ucfirst($data['tab']).' '.$class->nama, $matrix);
    }

    public function template(Request $request): BinaryFileResponse|RedirectResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:classes,id'],
            'tab' => ['required', Rule::in(['shiken', 'ujikom', 'kotoba', 'kanji'])],
        ]);

        $class = SchoolClass::findOrFail($data['kelas_id']);
        $columns = $this->excel->columns($class, $data['tab']);
        $rows = [array_merge(['NIS', 'Nama'], array_column($columns, 'label'))];

        $students = Student::query()
            ->where('kelas_id', $class->id)
            ->where('status', StudentStatus::AKTIF->value)
            ->orderBy('nama')
            ->get(['nis', 'nama']);

        foreach ($students as $student) {
            $rows[] = array_merge([$student->nis, $student->nama], array_fill(0, count($columns), ''));
        }

        $filename = 'template-nilai-'.Str::slug($class->nama).'-'.$data['tab'].'.xlsx';

        return $this->writer->download($filename, 'Template '.ucfirst($data['tab']), $rows);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:classes,id'],
            'tab' => ['required', Rule::in(['shiken', 'ujikom', 'kotoba', 'kanji'])],
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $class = SchoolClass::findOrFail($data['kelas_id']);
        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            return back()->withErrors(['file' => 'Format berkas harus XLSX atau CSV.']);
        }

        try {
            $parsed = $this->excel->parse($file->getRealPath(), $extension, $class, $data['tab']);
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        $token = Str::uuid()->toString();
        Cache::put('assessment_import_'.$token, [
            'class_id' => $class->id,
            'tab' => $data['tab'],
            'rows' => $parsed['rows'],
        ], now()->addMinutes(30));

        return view('academic.assessments.import', [
            'class' => $class,
            'tab' => $data['tab'],
            'preview' => $parsed,
            'token' => $token,
            'classSelesai' => $class->isSelesai(),
        ]);
    }

    public function store(Request $request, GradeEntryService $grades): RedirectResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'token' => ['required', 'string'],
            'overwrite' => ['nullable', 'boolean'],
            'confirm_selesai' => ['nullable', 'boolean'],
        ]);

        $payload = Cache::pull('assessment_import_'.$data['token']);

        if (! $payload) {
            return redirect()->route('academic.assessments.index')
                ->withErrors(['file' => 'Sesi pratinjau sudah kedaluwarsa. Unggah ulang berkas.']);
        }

        $class = SchoolClass::findOrFail($payload['class_id']);

        if ($class->isSelesai() && ! Gate::allows('admin')) {
            return back()->withErrors(['confirm_selesai' => 'Kelas sudah berstatus Selesai. Nilai hanya dapat dibaca oleh Sensei.']);
        }

        $overwrite = $request->boolean('overwrite');
        $confirmSelesai = $request->boolean('confirm_selesai');

        $students = Student::query()
            ->whereIn('id', collect($payload['rows'])->pluck('student_id')->unique())
            ->get()
            ->keyBy('id');

        $types = ExamType::query()
            ->whereIn('id', collect($payload['rows'])->flatMap(fn ($row) => array_column($row['changes'], 'exam_type_id'))->filter()->unique())
            ->get()
            ->keyBy('id');

        $stats = ['diterapkan' => 0, 'dilewati' => 0, 'gagal' => 0];
        $errors = [];

        foreach ($payload['rows'] as $row) {
            $student = $students->get($row['student_id']);
            if (! $student) {
                continue;
            }

            foreach ($row['changes'] as $change) {
                if ($change['status'] === 'identik' || ($change['status'] === 'berbeda' && ! $overwrite)) {
                    $stats['dilewati']++;

                    continue;
                }

                try {
                    if ($change['kind'] === 'exam') {
                        $type = $types->get($change['exam_type_id']);
                        if (! $type) {
                            $stats['gagal']++;

                            continue;
                        }
                        $grades->saveExam($student, $type, (int) $change['attempt'], $change['nilai_baru'], $confirmSelesai);
                    } else {
                        $grades->saveChapter($student, AssessmentCategory::from($change['kategori']), (int) $change['bab'], $change['nilai_baru'], $confirmSelesai);
                    }
                    $stats['diterapkan']++;
                } catch (ValidationException $exception) {
                    $stats['gagal']++;
                    $errors[] = $row['nis'].' ('.$change['label'].'): '.collect($exception->errors())->flatten()->implode(' ');
                }
            }
        }

        $message = "Impor nilai selesai: {$stats['diterapkan']} diterapkan, {$stats['dilewati']} dilewati, {$stats['gagal']} gagal.";

        if ($errors !== []) {
            $message .= ' Contoh kesalahan: '.implode(' ', array_slice($errors, 0, 3));
        }

        return redirect()->route('academic.assessments.index', [
            'kelas_id' => $class->id,
            'tab' => $payload['tab'],
        ])->with('success', $message);
    }
}
