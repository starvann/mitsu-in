<?php

namespace App\Services\Academic;

use App\Enums\AssessmentCategory;
use App\Models\AssessmentPeriod;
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

    public function latestPeriod(): ?AssessmentPeriod
    {
        return AssessmentPeriod::orderByDesc('urutan')->orderByDesc('created_at')->orderByDesc('id')->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Student $student, CarbonInterface $month, ?AssessmentPeriod $period = null): array
    {
        $student->loadMissing(['schoolClass', 'jft', 'job']);

        $period ??= $this->latestPeriod();

        $ujikom = [];
        $shiken = [];
        $kanji = null;
        $kotoba = null;

        if ($period) {
            $ujikomTypes = ExamType::query()
                ->where('kategori', AssessmentCategory::UJIKOM->value)
                ->where('aktif', true)
                ->orderBy('urutan')
                ->orderBy('label')
                ->get();

            foreach ($ujikomTypes as $type) {
                $average = $this->grade->examAverage($student, $type, $period);
                $ujikom[] = [
                    'label' => $type->label,
                    'value' => $average,
                    'letter' => $this->grade->letterGrade($average),
                    'kompeten' => $this->grade->ujikomKompeten($average),
                ];
            }

            if ($student->kelas_id) {
                $shikenTypes = ExamType::query()
                    ->where('kategori', AssessmentCategory::SHIKEN->value)
                    ->where('kelas_id', $student->kelas_id)
                    ->where('aktif', true)
                    ->orderBy('urutan')
                    ->orderBy('label')
                    ->get();

                foreach ($shikenTypes as $type) {
                    $score = $this->grade->shikenScore($student, $type, $period);
                    $shiken[] = [
                        'label' => $type->label,
                        'bab' => $type->bab_awal !== null ? 'Bab '.$type->bab_awal.'–'.$type->bab_akhir : null,
                        'value' => $score,
                        'lolos' => $this->grade->shikenLolos($score),
                    ];
                }
            }

            $kanji = $this->grade->chapterAverage($student, AssessmentCategory::KANJI, $period);
            $kotoba = $this->grade->chapterAverage($student, AssessmentCategory::KOTOBA, $period);
        }

        $running = RunningSession::query()
            ->where('student_id', $student->id)
            ->whereDate('bulan', Carbon::parse($month)->startOfMonth()->toDateString())
            ->orderByDesc('minggu')
            ->limit(4)
            ->get();

        $points = $this->discipline->totalPoints($student);

        return [
            'student' => $student,
            'period' => $period,
            'month' => Carbon::parse($month)->startOfMonth(),
            'ujikom' => $ujikom,
            'shiken' => $shiken,
            'kanji' => ['value' => $kanji, 'letter' => $this->grade->letterGrade($kanji)],
            'kotoba' => ['value' => $kotoba, 'letter' => $this->grade->letterGrade($kotoba)],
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
    public function classRows(Collection $students, CarbonInterface $month, ?AssessmentPeriod $period = null): array
    {
        $period ??= $this->latestPeriod();
        $attendance = $this->attendance->resolveMany($students, $month);
        $rows = [];

        $ujikomTypes = ExamType::query()
            ->where('kategori', AssessmentCategory::UJIKOM->value)
            ->where('aktif', true)
            ->orderBy('urutan')
            ->get();

        $shikenByClass = $period
            ? ExamType::query()
                ->where('kategori', AssessmentCategory::SHIKEN->value)
                ->where('aktif', true)
                ->orderBy('urutan')
                ->get()
                ->groupBy('kelas_id')
            : collect();

        $examScores = $period
            ? ExamScore::query()
                ->whereIn('student_id', $students->pluck('id'))
                ->where('period_id', $period->id)
                ->get(['student_id', 'exam_type_id', 'percobaan', 'nilai'])
                ->groupBy('student_id')
            : collect();

        $chapterScores = $period
            ? ChapterScore::query()
                ->whereIn('student_id', $students->pluck('id'))
                ->where('period_id', $period->id)
                ->whereNotNull('nilai')
                ->get(['student_id', 'kategori', 'nilai'])
                ->groupBy('student_id')
            : collect();

        foreach ($students as $student) {
            $scores = $examScores->get($student->id, collect());
            $chapters = $chapterScores->get($student->id, collect());
            $ujikom = [];
            $shiken = [];

            if ($period) {
                foreach ($ujikomTypes as $type) {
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
            }

            $points = $this->discipline->totalPoints($student);

            $rows[] = [
                'nis' => $student->nis,
                'nama' => $student->nama,
                'kelas' => $student->namaKelas(),
                'status' => $student->status?->label(),
                'ujikom' => $this->grade->average($ujikom),
                'shiken' => $this->grade->average($shiken),
                'kanji' => $period ? $this->grade->average($chapters->where('kategori', AssessmentCategory::KANJI->value)->pluck('nilai')->all()) : null,
                'kotoba' => $period ? $this->grade->average($chapters->where('kategori', AssessmentCategory::KOTOBA->value)->pluck('nilai')->all()) : null,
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
