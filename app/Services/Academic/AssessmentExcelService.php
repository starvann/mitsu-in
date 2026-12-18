<?php

namespace App\Services\Academic;

use App\Enums\AssessmentCategory;
use App\Enums\StudentStatus;
use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Ekspor/impor nilai satu kelas lewat Excel/CSV (FR-NIL-009).
 */
class AssessmentExcelService
{
    /**
     * Kolom yang diekspor untuk satu kelas dan satu tab.
     *
     * @return array<int, array<string, mixed>>
     */
    public function columns(SchoolClass $class, string $tab): array
    {
        $columns = [];

        if (in_array($tab, ['kotoba', 'kanji'], true)) {
            for ($bab = 1; $bab <= 50; $bab++) {
                $columns[] = [
                    'label' => 'Bab '.$bab,
                    'kind' => 'chapter',
                    'kategori' => $tab,
                    'bab' => $bab,
                ];
            }

            return $columns;
        }

        if ($tab === 'shiken') {
            $types = ExamType::query()
                ->where('kelas_id', $class->id)
                ->where('kategori', AssessmentCategory::SHIKEN->value)
                ->where('aktif', true)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get();

            foreach ($types as $type) {
                $columns[] = [
                    'label' => $this->examHeader($type, 0),
                    'kind' => 'exam',
                    'kategori' => 'shiken',
                    'exam_type_id' => $type->id,
                    'attempt' => 0,
                ];
            }

            return $columns;
        }

        if ($tab === 'ujikom') {
            $types = ExamType::query()
                ->where('kelas_id', $class->id)
                ->where('kategori', AssessmentCategory::UJIKOM->value)
                ->orderBy('slot')
                ->orderBy('id')
                ->get();

            foreach ($types as $type) {
                for ($attempt = 0; $attempt <= (int) $type->max_remedial; $attempt++) {
                    $columns[] = [
                        'label' => $this->examHeader($type, $attempt),
                        'kind' => 'exam',
                        'kategori' => 'ujikom',
                        'exam_type_id' => $type->id,
                        'attempt' => $attempt,
                    ];
                }
            }
        }

        return $columns;
    }

