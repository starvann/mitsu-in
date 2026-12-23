<?php

namespace App\Services\Academic;

use App\Enums\AssessmentCategory;
use App\Enums\StudentStatus;
use App\Models\AssessmentPeriod;
use App\Models\Branch;
use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\JftAchievement;
use App\Models\JobAchievement;
use App\Models\MonthlyAttendance;
use App\Models\RunningSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Services\BrandingService;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BackupService
{
    public const FORMAT = 'mitsu-in-backup';

    public const VERSION = 2;

    public const SISPENSI_FORMAT = 'sispensi-local-backup';

    public function __construct(private BrandingService $branding) {}

    /**
     * @return array<string, mixed>
     */
    public function export(): array
    {
        $classes = SchoolClass::query()->chronological()->get();
        $periods = AssessmentPeriod::query()->orderBy('urutan')->orderBy('id')->get();
        $examTypes = ExamType::query()->with('schoolClass')->orderBy('kelas_id')->orderBy('kategori')->orderBy('urutan')->orderBy('id')->get();
        $students = Student::query()->withTrashed()->withoutGlobalScope(Student::VISIBILITY_SCOPE)->with(['branch', 'schoolClass', 'jft', 'job'])->orderBy('nis')->get();

        $studentIds = $students->pluck('id');

        $examScores = ExamScore::query()
            ->with(['student:id,nis', 'examType:id,kategori,kode,kelas_id,slot', 'examType.schoolClass:id,nama'])
            ->whereIn('student_id', $studentIds)
            ->orderBy('student_id')->orderBy('exam_type_id')->orderBy('percobaan')
            ->get();

        $chapterScores = ChapterScore::query()
            ->with('student:id,nis')
            ->whereIn('student_id', $studentIds)
            ->orderBy('student_id')->orderBy('kategori')->orderBy('bab')
            ->get();

        $attendances = StudentAttendance::query()->with('student:id,nis')->whereIn('student_id', $studentIds)->orderBy('tanggal')->get();
        $monthly = MonthlyAttendance::query()->with('student:id,nis')->whereIn('student_id', $studentIds)->orderBy('periode')->get();
        $violations = Violation::query()->with('student:id,nis')->whereIn('student_id', $studentIds)->orderBy('tanggal')->get();
        $running = RunningSession::query()->with('student:id,nis')->whereIn('student_id', $studentIds)->orderBy('tanggal')->get();
        $jft = JftAchievement::query()->with('student:id,nis')->whereIn('student_id', $studentIds)->get();
        $job = JobAchievement::query()->with('student:id,nis')->whereIn('student_id', $studentIds)->get();

        $payload = [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exportedAt' => now()->toIso8601String(),
            'appVersion' => (string) config('app.version', '1.0'),
            'note' => 'Backup akademik Mitsu-in format 2. Tidak berisi akun, password, sesi, atau berkas bukti fisik; hanya path dokumen.',
            'branding' => Arr::only($this->branding->settings(), ['app_name', 'app_subname', 'logo_path']),
            'classes' => $classes->map(fn (SchoolClass $class): array => [
                'nama' => $class->nama,
                'tanggal_mulai' => $class->tanggal_mulai?->toDateString(),
                'tanggal_selesai' => $class->tanggal_selesai?->toDateString(),
                'status' => $class->status?->value ?? 'aktif',
                'keterangan' => $class->keterangan,
            ])->values()->all(),
            'assessment_periods' => $periods->map(fn (AssessmentPeriod $period): array => [
                'label' => $period->label,
                'urutan' => $period->urutan,
                'status' => $period->status?->value,
                'locked_at' => $period->locked_at?->toIso8601String(),
                'catatan' => $period->catatan,
            ])->values()->all(),
            'exam_types' => $examTypes->map(fn (ExamType $type): array => [
                'kategori' => $type->kategori?->value,
                'kode' => $type->kode,
                'label' => $type->label,
                'kelas' => $type->schoolClass?->nama,
                'slot' => $type->slot,
                'urutan' => $type->urutan,
                'bab_awal' => $type->bab_awal,
                'bab_akhir' => $type->bab_akhir,
                'max_remedial' => $type->max_remedial,
                'aktif' => (bool) $type->aktif,
            ])->values()->all(),
            'students' => $students->map(fn (Student $student): array => [
                'nis' => $student->nis,
                'kode_lpk' => $student->kode_lpk,
                'angkatan' => $student->angkatan,
                'no_urut' => $student->no_urut,
                'nama' => $student->nama,
                'jenis_kelamin' => $student->jenis_kelamin?->value,
                'ttl' => $student->ttl,
                'alamat' => $student->alamat,
                'sekolah_asal' => $student->sekolah_asal,
                'no_hp' => $student->no_hp,
                'kelas' => $student->schoolClass?->nama,
                'cabang' => $student->branch?->nama,
                'tanggal_masuk' => $student->tanggal_masuk?->toDateString(),
                'tanggal_lulus_job' => $student->tanggal_lulus_job?->toDateString(),
                'status' => $student->status?->value,
                'status_keberadaan' => $student->status_keberadaan?->value,
                'dok_pas_foto' => $student->dok_pas_foto,
                'dok_ktp' => $student->dok_ktp,
                'dok_akta' => $student->dok_akta,
                'dok_ijazah' => $student->dok_ijazah,
                'dok_surat_izin_ortu' => $student->dok_surat_izin_ortu,
                'dok_mcu1' => $student->dok_mcu1,
                'catatan' => $student->catatan,
                'deleted_at' => $student->deleted_at?->toIso8601String(),
            ])->values()->all(),
            'exam_scores' => $examScores->map(fn (ExamScore $score): array => [
                'nis' => $score->student?->nis,
                'exam_type_kategori' => $score->examType?->kategori?->value,
                'exam_type_kode' => $score->examType?->kode,
                'kelas' => $score->examType?->schoolClass?->nama,
                'percobaan' => $score->percobaan,
                'nilai' => $score->nilai !== null ? (float) $score->nilai : null,
            ])->filter(fn (array $row): bool => $row['nis'] && $row['exam_type_kode'])->values()->all(),
            'chapter_scores' => $chapterScores->map(fn (ChapterScore $score): array => [
                'nis' => $score->student?->nis,
                'kategori' => $score->kategori?->value,
                'bab' => $score->bab,
                'nilai' => $score->nilai !== null ? (float) $score->nilai : null,
            ])->filter(fn (array $row): bool => $row['nis'])->values()->all(),
            'student_attendances' => $attendances->map(fn (StudentAttendance $row): array => [
                'nis' => $row->student?->nis,
                'tanggal' => $row->tanggal?->toDateString(),
                'status' => $row->status?->value,
                'sumber' => $row->sumber?->value,
                'catatan' => $row->catatan,
            ])->filter(fn (array $row): bool => $row['nis'])->values()->all(),
            'monthly_attendances' => $monthly->map(fn (MonthlyAttendance $row): array => [
                'nis' => $row->student?->nis,
                'periode' => $row->periode?->toDateString(),
                'total_hari' => $row->total_hari,
                'hadir' => $row->hadir,
                'sakit' => $row->sakit,
                'izin' => $row->izin,
                'darurat' => $row->darurat,
                'alpha' => $row->alpha,
                'catatan' => $row->catatan,
            ])->filter(fn (array $row): bool => $row['nis'])->values()->all(),
            'violation_types' => ViolationType::query()->orderBy('nama')->get()->map(fn (ViolationType $type): array => [
                'nama' => $type->nama,
                'poin' => $type->poin,
                'aktif' => (bool) $type->aktif,
            ])->values()->all(),
            'violations' => $violations->map(fn (Violation $row): array => [
                'nis' => $row->student?->nis,
                'tanggal' => $row->tanggal?->toDateString(),
                'jenis_pelanggaran' => $row->jenis_pelanggaran,
                'poin' => $row->poin,
                'tindakan' => $row->tindakan,
                'jangka_waktu' => $row->jangka_waktu,
                'status_tindakan' => $row->status_tindakan?->value,
                'bukti_path' => $row->bukti_path,
                'keterangan_bukti' => $row->keterangan_bukti,
            ])->filter(fn (array $row): bool => $row['nis'])->values()->all(),
            'running_sessions' => $running->map(fn (RunningSession $row): array => [
                'nis' => $row->student?->nis,
                'minggu' => $row->minggu,
                'tanggal' => $row->tanggal?->toDateString(),
                'jarak_km' => (float) $row->jarak_km,
                'waktu_menit' => (float) $row->waktu_menit,
                'catatan' => $row->catatan,
            ])->filter(fn (array $row): bool => $row['nis'])->values()->all(),
            'jft_achievements' => $jft->map(fn (JftAchievement $row): array => [
                'nis' => $row->student?->nis,
                'poin' => $row->poin,
                'tanggal_ujian' => $row->tanggal_ujian?->toDateString(),
                'nomor_registrasi' => $row->nomor_registrasi,
            ])->filter(fn (array $row): bool => $row['nis'])->values()->all(),
            'job_achievements' => $job->map(fn (JobAchievement $row): array => [
                'nis' => $row->student?->nis,
                'status' => $row->status?->value,
                'so' => $row->so,
                'jenis_pekerjaan' => $row->jenis_pekerjaan,
                'penempatan' => $row->penempatan,
                'nama_perusahaan' => $row->nama_perusahaan,
                'tanggal_interview' => $row->tanggal_interview?->toDateString(),
            ])->filter(fn (array $row): bool => $row['nis'])->values()->all(),
        ];

        $payload['counts'] = [
            'classes' => count($payload['classes']),
            'assessment_periods' => count($payload['assessment_periods']),
            'exam_types' => count($payload['exam_types']),
            'students' => count($payload['students']),
            'exam_scores' => count($payload['exam_scores']),
            'chapter_scores' => count($payload['chapter_scores']),
            'student_attendances' => count($payload['student_attendances']),
            'monthly_attendances' => count($payload['monthly_attendances']),
            'violation_types' => count($payload['violation_types']),
            'violations' => count($payload['violations']),
            'running_sessions' => count($payload['running_sessions']),
            'jft_achievements' => count($payload['jft_achievements']),
            'job_achievements' => count($payload['job_achievements']),
        ];

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function exportSispensi(): array
    {
        $students = Student::query()
            ->with([
                'schoolClass',
                'job',
                'jft',
                'violations',
                'runningSessions',
                'monthlyAttendances',
                'examScores.examType',
            ])
            ->orderBy('nis')
            ->get();

        $activeStudents = $students->map(fn (Student $student): array => $this->sispensiStudent($student))->values()->all();

        return [
            'format' => self::SISPENSI_FORMAT,
            'version' => 1,
            'exportedAt' => now()->toIso8601String(),
            'note' => 'Ekspor kompatibel Sispensi. Nilai mingguan legacy tidak tersedia sehingga dikosongkan. Tidak berisi PIN, password, atau sesi autentikasi.',
            'studentCount' => count($activeStudents),
            'localStorage' => ['lpk_penilaian_siswa_data_v3' => $activeStudents],
            'activeStudents' => $activeStudents,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sispensiStudent(Student $student): array
    {
        $latestMonthly = $student->monthlyAttendances->sortByDesc(fn (MonthlyAttendance $row) => $row->periode?->timestamp)->first();

        $ujikomScores = $student->examScores
            ->filter(fn (ExamScore $score): bool => $score->nilai !== null
                && $score->examType?->kategori === AssessmentCategory::UJIKOM);
        $ujikom = $ujikomScores->isEmpty()
            ? null
            : $ujikomScores->avg(fn (ExamScore $score) => (float) $score->nilai);

        return [
            'id' => 'siswa-'.$student->nis,
            'nim' => $student->nis,
            'nama' => $student->nama,
            'kelamin' => $student->jenis_kelamin?->value,
            'alamat' => (string) $student->alamat,
            'ttl' => (string) $student->ttl,
            'sekolahAsal' => (string) $student->sekolah_asal,
            'nomorTelepon' => (string) $student->no_hp,
            'tanggalDaftar' => $student->tanggal_masuk?->toDateString() ?? '',
            'kelas' => $student->schoolClass?->nama ?? 'Belum Ada Kelas',
            'status' => $student->status?->value ?? 'Aktif',
            'statusKeberadaan' => $student->status_keberadaan?->value,
            'kodeLpk' => $student->kode_lpk,
            'angkatan' => $student->angkatan,
            'noUrut' => $student->no_urut,
            'tanggalLulusJob' => $student->tanggal_lulus_job?->toDateString(),
            'dokumen' => [
                'pasFoto' => $student->dok_pas_foto,
                'ktp' => $student->dok_ktp,
                'akta' => $student->dok_akta,
                'ijazah' => $student->dok_ijazah,
                'suratIzinOrtu' => $student->dok_surat_izin_ortu,
                'mcu1' => $student->dok_mcu1,
            ],
            'presensi' => [
                'bulan' => $latestMonthly?->periode?->locale('id')->translatedFormat('F Y') ?? '-',
                'totalHari' => $latestMonthly?->total_hari ?? 0,
                'hadir' => $latestMonthly?->hadir ?? 0,
                'sakit' => $latestMonthly?->sakit ?? 0,
                'izin' => $latestMonthly?->izin ?? 0,
                'alpa' => $latestMonthly?->alpha ?? 0,
            ],
            'pelanggaran' => $student->violations->map(fn (Violation $violation): array => [
                'id' => 'pelanggaran-'.$violation->id,
                'tanggal' => $violation->tanggal?->toDateString(),
                'jenisPelanggaran' => $violation->jenis_pelanggaran,
                'poin' => $violation->poin,
                'tindakan' => (string) $violation->tindakan,
                'jangkaWaktu' => (string) $violation->jangka_waktu,
                'statusTindakan' => $violation->status_tindakan?->value ?? 'Sedang Berjalan',
                'buktiUrl' => $violation->bukti_path,
                'keteranganBukti' => $violation->keterangan_bukti,
            ])->values()->all(),
            'ujianMingguan' => ['minggu1' => null, 'minggu2' => null, 'minggu3' => null, 'minggu4' => null],
            'ujianKompetensi' => [
                'nilai' => $ujikom !== null ? round($ujikom, 2) : null,
                'periode' => 'Ujian Kompetensi',
            ],
            'fisikLari' => $student->runningSessions->map(fn (RunningSession $session): array => [
                'minggu' => $session->minggu,
                'tanggal' => $session->tanggal?->toDateString(),
                'jarakKm' => (float) $session->jarak_km,
                'waktuMenit' => (float) $session->waktu_menit,
                'kecepatanKmh' => (float) $session->kecepatan_kmh,
                'catatan' => $session->catatan,
            ])->values()->all(),
            'jft' => [
                'poin' => $student->jft?->poin ?? 0,
                'tanggalUjian' => $student->jft?->tanggal_ujian?->toDateString(),
                'nomorRegistrasi' => $student->jft?->nomor_registrasi,
            ],
            'job' => [
                'status' => $student->job?->status?->value ?? 'Belum Ikut',
                'so' => (string) $student->job?->so,
                'jenisPekerjaan' => (string) $student->job?->jenis_pekerjaan,
                'penempatan' => (string) $student->job?->penempatan,
                'namaPerusahaan' => $student->job?->nama_perusahaan,
                'tanggalInterview' => $student->job?->tanggal_interview?->toDateString(),
            ],
            'catatan' => $student->catatan,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function readFile(string $path): array
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('Berkas backup tidak dapat dibaca.');
        }

        $payload = json_decode($contents, true);

        if (! is_array($payload)) {
            throw new RuntimeException('Berkas backup bukan JSON yang valid.');
        }

        if (($payload['format'] ?? null) !== self::FORMAT) {
            throw new RuntimeException('Format backup bukan mitsu-in-backup. Gunakan menu Impor Siswa untuk backup Sispensi.');
        }

        if (! in_array((int) ($payload['version'] ?? 0), [1, self::VERSION], true)) {
            throw new RuntimeException('Versi backup tidak didukung.');
        }

        if (! is_array($payload['students'] ?? null)) {
            throw new RuntimeException('Struktur backup tidak lengkap: daftar siswa tidak ditemukan.');
        }

        return $payload;
    }

    /**
     * Klasifikasi data backup terhadap isi database saat ini (FR-BAK-002).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function preview(array $payload): array
    {
        $this->assertPayload($payload);

        $existing = Student::withTrashed()->withoutGlobalScope(Student::VISIBILITY_SCOPE)->get()->keyBy(fn (Student $student) => mb_strtolower(trim((string) $student->nis)));
        $classNames = SchoolClass::query()->pluck('nama', 'id')->all();
        $rows = [];
        $counts = ['baru' => 0, 'identik' => 0, 'konflik' => 0];

        foreach ($payload['students'] as $row) {
            $nis = trim((string) ($row['nis'] ?? ''));
            if ($nis === '') {
                continue;
            }

            $current = $existing->get(mb_strtolower($nis));
            $status = 'baru';

            if ($current) {
                $status = $this->studentDiffers($current, $row, $classNames) ? 'konflik' : 'identik';
            }

            $counts[$status]++;
            $rows[] = [
                'nis' => $nis,
                'nama' => (string) ($row['nama'] ?? ''),
                'kelas' => (string) ($row['kelas'] ?? ''),
                'status' => $status,
            ];
        }

        return [
            'version' => (int) ($payload['version'] ?? 0),
            'counts' => $counts,
            'students' => $rows,
            'totals' => [
                'classes' => count($payload['classes'] ?? []),
                'exam_types' => count($payload['exam_types'] ?? []),
                'students' => count($payload['students'] ?? []),
                'exam_scores' => count($payload['exam_scores'] ?? []),
                'chapter_scores' => count($payload['chapter_scores'] ?? []),
                'violations' => count($payload['violations'] ?? []),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function import(array $payload, array $options = []): array
    {
        $this->assertPayload($payload);

        $version = (int) ($payload['version'] ?? 0);
        $overwrite = (bool) ($options['overwrite_conflicts'] ?? false);

        $stats = ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'gagal' => 0, 'rincian' => [], 'versi' => $version];

        DB::transaction(function () use ($payload, $version, $overwrite, &$stats): void {
            $this->importBranding(is_array($payload['branding'] ?? null) ? $payload['branding'] : null);
            $classes = $this->importClasses($payload['classes'] ?? [], $stats);

            if ($version === 1) {
                $this->importLegacy($payload, $classes, $stats, $overwrite);

                return;
            }

            $this->importVersions($payload, $classes, $stats, $overwrite);
        });

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertPayload(array $payload): void
    {
        if (($payload['format'] ?? null) !== self::FORMAT || ! in_array((int) ($payload['version'] ?? 0), [1, self::VERSION], true)) {
            throw new RuntimeException('Format atau versi backup tidak didukung.');
        }

        if (! is_array($payload['students'] ?? null)) {
            throw new RuntimeException('Struktur backup tidak lengkap: daftar siswa tidak ditemukan.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, SchoolClass>  $classes
     * @param  array<string, mixed>  $stats
     */
    private function importVersions(array $payload, array $classes, array &$stats, bool $overwrite): void
    {
        $this->importPeriods($payload['assessment_periods'] ?? [], $stats);
        $examTypes = $this->importExamTypes($payload['exam_types'] ?? [], $classes, $stats);
        [$students, $statuses] = $this->importStudents($payload['students'] ?? [], $classes, $stats, $overwrite, true);

        $this->importExamScoresV2($payload['exam_scores'] ?? [], $students, $examTypes, $classes, $statuses, $stats);
        $this->importChapterScoresV2($payload['chapter_scores'] ?? [], $students, $statuses, $stats);
        $this->restoreStudentStatuses($students, $statuses);

        $this->importAttendances($payload['student_attendances'] ?? [], $students, $stats);
        $this->importMonthlyAttendances($payload['monthly_attendances'] ?? [], $students, $stats);
        $this->importViolationTypes($payload['violation_types'] ?? [], $stats);
        $this->importViolations($payload['violations'] ?? [], $students, $stats);
        $this->importRunning($payload['running_sessions'] ?? [], $students, $stats);
        $this->importJft($payload['jft_achievements'] ?? [], $students, $stats);
        $this->importJob($payload['job_achievements'] ?? [], $students, $stats);
    }

    /**
     * Impor backup format lama (versi 1) dengan memetakan Ujikom global ke Ujikom kelas siswa.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, SchoolClass>  $classes
     * @param  array<string, mixed>  $stats
     */
    private function importLegacy(array $payload, array $classes, array &$stats, bool $overwrite): void
    {
        $this->importPeriods($payload['assessment_periods'] ?? [], $stats);

        $legacyRows = $payload['exam_types'] ?? [];
        $globalUjikomByKode = [];
        $legacyGrades = [];
        foreach ($legacyRows as $row) {
            if (($row['kategori'] ?? null) === 'ujikom' && empty($row['kelas'])) {
                $index = count($globalUjikomByKode);
                if ($index < 2) {
                    $globalUjikomByKode[$row['kode'] ?? ''] = $index + 1;
                }
            }
        }

        $classTypes = [];
        foreach ($legacyRows as $row) {
            $kategori = (string) ($row['kategori'] ?? '');
            $kode = trim((string) ($row['kode'] ?? ''));
            $kelas = $row['kelas'] ?? null;
            $legacyGrades[$kode] = $row;

            if ($kode === '' || ! in_array($kategori, ['ujikom', 'shiken'], true) || ! $kelas || ! isset($classes[$kelas])) {
                $stats['dilewati']++;

                continue;
            }

            $class = $classes[$kelas];
            if ($kategori === 'ujikom') {
                $slot = (int) ($row['slot'] ?? 0);
                if (! in_array($slot, [1, 2], true)) {
                    $slot = $globalUjikomByKode[$kode] ?? null;
                }
                if (! $slot) {
                    $stats['dilewati']++;

                    continue;
                }
                $type = ExamType::query()->updateOrCreate(
                    ['kelas_id' => $class->id, 'kategori' => 'ujikom', 'slot' => $slot],
                    [
                        'kode' => $kode,
                        'label' => $row['label'] ?? 'Ujikom '.$slot,
                        'urutan' => $slot,
                        'bab_awal' => $row['bab_awal'] ?? null,
                        'bab_akhir' => $row['bab_akhir'] ?? null,
                        'max_remedial' => 2,
                        'aktif' => (bool) ($row['aktif'] ?? true),
                    ],
                );
            } else {
                $type = ExamType::query()->updateOrCreate(
                    ['kelas_id' => $class->id, 'kategori' => 'shiken', 'kode' => $kode],
                    [
                        'slot' => null,
                        'label' => $row['label'] ?? $kode,
                        'urutan' => $row['urutan'] ?? 1,
                        'bab_awal' => $row['bab_awal'] ?? null,
                        'bab_akhir' => $row['bab_akhir'] ?? null,
                        'max_remedial' => 0,
                        'aktif' => (bool) ($row['aktif'] ?? true),
                    ],
                );
            }

            $legacyGrades[$kode] = ['type_id' => $type->id];
            $classTypes[$kelas.'|'.$kode] = $type;
            $this->count($type, $stats);
        }

        [$students, $statuses] = $this->importStudents($payload['students'] ?? [], $classes, $stats, $overwrite, true);

        // Legacy exam scores: match by class + kode, or global ujikom slot.
        $scoreRows = $payload['exam_scores'] ?? [];
        usort($scoreRows, fn ($a, $b) => ((int) ($a['percobaan'] ?? 0)) <=> ((int) ($b['percobaan'] ?? 0)));
        foreach ($scoreRows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            if (! $student) {
                $stats['dilewati']++;

                continue;
            }
            $nested = $legacyGrades[$row['exam_type_kode'] ?? ''] ?? [];
            $type = null;
            $kelasNama = $row['kelas'] ?? array_search($student->kelas_id, array_map(fn ($class) => $class->id, $classes), true);

            if (isset($nested['type_id'])) {
                $type = ExamType::find($nested['type_id']);
            } elseif (isset($classTypes[$kelasNama.'|'.$row['exam_type_kode']])) {
                $type = $classTypes[$kelasNama.'|'.$row['exam_type_kode']];
            } elseif (($row['exam_type_kategori'] ?? null) === 'ujikom') {
                $slot = $globalUjikomByKode[$row['exam_type_kode'] ?? ''] ?? null;
                if ($slot && $student->kelas_id) {
                    $type = ExamType::query()
                        ->where('kelas_id', $student->kelas_id)
                        ->where('kategori', 'ujikom')
                        ->where('slot', $slot)
                        ->first();
                }
            }

            if (! $type || (int) $type->kelas_id !== (int) $student->kelas_id) {
                $stats['dilewati']++;

                continue;
            }

            $score = ExamScore::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'exam_type_id' => $type->id,
                    'percobaan' => (int) ($row['percobaan'] ?? 0),
                ],
                ['nilai' => $row['nilai'] ?? null],
            );
            $this->count($score, $stats);
        }

        $chapterRows = $payload['chapter_scores'] ?? [];
        foreach ($chapterRows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            $kategori = $row['kategori'] ?? null;
            if (! $student || ! in_array($kategori, ['kanji', 'kotoba'], true)) {
                $stats['dilewati']++;

                continue;
            }
            $score = ChapterScore::query()->updateOrCreate(
                ['student_id' => $student->id, 'kategori' => $kategori, 'bab' => (int) ($row['bab'] ?? 0)],
                ['nilai' => $row['nilai'] ?? null],
            );
            $this->count($score, $stats);
        }

        $this->restoreStudentStatuses($students, $statuses);

        $this->importAttendances($payload['student_attendances'] ?? [], $students, $stats);
        $this->importMonthlyAttendances($payload['monthly_attendances'] ?? [], $students, $stats);
        $this->importViolationTypes($payload['violation_types'] ?? [], $stats);
        $this->importViolations($payload['violations'] ?? [], $students, $stats);
        $this->importRunning($payload['running_sessions'] ?? [], $students, $stats);
        $this->importJft($payload['jft_achievements'] ?? [], $students, $stats);
        $this->importJob($payload['job_achievements'] ?? [], $students, $stats);
    }

    /**
     * @param  array<int, array<string, mixed>>  $classes
     * @return array<string, SchoolClass>
     */
    private function importClasses(array $classes, array &$stats): array
    {
        $map = [];

        foreach ($classes as $row) {
            $nama = trim((string) ($row['nama'] ?? ''));
            if ($nama === '') {
                $stats['dilewati']++;

                continue;
            }

            $class = SchoolClass::query()->updateOrCreate(
                ['nama' => $nama],
                [
                    'tanggal_mulai' => $row['tanggal_mulai'] ?? null,
                    'tanggal_selesai' => $row['tanggal_selesai'] ?? null,
                    'status' => in_array($row['status'] ?? 'aktif', ['aktif', 'selesai'], true) ? ($row['status'] ?? 'aktif') : 'aktif',
                    'keterangan' => $row['keterangan'] ?? null,
                ],
            );

            $this->count($class, $stats);
            $map[$nama] = $class;
        }

        foreach (SchoolClass::query()->get() as $existing) {
            $map[$existing->nama] ??= $existing;
        }

        return $map;
    }

    /**
     * @param  array<int, array<string, mixed>>  $periods
     */
    private function importPeriods(array $periods, array &$stats): void
    {
        foreach ($periods as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                $stats['dilewati']++;

                continue;
            }

            $period = AssessmentPeriod::query()->updateOrCreate(
                ['label' => $label],
                [
                    'urutan' => $row['urutan'] ?? 0,
                    'status' => $row['status'] ?? 'berjalan',
                    'locked_at' => $row['locked_at'] ?? null,
                    'catatan' => $row['catatan'] ?? null,
                ],
            );
            $this->count($period, $stats);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $types
     * @param  array<string, SchoolClass>  $classes
     * @return array<string, ExamType>
     */
    private function importExamTypes(array $types, array $classes, array &$stats): array
    {
        $map = [];

        // Ujikom first (auto-created slots), then Shiken in sequence order.
        usort($types, function ($a, $b) {
            $order = ['ujikom' => 0, 'shiken' => 1];

            return ($order[$a['kategori'] ?? ''] ?? 9) <=> ($order[$b['kategori'] ?? ''] ?? 9)
                ?: ((int) ($a['urutan'] ?? 0)) <=> ((int) ($b['urutan'] ?? 0));
        });

        foreach ($types as $row) {
            $kategori = (string) ($row['kategori'] ?? '');
            $kode = trim((string) ($row['kode'] ?? ''));
            $kelas = $row['kelas'] ?? null;

            if (! in_array($kategori, ['ujikom', 'shiken'], true) || $kode === '' || ! $kelas || ! isset($classes[$kelas])) {
                $stats['dilewati']++;

                continue;
            }

            $class = $classes[$kelas];

            try {
                if ($kategori === 'ujikom') {
                    $slot = (int) ($row['slot'] ?? 0);
                    if (! in_array($slot, [1, 2], true)) {
                        $slot = 1;
                    }
                    $type = ExamType::query()->updateOrCreate(
                        ['kelas_id' => $class->id, 'kategori' => 'ujikom', 'slot' => $slot],
                        [
                            'kode' => $kode,
                            'label' => $row['label'] ?? 'Ujikom '.$slot,
                            'urutan' => $slot,
                            'bab_awal' => $row['bab_awal'] ?? null,
                            'bab_akhir' => $row['bab_akhir'] ?? null,
                            'max_remedial' => 2,
                            'aktif' => (bool) ($row['aktif'] ?? true),
                        ],
                    );
                } else {
                    $type = ExamType::query()->updateOrCreate(
                        ['kelas_id' => $class->id, 'kategori' => 'shiken', 'kode' => $kode],
                        [
                            'slot' => null,
                            'label' => $row['label'] ?? $kode,
                            'urutan' => $row['urutan'] ?? 1,
                            'bab_awal' => $row['bab_awal'] ?? null,
                            'bab_akhir' => $row['bab_akhir'] ?? null,
                            'max_remedial' => 0,
                            'aktif' => (bool) ($row['aktif'] ?? true),
                        ],
                    );
                }
            } catch (\Throwable $exception) {
                report($exception);
                $stats['gagal']++;

                continue;
            }

            $this->count($type, $stats);
            $map[$kelas.'|'.$kategori.'|'.$kode] = $type;
        }

        return $map;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, SchoolClass>  $classes
     * @return array{0: array<string, Student>, 1: array<int, string|null>}
     */
    private function importStudents(array $rows, array $classes, array &$stats, bool $overwrite, bool $deferStatus): array
    {
        $map = [];
        $statuses = [];
        $existingByNis = Student::withTrashed()->withoutGlobalScope(Student::VISIBILITY_SCOPE)->with('branch')->get()->keyBy(fn (Student $student) => mb_strtolower(trim((string) $student->nis)));
        $classNames = SchoolClass::query()->pluck('nama', 'id')->all();
        $branchMap = Branch::query()
            ->get(['id', 'nama'])
            ->mapWithKeys(fn (Branch $branch): array => [mb_strtolower(trim((string) $branch->nama)) => $branch->id])
            ->all();
        $defaultBranchId = Branch::query()->where('nama', 'MITSU BATANG')->value('id')
            ?? Branch::query()->orderBy('id')->value('id');

        foreach ($rows as $row) {
            $nis = trim((string) ($row['nis'] ?? ''));
            if ($nis === '' || empty($row['nama'])) {
                $stats['dilewati']++;

                continue;
            }

            $existing = $existingByNis->get(mb_strtolower($nis));

            if ($existing) {
                // Data identik selalu dilewati; konflik hanya ditimpa dengan opsi eksplisit.
                if (! $overwrite || ! $this->studentDiffers($existing, $row, $classNames)) {
                    $stats['dilewati']++;
                    $map[$nis] = $existing;
                    $statuses[$existing->id] = $existing->status?->value;

                    continue;
                }
            }

            $kelas = $row['kelas'] ?? null;
            $student = $existing ?: new Student(['nis' => $nis]);
            $exists = $student->exists;
            $targetStatus = $row['status'] ?? 'Aktif';
            $cabang = trim((string) ($row['cabang'] ?? ''));
            $branchId = $cabang !== ''
                ? ($branchMap[mb_strtolower($cabang)] ?? $existing?->branch_id ?? $defaultBranchId)
                : ($existing?->branch_id ?? $defaultBranchId);

            $student->fill([
                'kode_lpk' => $row['kode_lpk'] ?? null,
                'angkatan' => $row['angkatan'] ?? null,
                'no_urut' => $row['no_urut'] ?? null,
                'nama' => $row['nama'],
                'jenis_kelamin' => $row['jenis_kelamin'] ?? 'Laki-laki',
                'ttl' => $row['ttl'] ?? null,
                'alamat' => $row['alamat'] ?? null,
                'sekolah_asal' => $row['sekolah_asal'] ?? null,
                'no_hp' => $row['no_hp'] ?? null,
                'kelas_id' => $kelas && isset($classes[$kelas]) ? $classes[$kelas]->id : null,
                'branch_id' => $branchId,
                'tanggal_masuk' => $row['tanggal_masuk'] ?? null,
                'tanggal_lulus_job' => $row['tanggal_lulus_job'] ?? null,
                'status' => $deferStatus ? 'Aktif' : $targetStatus,
                'status_keberadaan' => $row['status_keberadaan'] ?? null,
                'dok_pas_foto' => $row['dok_pas_foto'] ?? null,
                'dok_ktp' => $row['dok_ktp'] ?? null,
                'dok_akta' => $row['dok_akta'] ?? null,
                'dok_ijazah' => $row['dok_ijazah'] ?? null,
                'dok_surat_izin_ortu' => $row['dok_surat_izin_ortu'] ?? null,
                'dok_mcu1' => $row['dok_mcu1'] ?? null,
                'catatan' => $row['catatan'] ?? null,
            ]);

            $student->save();

            if (! empty($row['deleted_at']) && ! $student->trashed()) {
                $student->delete();
            } elseif (empty($row['deleted_at']) && $student->trashed()) {
                $student->restore();
            }

            $exists ? $stats['diperbarui']++ : $stats['dibuat']++;
            $map[$nis] = $student;
            $statuses[$student->id] = $targetStatus;
            $existingByNis->put(mb_strtolower($nis), $student);
        }

        return [$map, $statuses];
    }

    /**
     * @param  array<int, string|null>  $statuses
     */
    private function restoreStudentStatuses(array $students, array $statuses): void
    {
        foreach ($students as $student) {
            $status = $statuses[$student->id] ?? null;
            if ($status !== null && $student->status?->value !== $status) {
                Student::withTrashed()->withoutGlobalScope(Student::VISIBILITY_SCOPE)->whereKey($student->id)->update(['status' => $status]);
                $student->status = StudentStatus::tryFrom($status);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, Student>  $students
     * @param  array<string, ExamType>  $types
     * @param  array<string, SchoolClass>  $classes
     * @param  array<int, string|null>  $statuses
     */
    private function importExamScoresV2(array $rows, array $students, array $types, array $classes, array $statuses, array &$stats): void
    {
        usort($rows, fn ($a, $b) => ((int) ($a['percobaan'] ?? 0)) <=> ((int) ($b['percobaan'] ?? 0)));

        foreach ($rows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            $kelas = $row['kelas'] ?? null;
            $type = $types[($kelas ?? '').'|'.($row['exam_type_kategori'] ?? '').'|'.($row['exam_type_kode'] ?? '')] ?? null;

            if (! $student || ! $type || (int) $type->kelas_id !== (int) $student->kelas_id) {
                $stats['dilewati']++;

                continue;
            }

            $score = ExamScore::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'exam_type_id' => $type->id,
                    'percobaan' => (int) ($row['percobaan'] ?? 0),
                ],
                ['nilai' => $row['nilai'] ?? null],
            );

            $this->count($score, $stats);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, Student>  $students
     * @param  array<int, string|null>  $statuses
     */
    private function importChapterScoresV2(array $rows, array $students, array $statuses, array &$stats): void
    {
        foreach ($rows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            $kategori = $row['kategori'] ?? null;

            if (! $student || ! in_array($kategori, ['kanji', 'kotoba'], true)) {
                $stats['dilewati']++;

                continue;
            }

            $score = ChapterScore::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'kategori' => $kategori,
                    'bab' => (int) ($row['bab'] ?? 0),
                ],
                ['nilai' => $row['nilai'] ?? null],
            );

            $this->count($score, $stats);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, Student>  $students
     */
    private function importAttendances(array $rows, array $students, array &$stats): void
    {
        foreach ($rows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            if (! $student || empty($row['tanggal'])) {
                $stats['dilewati']++;

                continue;
            }
            $attendance = StudentAttendance::query()->updateOrCreate(
                ['student_id' => $student->id, 'tanggal' => $row['tanggal']],
                ['status' => $row['status'] ?? 'hadir', 'sumber' => $row['sumber'] ?? 'manual', 'catatan' => $row['catatan'] ?? null],
            );
            $this->count($attendance, $stats);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, Student>  $students
     */
    private function importMonthlyAttendances(array $rows, array $students, array &$stats): void
    {
        foreach ($rows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            if (! $student || empty($row['periode'])) {
                $stats['dilewati']++;

                continue;
            }
            $attendance = MonthlyAttendance::query()->updateOrCreate(
                ['student_id' => $student->id, 'periode' => $row['periode']],
                [
                    'total_hari' => $row['total_hari'] ?? 0,
                    'hadir' => $row['hadir'] ?? 0,
                    'sakit' => $row['sakit'] ?? 0,
                    'izin' => $row['izin'] ?? 0,
                    'darurat' => $row['darurat'] ?? 0,
                    'alpha' => $row['alpha'] ?? 0,
                    'catatan' => $row['catatan'] ?? null,
                ],
            );
            $this->count($attendance, $stats);
        }
    }

    private function importViolationTypes(array $rows, array &$stats): void
    {
        foreach ($rows as $row) {
            $nama = trim((string) ($row['nama'] ?? ''));
            if ($nama === '') {
                $stats['dilewati']++;

                continue;
            }
            $type = ViolationType::query()->updateOrCreate(
                ['nama' => $nama],
                ['poin' => $row['poin'] ?? 0, 'aktif' => (bool) ($row['aktif'] ?? true)],
            );
            $this->count($type, $stats);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, Student>  $students
     */
    private function importViolations(array $rows, array $students, array &$stats): void
    {
        foreach ($rows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            if (! $student || empty($row['tanggal']) || empty($row['jenis_pelanggaran'])) {
                $stats['dilewati']++;

                continue;
            }
            $violation = Violation::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'tanggal' => $row['tanggal'],
                    'jenis_pelanggaran' => $row['jenis_pelanggaran'],
                ],
                [
                    'poin' => $row['poin'] ?? 0,
                    'tindakan' => $row['tindakan'] ?? null,
                    'jangka_waktu' => $row['jangka_waktu'] ?? null,
                    'status_tindakan' => $row['status_tindakan'] ?? 'Sedang Berjalan',
                    'bukti_path' => $row['bukti_path'] ?? null,
                    'keterangan_bukti' => $row['keterangan_bukti'] ?? null,
                ],
            );
            $this->count($violation, $stats);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, Student>  $students
     */
    private function importRunning(array $rows, array $students, array &$stats): void
    {
        foreach ($rows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            if (! $student || empty($row['tanggal']) || empty($row['minggu'])) {
                $stats['dilewati']++;

                continue;
            }
            $session = RunningSession::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'bulan' => Carbon::parse($row['tanggal'])->startOfMonth()->toDateString(),
                    'minggu' => $row['minggu'],
                ],
                [
                    'tanggal' => $row['tanggal'],
                    'jarak_km' => $row['jarak_km'] ?? 0,
                    'waktu_menit' => $row['waktu_menit'] ?? 0,
                    'catatan' => $row['catatan'] ?? null,
                ],
            );
            $this->count($session, $stats);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, Student>  $students
     */
    private function importJft(array $rows, array $students, array &$stats): void
    {
        foreach ($rows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            if (! $student) {
                $stats['dilewati']++;

                continue;
            }
            $jft = JftAchievement::query()->updateOrCreate(
                ['student_id' => $student->id],
                [
                    'poin' => $row['poin'] ?? 0,
                    'tanggal_ujian' => $row['tanggal_ujian'] ?? null,
                    'nomor_registrasi' => $row['nomor_registrasi'] ?? null,
                ],
            );
            $this->count($jft, $stats);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, Student>  $students
     */
    private function importJob(array $rows, array $students, array &$stats): void
    {
        foreach ($rows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            if (! $student) {
                $stats['dilewati']++;

                continue;
            }
            $job = JobAchievement::query()->updateOrCreate(
                ['student_id' => $student->id],
                [
                    'status' => $row['status'] ?? 'Belum Ikut',
                    'so' => $row['so'] ?? null,
                    'jenis_pekerjaan' => $row['jenis_pekerjaan'] ?? null,
                    'penempatan' => $row['penempatan'] ?? null,
                    'nama_perusahaan' => $row['nama_perusahaan'] ?? null,
                    'tanggal_interview' => $row['tanggal_interview'] ?? null,
                ],
            );
            $this->count($job, $stats);
        }
    }

    private function importBranding(?array $data): void
    {
        if (! is_array($data) || empty($data['app_name'])) {
            return;
        }
        $this->branding->update([
            'app_name' => $data['app_name'],
            'app_subname' => $data['app_subname'] ?? '',
        ]);
    }

    private function count(mixed $model, array &$stats): void
    {
        $model->wasRecentlyCreated ? $stats['dibuat']++ : $stats['diperbarui']++;
    }

    /**
     * @param  array<int, string>  $classNames
     */
    private function studentDiffers(Student $student, array $row, array $classNames): bool
    {
        $currentClass = $student->kelas_id ? ($classNames[$student->kelas_id] ?? null) : null;

        $pairs = [
            'nama' => $student->nama,
            'jenis_kelamin' => $student->jenis_kelamin?->value,
            'ttl' => $student->ttl,
            'alamat' => $student->alamat,
            'sekolah_asal' => $student->sekolah_asal,
            'no_hp' => $student->no_hp,
            'kelas' => $currentClass,
            'tanggal_masuk' => $student->tanggal_masuk?->toDateString(),
            'tanggal_lulus_job' => $student->tanggal_lulus_job?->toDateString(),
            'status' => $student->status?->value,
            'status_keberadaan' => $student->status_keberadaan?->value,
            'kode_lpk' => $student->kode_lpk,
            'angkatan' => $student->angkatan,
            'no_urut' => $student->no_urut,
            'catatan' => $student->catatan,
            'dok_pas_foto' => $student->dok_pas_foto,
            'dok_ktp' => $student->dok_ktp,
            'dok_akta' => $student->dok_akta,
            'dok_ijazah' => $student->dok_ijazah,
            'dok_surat_izin_ortu' => $student->dok_surat_izin_ortu,
            'dok_mcu1' => $student->dok_mcu1,
        ];

        $incomingCabang = trim((string) ($row['cabang'] ?? ''));

        if ($incomingCabang !== '' && strcasecmp($incomingCabang, (string) ($student->branch?->nama ?? '')) !== 0) {
            return true;
        }

        foreach ($pairs as $key => $current) {
            $incoming = $row[$key] ?? null;
            if ($incoming === '' && $current === null) {
                continue;
            }
            if ((string) ($current ?? '') !== (string) ($incoming ?? '')) {
                if ($key === 'jenis_kelamin' && ($incoming ?? 'Laki-laki') === ($current ?? 'Laki-laki')) {
                    continue;
                }
                if ($key === 'status' && ($incoming ?? 'Aktif') === ($current ?? 'Aktif')) {
                    continue;
                }

                return true;
            }
        }

        return false;
    }
}
