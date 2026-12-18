<?php

namespace App\Services\Academic;

use App\Enums\AssessmentCategory;
use App\Enums\StudentStatus;
use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GradeEntryService
{
    public function __construct(
        private GradeService $grade,
        private GradeAuditService $audit,
        private AssessmentSettingService $settings,
    ) {}

    /**
     * @return array{nilai: float|null, average: float|null}
     */
    public function saveExam(Student $student, ExamType $type, int $attempt, mixed $raw, bool $confirmSelesai = false): array
    {
        [$class, $context] = $this->ensureWritableStudent($student, $confirmSelesai);

        if (! $type->aktif) {
            throw ValidationException::withMessages(['exam_type_id' => 'Jenis ujian tidak aktif.']);
        }

        if ((int) $type->kelas_id !== (int) $class->id) {
            throw ValidationException::withMessages([
                'student_id' => 'Ujian ini bukan milik kelas siswa.',
            ]);
        }

        if ($type->isShiken()) {
            if ($attempt !== 0) {
                throw ValidationException::withMessages(['percobaan' => 'Shiken hanya memiliki percobaan awal.']);
            }
        } else {
            $maxRemedial = min(2, (int) $type->max_remedial);
            if ($attempt < 0 || $attempt > $maxRemedial) {
                throw ValidationException::withMessages([
                    'percobaan' => 'Percobaan melebihi batas dua remedial Ujikom.',
                ]);
            }
        }

        $category = $type->isShiken() ? AssessmentCategory::SHIKEN : AssessmentCategory::UJIKOM;
        $value = $this->normalizeValue($raw, $category);

        $identity = [
            'exam_type_id' => $type->id,
            'kategori' => $category->value,
            'percobaan' => $attempt,
        ];

        $final = DB::transaction(function () use ($student, $type, $attempt, $value, $identity, $context, $category): ?float {
            $score = ExamScore::query()
                ->where('student_id', $student->id)
                ->where('exam_type_id', $type->id)
                ->where('percobaan', $attempt)
                ->lockForUpdate()
                ->first();

            if ($value === null) {
                if ($score) {
                    $laterExists = ExamScore::query()
                        ->where('student_id', $student->id)
                        ->where('exam_type_id', $type->id)
                        ->where('percobaan', '>', $attempt)
                        ->exists();

                    if ($laterExists) {
                        throw ValidationException::withMessages([
                            'nilai' => 'Kosongkan remedial dari percobaan terakhir terlebih dahulu.',
                        ]);
                    }

                    $before = $this->examSnapshot($score, $type, $student);
                    $recordId = (int) $score->id;
                    $score->delete();
                    $this->audit->log('kosongkan', 'exam_scores', $recordId, $student, $identity, $before, null, $context);
                }

                return null;
            }

            if ($attempt > 0) {
                $previousFilled = ExamScore::query()
                    ->where('student_id', $student->id)
                    ->where('exam_type_id', $type->id)
                    ->where('percobaan', $attempt - 1)
                    ->whereNotNull('nilai')
                    ->exists();

                if (! $previousFilled) {
                    $previousName = $attempt === 1 ? 'nilai awal' : 'Remedial 1';

                    throw ValidationException::withMessages([
                        'percobaan' => 'Remedial harus berurutan; isi '.$previousName.' terlebih dahulu.',
                    ]);
                }
            }

            if ($score) {
                $before = $this->examSnapshot($score, $type, $student);
                if ($score->nilai !== null && (float) $score->nilai === $value) {
                    return $value;
                }

                $score->fill(['nilai' => $value, 'diinput_oleh' => Auth::id()])->save();
                $this->audit->log('ubah', 'exam_scores', (int) $score->id, $student, $identity, $before, $this->examSnapshot($score, $type, $student), $context);
            } else {
                $score = ExamScore::create([
                    'student_id' => $student->id,
                    'exam_type_id' => $type->id,
                    'percobaan' => $attempt,
                    'nilai' => $value,
                    'diinput_oleh' => Auth::id(),
                ]);
                $this->audit->log('isi', 'exam_scores', (int) $score->id, $student, $identity, null, $this->examSnapshot($score, $type, $student), $context);
            }

            return $value;
        });

        $current = ExamScore::query()
            ->where('student_id', $student->id)
            ->where('exam_type_id', $type->id)
            ->where('percobaan', $attempt)
            ->value('nilai');

        $average = null;
        if ($category === AssessmentCategory::SHIKEN) {
            $average = $this->grade->shikenAverage($student);
        } else {
            $values = ExamScore::query()
                ->where('student_id', $student->id)
                ->where('exam_type_id', $type->id)
                ->whereNotNull('nilai')
                ->pluck('nilai')
                ->all();
            $average = $this->grade->average($values);
        }

        return [
            'nilai' => $current === null ? null : (float) $current,
            'average' => $average,
        ];
    }

    /**
     * @return array{nilai: float|null, average: float|null}
     */
    public function saveChapter(Student $student, AssessmentCategory $category, int $bab, mixed $raw, bool $confirmSelesai = false): array
    {
        [$class, $context] = $this->ensureWritableStudent($student, $confirmSelesai);

        if (! in_array($category, [AssessmentCategory::KANJI, AssessmentCategory::KOTOBA], true)) {
            throw ValidationException::withMessages(['kategori' => 'Kategori bab tidak valid.']);
        }

        if ($bab < 1 || $bab > 50) {
            throw ValidationException::withMessages(['bab' => 'Bab harus bilangan bulat 1–50.']);
        }

        $value = $this->normalizeValue($raw, $category);

        $identity = [
            'kategori' => $category->value,
            'bab' => $bab,
        ];

        DB::transaction(function () use ($student, $category, $bab, $value, $identity, $context): void {
            $score = ChapterScore::query()
                ->where('student_id', $student->id)
                ->where('kategori', $category->value)
                ->where('bab', $bab)
                ->lockForUpdate()
                ->first();

            if ($value === null) {
                if ($score) {
                    $before = $this->chapterSnapshot($score, $student);
                    $recordId = (int) $score->id;
                    $score->delete();
                    $this->audit->log('kosongkan', 'chapter_scores', $recordId, $student, $identity, $before, null, $context);
                }

                return;
            }

            if ($score) {
                $before = $this->chapterSnapshot($score, $student);
                if ($score->nilai !== null && (float) $score->nilai === $value) {
                    return;
                }

                $score->fill(['nilai' => $value, 'diinput_oleh' => Auth::id()])->save();
                $this->audit->log('ubah', 'chapter_scores', (int) $score->id, $student, $identity, $before, $this->chapterSnapshot($score, $student), $context);
            } else {
                $score = ChapterScore::create([
                    'student_id' => $student->id,
                    'kategori' => $category->value,
                    'bab' => $bab,
                    'nilai' => $value,
                    'diinput_oleh' => Auth::id(),
                ]);
                $this->audit->log('isi', 'chapter_scores', (int) $score->id, $student, $identity, null, $this->chapterSnapshot($score, $student), $context);
            }
        });

        $current = ChapterScore::query()
            ->where('student_id', $student->id)
            ->where('kategori', $category->value)
            ->where('bab', $bab)
            ->value('nilai');

        return [
            'nilai' => $current === null ? null : (float) $current,
            'average' => $this->grade->chapterAverage($student, $category),
        ];
    }

    /**
     * @return array{0: SchoolClass, 1: array<string, mixed>}
     */
    private function ensureWritableStudent(Student $student, bool $confirmSelesai): array
    {
        if ($student->status !== StudentStatus::AKTIF) {
            throw ValidationException::withMessages([
                'student_id' => 'Siswa nonaktif tidak dapat menerima nilai baru. Riwayat tetap dapat dilihat.',
            ]);
        }

        $class = $student->schoolClass;

        if (! $class) {
            throw ValidationException::withMessages([
                'student_id' => 'Siswa belum memiliki kelas resmi.',
            ]);
        }

        $context = [];

        if ($class->isSelesai()) {
            if (! Gate::allows('admin')) {
                abort(403, 'Kelas sudah berstatus Selesai. Nilai hanya dapat dibaca.');
            }

            if (! $confirmSelesai) {
                throw ValidationException::withMessages([
                    'confirm' => 'Kelas sudah berstatus Selesai. Konfirmasi perubahan nilai sebagai Admin.',
                ]);
            }

            $context['konfirmasi_kelas_selesai'] = true;
        }

        return [$class, $context];
    }

    private function normalizeValue(mixed $raw, AssessmentCategory $category): ?float
    {
        if ($raw === null) {
            return null;
        }

        if (is_string($raw)) {
            $raw = trim($raw);
            if ($raw === '') {
                return null;
            }
            $raw = str_replace(',', '.', $raw);
        }

        if (is_bool($raw) || ! is_numeric($raw)) {
            throw ValidationException::withMessages(['nilai' => 'Nilai harus berupa angka.']);
        }

        $text = (string) $raw;
        if (str_starts_with($text, '-') || (float) $raw < 0) {
            throw ValidationException::withMessages(['nilai' => 'Nilai tidak boleh negatif.']);
        }

        if (! preg_match('/^\d{1,4}(\.\d{1,2})?$/', $text)) {
            throw ValidationException::withMessages(['nilai' => 'Nilai harus berupa angka dengan maksimal 2 angka desimal.']);
        }

        $value = round((float) $raw, 2);
        $max = $this->settings->maxFor($category);

        if ($max !== null && $value > $max) {
            throw ValidationException::withMessages([
                'nilai' => 'Nilai melebihi batas maksimum '.rtrim(rtrim(number_format($max, 2, '.', ''), '0'), '.').' untuk kategori '.$category->label().'.',
            ]);
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function examSnapshot(ExamScore $score, ExamType $type, Student $student): array
    {
        return [
            'nilai' => $score->nilai === null ? null : (float) $score->nilai,
            'percobaan' => (int) $score->percobaan,
            'exam_type_id' => (int) $score->exam_type_id,
            'kategori' => $type->kategori?->value,
            'kelas_id' => $student->kelas_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function chapterSnapshot(ChapterScore $score, Student $student): array
    {
        return [
            'nilai' => $score->nilai === null ? null : (float) $score->nilai,
            'kategori' => $score->kategori?->value,
            'bab' => (int) $score->bab,
            'kelas_id' => $student->kelas_id,
        ];
    }
}