    public function examHeader(ExamType $type, int $attempt): string
    {
        $base = $type->displayLabel();

        if ($type->rangeLabel()) {
            $base .= ' ('.$type->rangeLabel().')';
        }

        if ($type->isShiken()) {
            return $base;
        }

        $suffix = match ($attempt) {
            0 => 'Awal',
            1 => 'Remedial 1',
            2 => 'Remedial 2',
            default => 'Percobaan '.$attempt,
        };

        return $base.' · '.$suffix;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function matrix(SchoolClass $class, string $tab): array
    {
        $columns = $this->columns($class, $tab);
        $rows = [array_merge(['NIS', 'Nama'], array_column($columns, 'label'))];

        $students = Student::query()
            ->where('kelas_id', $class->id)
            ->where('status', StudentStatus::AKTIF->value)
            ->orderBy('nama')
            ->get();

        $studentIds = $students->pluck('id');

        $exam = [];
        $chapter = [];

        if ($columns !== [] && in_array($tab, ['shiken', 'ujikom'], true)) {
            $typeIds = collect($columns)->pluck('exam_type_id')->filter()->unique()->all();
            foreach (ExamScore::query()
                ->whereIn('student_id', $studentIds)
                ->whereIn('exam_type_id', $typeIds)
                ->get() as $score) {
                if ($score->nilai !== null) {
                    $exam[$score->student_id][$score->exam_type_id][(int) $score->percobaan] = (float) $score->nilai;
                }
            }
        }

        if ($columns !== [] && in_array($tab, ['kotoba', 'kanji'], true)) {
            foreach (ChapterScore::query()
                ->whereIn('student_id', $studentIds)
                ->where('kategori', $tab)
                ->get() as $score) {
                if ($score->nilai !== null) {
                    $chapter[$score->student_id][(int) $score->bab] = (float) $score->nilai;
                }
            }
        }

        foreach ($students as $student) {
            $line = [$student->nis, $student->nama];

            foreach ($columns as $column) {
                if ($column['kind'] === 'exam') {
                    $value = $exam[$student->id][$column['exam_type_id']][$column['attempt']] ?? null;
                } else {
                    $value = $chapter[$student->id][$column['bab']] ?? null;
                }

                $line[] = $value === null ? '' : rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
            }

            $rows[] = $line;
        }

        return $rows;
    }

    /**
     * Baca berkas impor dan bandingkan dengan nilai yang ada.
     *
     * @return array{rows: array<int, array<string, mixed>>, issues: array<int, array<string, mixed>>, counts: array<string, int>}
     */
    public function parse(string $path, string $extension, SchoolClass $class, string $tab): array
    {
        $matrix = match (strtolower($extension)) {
            'xlsx' => (new XlsxReader)->rows($path),
            'csv' => $this->readCsv($path),
            default => throw new RuntimeException('Format berkas harus XLSX atau CSV.'),
        };

        $columns = $this->columns($class, $tab);
        if ($columns === []) {
            throw new RuntimeException('Belum ada konfigurasi ujian aktif pada tab ini untuk kelas yang dipilih.');
        }

        if ($matrix === []) {
            throw new RuntimeException('Berkas tidak berisi data.');
        }

        $header = array_map(fn ($cell) => $this->norm($cell), $matrix[0]);
        $nisCol = array_search('nis', $header, true);
        $namaCol = array_search('nama', $header, true);

        if ($nisCol === false) {
            throw new RuntimeException('Kolom NIS tidak ditemukan pada baris judul template.');
        }

        $specs = [];
        foreach ($columns as $index => $column) {
            $expected = $this->norm($column['label']);
            $found = array_search($expected, $header, true);
            $position = $index + 2;

            if ($found === false && isset($header[$position])) {
                // Fallback posisi jika judul kolom diubah manual tetapi urutan tetap.
                $found = $position;
            }

            if ($found !== false) {
                $specs[] = $column + ['col' => (int) $found];
            }
        }

        if ($specs === []) {
            throw new RuntimeException('Header kolom nilai tidak cocok dengan konfigurasi kelas.');
        }

        $studentIds = Student::query()
            ->where('kelas_id', $class->id)
            ->where('status', StudentStatus::AKTIF->value)
            ->pluck('id', 'nis');
        $studentByNis = [];
        foreach ($studentIds as $nis => $id) {
            $studentByNis[mb_strtolower(trim((string) $nis))] = (int) $id;
        }

        $existingExam = [];
        $existingChapter = [];
        $typeIds = collect($specs)->where('kind', 'exam')->pluck('exam_type_id')->unique()->all();
        $classStudentIds = array_values($studentByNis);

        if ($typeIds !== [] && $classStudentIds !== []) {
            foreach (ExamScore::query()->whereIn('student_id', $classStudentIds)->whereIn('exam_type_id', $typeIds)->get() as $score) {
                if ($score->nilai !== null) {
                    $existingExam[$score->student_id][$score->exam_type_id][(int) $score->percobaan] = (float) $score->nilai;
                }
            }
        }

        foreach (ChapterScore::query()->whereIn('student_id', $classStudentIds)->where('kategori', $tab)->get() as $score) {
            if ($score->nilai !== null) {
                $existingChapter[$score->student_id][(int) $score->bab] = (float) $score->nilai;
            }
        }

        $rows = [];
        $issues = [];
        $counts = ['baru' => 0, 'identik' => 0, 'berbeda' => 0, 'tidak_dikenal' => 0];

        foreach (array_slice($matrix, 1) as $offset => $line) {
            $lineNumber = $offset + 2;
            $nis = trim((string) ($line[$nisCol] ?? ''));
            $nama = $namaCol !== false ? trim((string) ($line[$namaCol] ?? '')) : '';

            if ($nis === '' && $this->emptyLine($line)) {
                continue;
            }

            if ($nis === '') {
                continue;
            }

            $studentId = $studentByNis[mb_strtolower($nis)] ?? null;

            if ($studentId === null) {
                $counts['tidak_dikenal']++;
                $issues[] = ['baris' => $lineNumber, 'nis' => $nis, 'nama' => $nama, 'message' => 'NIS tidak dikenal pada kelas ini.'];

                continue;
            }

            $changes = [];
            foreach ($specs as $spec) {
                $raw = trim((string) ($line[$spec['col']] ?? ''));
                if ($raw === '') {
                    continue;
                }

                $normalized = str_replace(',', '.', $raw);
                if (! is_numeric($normalized) || (float) $normalized < 0 || ! preg_match('/^\d{1,4}(\.\d{1,2})?$/', $normalized)) {
                    $issues[] = ['baris' => $lineNumber, 'nis' => $nis, 'nama' => $nama, 'message' => 'Nilai '.$spec['label'].' tidak valid: '.$raw];

                    continue;
                }

                $value = round((float) $normalized, 2);
                $current = $spec['kind'] === 'exam'
                    ? ($existingExam[$studentId][$spec['exam_type_id']][$spec['attempt']] ?? null)
                    : ($existingChapter[$studentId][$spec['bab']] ?? null);

                if ($current === null) {
                    $status = 'baru';
                } elseif (abs($current - $value) < 0.00001) {
                    $status = 'identik';
                } else {
                    $status = 'berbeda';
                }

                $changes[] = [
                    'kind' => $spec['kind'],
                    'kategori' => $spec['kategori'],
                    'exam_type_id' => $spec['exam_type_id'] ?? null,
                    'attempt' => $spec['attempt'] ?? null,
                    'bab' => $spec['bab'] ?? null,
                    'label' => $spec['label'],
                    'nilai_lama' => $current,
                    'nilai_baru' => $value,
                    'status' => $status,
                ];

                if ($status === 'identik') {
                    continue;
                }

                $counts[$status]++;
            }

            if ($changes !== []) {
                $rows[] = [
                    'baris' => $lineNumber,
                    'student_id' => $studentId,
                    'nis' => $nis,
                    'nama' => $nama,
                    'changes' => $changes,
                ];
            }
        }

        return ['rows' => $rows, 'issues' => $issues, 'counts' => $counts];
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Berkas CSV tidak dapat dibaca.');
        }

        $rows = [];
        try {
            while (($line = fgetcsv($handle)) !== false) {
                if (count($rows) >= XlsxReader::MAX_ROWS) {
                    break;
                }
                if ($rows === [] && isset($line[0])) {
                    $line[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $line[0]);
                }
                $rows[] = array_map(fn ($cell) => $cell === null ? '' : (string) $cell, $line);
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }

    private function norm($value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower((string) $value)));
    }

    /**
     * @param  array<int, mixed>  $line
     */
    private function emptyLine(array $line): bool
    {
        foreach ($line as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }
}
