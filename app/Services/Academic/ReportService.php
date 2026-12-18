<?php

namespace App\Services\Academic;

use App\Enums\AssessmentCategory;
use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\RunningSession;
use App\Models\Student;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(
        private GradeService $grade,
        private AttendanceRecapService $attendance,
        private DisciplineService $discipline,
        private JftService $jft,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Student $student, CarbonInterface $month): array
    {
        $student->loadMissing(['schoolClass', 'jft', 'job']);

        $ujikom = [];
        $shiken = [];

        if ($student->kelas_id) {
            $ujikomTypes = ExamType::query()
                ->where('kelas_id', $student->kelas_id)
                ->where('kategori', AssessmentCategory::UJIKOM->value)
                ->where('aktif', true)
                ->orderBy('slot')
                ->orderBy('urutan')
                ->get();

            $scores = ExamScore::query()
                ->where('student_id', $student->id)
                ->whereIn('exam_type_id', $ujikomTypes->pluck('id'))
                ->get()
                ->groupBy('exam_type_id');

            foreach ($ujikomTypes as $type) {
                $attempts = [];
                foreach ($scores->get($type->id, collect()) as $score) {
                    if ($score->nilai !== null) {
                        $attempts[(int) $score->percobaan] = (float) $score->nilai;
                    }
                }
                ksort($attempts);

                $ujikom[] = [
                    'label' => $type->displayLabel(),
                    'bab' => $type->rangeLabel(),
                    'attempts' => $attempts,
                    'value' => $this->grade->average(array_values($attempts)),
                ];
            }

            $shikenTypes = ExamType::query()
                ->where('kelas_id', $student->kelas_id)
                ->where('kategori', AssessmentCategory::SHIKEN->value)
                ->where('aktif', true)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get();

            $shikenScores = ExamScore::query()
                ->where('student_id', $student->id)
                ->whereIn('exam_type_id', $shikenTypes->pluck('id'))
                ->where('percobaan', 0)
                ->get()
                ->keyBy('exam_type_id');

            foreach ($shikenTypes as $type) {
                $score = $shikenScores->get($type->id);
                $shiken[] = [
                    'label' => $type->label,
                    'bab' => $type->rangeLabel(),
                    'value' => $score?->nilai !== null ? (float) $score->nilai : null,
                ];
            }
        }

        $kanji = $this->grade->chapterAverage($student, AssessmentCategory::KANJI);
        $kotoba = $this->grade->chapterAverage($student, AssessmentCategory::KOTOBA);

        $running = RunningSession::query()
            ->where('student_id', $student->id)
            ->whereDate('bulan', Carbon::parse($month)->startOfMonth()->toDateString())
            ->orderByDesc('minggu')
            ->limit(4)
            ->get();

        $points = $this->discipline->totalPoints($student);

        return [
            'student' => $student,
            'month' => Carbon::parse($month)->startOfMonth(),
            'ujikom' => $ujikom,
            'shiken' => $shiken,
            'kanji' => ['value' => $kanji],
            'kotoba' => ['value' => $kotoba],
            'attendance' => $this->attendance->resolve($student, $month),
            'discipline' => [
                'points' => $points,
                'level' => $this->discipline->level($points),
            ],
            'running' => $running,
            'jft' => [
                'poin' => $student->jft?->poin,
                'tanggal_ujian' => $student->jft?->tanggal_ujian,
                'nomor_registrasi' => $student->jft?->nomor_registrasi,
                'category' => $this->jft->category($student->jft?->poin),
            ],
            'job' => $student->job,
            'warnings' => $this->warnings($student),
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    public function classRows(Collection $students, CarbonInterface $month): array
    {
        $attendance = $this->attendance->resolveMany($students, $month);
        $rows = [];

        $studentIds = $students->pluck('id');
        $classIds = $students->pluck('kelas_id')->filter()->unique()->values();

        $ujikomTypes = ExamType::query()
            ->whereIn('kelas_id', $classIds)
            ->where('kategori', AssessmentCategory::UJIKOM->value)
            ->where('aktif', true)
            ->orderBy('slot')
            ->orderBy('urutan')
            ->get()
            ->groupBy('kelas_id');

        $shikenByClass = ExamType::query()
            ->whereIn('kelas_id', $classIds)
            ->where('kategori', AssessmentCategory::SHIKEN->value)
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->groupBy('kelas_id');

        $examScores = ExamScore::query()
            ->whereIn('student_id', $studentIds)
            ->get(['student_id', 'exam_type_id', 'percobaan', 'nilai'])
            ->groupBy('student_id');

        $chapterScores = ChapterScore::query()
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('nilai')
            ->get(['student_id', 'kategori', 'nilai'])
            ->groupBy('student_id');

        foreach ($students as $student) {
            $scores = $examScores->get($student->id, collect());
            $chapters = $chapterScores->get($student->id, collect());
            $ujikom = [];
            $shiken = [];

            foreach ($ujikomTypes->get($student->kelas_id, collect()) as $type) {
                $values = $scores
                    ->where('exam_type_id', $type->id)
                    ->whereNotNull('nilai')
                    ->pluck('nilai')
                    ->all();
                $ujikom[] = $this->grade->average($values);
            }

            foreach ($shikenByClass->get($student->kelas_id, collect()) as $type) {
                $score = $scores
                    ->where('exam_type_id', $type->id)
                    ->where('percobaan', 0)
                    ->first();
                $shiken[] = $score?->nilai !== null ? (float) $score->nilai : null;
            }

            $points = $this->discipline->totalPoints($student);

            $rows[] = [
                'nis' => $student->nis,
                'nama' => $student->nama,
                'kelas' => $student->namaKelas(),
                'status' => $student->status?->label(),
                'ujikom' => $this->grade->average($ujikom),
                'shiken' => $this->grade->average($shiken),
                'kanji' => $this->grade->average($chapters->where('kategori', AssessmentCategory::KANJI->value)->pluck('nilai')->all()),
                'kotoba' => $this->grade->average($chapters->where('kategori', AssessmentCategory::KOTOBA->value)->pluck('nilai')->all()),
                'kehadiran' => $attendance[$student->id]['persen'] ?? null,
                'poin' => $points,
                'disiplin' => $this->discipline->level($points)['label'],
                'jft' => $student->jft?->poin,
                'jft_kategori' => $this->jft->category($student->jft?->poin)['label'] ?? null,
                'job' => $student->job?->status?->label() ?? 'Belum Ikut',
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private function warnings(Student $student): array
    {
        $warnings = [];
        $jobStatus = $student->job?->status?->value;
        $studentStatus = $student->status?->value;

        if ($jobStatus === 'Lolos Job' && $studentStatus !== 'Lolos Job') {
            $warnings[] = 'Status job "Lolos Job" tetapi status siswa masih "'.$studentStatus.'".';
        }

        if ($studentStatus === 'Lolos Job' && $jobStatus !== null && $jobStatus !== 'Lolos Job') {
            $warnings[] = 'Status siswa "Lolos Job" tetapi status job masih "'.$jobStatus.'".';
        }

        return $warnings;
    }
}
