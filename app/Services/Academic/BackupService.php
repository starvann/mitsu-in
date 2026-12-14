<?php

namespace App\Services\Academic;

use App\Enums\AssessmentCategory;
use App\Models\AssessmentPeriod;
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

    public const VERSION = 1;

    public const SISPENSI_FORMAT = 'sispensi-local-backup';

    public function __construct(private BrandingService $branding) {}

    /**
     * @return array<string, mixed>
     */
    public function export(): array
    {
        $classes = SchoolClass::query()->orderBy('nama')->get();
        $periods = AssessmentPeriod::query()->orderBy('urutan')->orderBy('id')->get();
        $examTypes = ExamType::query()->with('schoolClass')->orderBy('kategori')->orderBy('kode')->get();
        $students = Student::query()->withTrashed()->with(['schoolClass', 'jft', 'job'])->orderBy('nis')->get();

        $studentIds = $students->pluck('id');

        $examScores = ExamScore::query()
            ->with(['student:id,nis', 'examType:id,kategori,kode', 'period:id,label'])
            ->whereIn('student_id', $studentIds)
            ->get();

        $chapterScores = ChapterScore::query()
            ->with(['student:id,nis', 'period:id,label'])
            ->whereIn('student_id', $studentIds)
            ->get();

        $attendances = StudentAttendance::query()
            ->with('student:id,nis')
            ->whereIn('student_id', $studentIds)
            ->orderBy('tanggal')
            ->get();

        $monthly = MonthlyAttendance::query()
            ->with('student:id,nis')
            ->whereIn('student_id', $studentIds)
            ->orderBy('periode')
            ->get();

        $violations = Violation::query()
            ->with('student:id,nis')
            ->whereIn('student_id', $studentIds)
            ->orderBy('tanggal')
            ->get();

        $running = RunningSession::query()
            ->with('student:id,nis')
            ->whereIn('student_id', $studentIds)
            ->orderBy('tanggal')
            ->get();

        $jft = JftAchievement::query()
            ->with('student:id,nis')
            ->whereIn('student_id', $studentIds)
            ->get();

        $job = JobAchievement::query()
            ->with('student:id,nis')
            ->whereIn('student_id', $studentIds)
            ->get();

        $payload = [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exportedAt' => now()->toIso8601String(),
            'appVersion' => (string) config('app.version', '1.0'),
            'note' => 'Backup akademik Mitsu-in. Tidak berisi akun, password, sesi, atau berkas bukti fisik; hanya path dokumen.',
            'branding' => Arr::only($this->branding->settings(), ['app_name', 'app_subname', 'logo_path']),
            'classes' => $classes->map(fn (SchoolClass $class): array => [
                'nama' => $class->nama,
                'tanggal_mulai' => $class->tanggal_mulai?->toDateString(),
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
                'kelompok_impor' => $student->kelompok_impor,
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
                'period_label' => $score->period?->label,
                'percobaan' => $score->percobaan,
                'nilai' => $score->nilai !== null ? (float) $score->nilai : null,
            ])->filter(fn (array $row): bool => $row['nis'] && $row['exam_type_kode'] && $row['period_label'])->values()->all(),
            'chapter_scores' => $chapterScores->map(fn (ChapterScore $score): array => [
                'nis' => $score->student?->nis,
                'kategori' => $score->kategori?->value,
                'period_label' => $score->period?->label,
                'bab' => $score->bab,
                'nilai' => $score->nilai !== null ? (float) $score->nilai : null,
            ])->filter(fn (array $row): bool => $row['nis'] && $row['period_label'])->values()->all(),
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
     * Export in the legacy Sispensi local-backup shape for interoperability.
     *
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
                'examScores.period',
            ])
            ->orderBy('nis')
            ->get();

        $activeStudents = $students->map(fn (Student $student): array => $this->sispensiStudent($student))->values()->all();

        return [
            'format' => self::SISPENSI_FORMAT,
            'version' => 1,
            'exportedAt' => now()->toIso8601String(),
            'note' => 'Ekspor kompatibel Sispensi. Nilai mingguan legacy tidak tersedia di model periode/bab Mitsu-in sehingga dikosongkan. Tidak berisi PIN, password, atau sesi autentikasi.',
            'studentCount' => count($activeStudents),
            'localStorage' => [
                'lpk_penilaian_siswa_data_v3' => $activeStudents,
            ],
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

        $latestUjikomPeriod = $ujikomScores
            ->sortByDesc(fn (ExamScore $score) => $score->period?->urutan ?? 0)
            ->first()?->period;

        $ujikom = $latestUjikomPeriod
            ? $ujikomScores->where('period_id', $latestUjikomPeriod->id)->avg(fn (ExamScore $score) => (float) $score->nilai)
            : null;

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
            'ujianMingguan' => [
                'minggu1' => null,
                'minggu2' => null,
                'minggu3' => null,
                'minggu4' => null,
            ],
            'ujianKompetensi' => [
                'nilai' => $ujikom !== null ? round($ujikom, 2) : null,
                'periode' => $latestUjikomPeriod?->label ?? 'Ujian Kompetensi',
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

        if ((int) ($payload['version'] ?? 0) !== self::VERSION) {
            throw new RuntimeException('Versi backup tidak didukung.');
        }

        if (! is_array($payload['students'] ?? null)) {
            throw new RuntimeException('Struktur backup tidak lengkap: daftar siswa tidak ditemukan.');
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function import(array $payload): array
    {
        if (($payload['format'] ?? null) !== self::FORMAT || (int) ($payload['version'] ?? 0) !== self::VERSION) {
            throw new RuntimeException('Format atau versi backup tidak didukung.');
        }

        if (! is_array($payload['students'] ?? null)) {
            throw new RuntimeException('Struktur backup tidak lengkap: daftar siswa tidak ditemukan.');
        }

        $stats = ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'gagal' => 0, 'rincian' => []];

        DB::transaction(function () use ($payload, &$stats): void {
            $this->importBranding(is_array($payload['branding'] ?? null) ? $payload['branding'] : null);
            $classes = $this->importClasses($payload['classes'] ?? [], $stats);
            $periods = $this->importPeriods($payload['assessment_periods'] ?? [], $stats);
            $examTypes = $this->importExamTypes($payload['exam_types'] ?? [], $classes, $stats);
            $students = $this->importStudents($payload['students'] ?? [], $classes, $stats);

            $this->importExamScores($payload['exam_scores'] ?? [], $students, $examTypes, $periods, $stats);
            $this->importChapterScores($payload['chapter_scores'] ?? [], $students, $periods, $stats);
            $this->importAttendances($payload['student_attendances'] ?? [], $students, $stats);
            $this->importMonthlyAttendances($payload['monthly_attendances'] ?? [], $students, $stats);
            $this->importViolationTypes($payload['violation_types'] ?? [], $stats);
            $this->importViolations($payload['violations'] ?? [], $students, $stats);
            $this->importRunning($payload['running_sessions'] ?? [], $students, $stats);
            $this->importJft($payload['jft_achievements'] ?? [], $students, $stats);
            $this->importJob($payload['job_achievements'] ?? [], $students, $stats);
        });

        return $stats;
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
                    'keterangan' => $row['keterangan'] ?? null,
                ],
            );

            $this->count($class, $stats);
            $map[$nama] = $class;
        }

        return $map;
    }

    /**
     * @param  array<int, array<string, mixed>>  $periods
     * @return array<string, AssessmentPeriod>
     */
    private function importPeriods(array $periods, array &$stats): array
    {
        $map = [];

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
            $map[$label] = $period;
        }

        return $map;
    }

    /**
     * @param  array<int, array<string, mixed>>  $types
     * @param  array<string, SchoolClass>  $classes
     * @return array<string, ExamType>
     */
    private function importExamTypes(array $types, array $classes, array &$stats): array
    {
        $map = [];

        foreach ($types as $row) {
            $kategori = (string) ($row['kategori'] ?? '');
            $kode = trim((string) ($row['kode'] ?? ''));

            if (! in_array($kategori, ['ujikom', 'shiken'], true) || $kode === '') {
                $stats['dilewati']++;

                continue;
            }

            $kelas = $row['kelas'] ?? null;

            $type = ExamType::query()->updateOrCreate(
                ['kategori' => $kategori, 'kode' => $kode],
                [
                    'kelas_id' => $kelas && isset($classes[$kelas]) ? $classes[$kelas]->id : null,
                    'label' => $row['label'] ?? $kode,
                    'urutan' => $row['urutan'] ?? 0,
                    'bab_awal' => $row['bab_awal'] ?? null,
                    'bab_akhir' => $row['bab_akhir'] ?? null,
                    'max_remedial' => $row['max_remedial'] ?? 0,
                    'aktif' => (bool) ($row['aktif'] ?? true),
                ],
            );

            $this->count($type, $stats);
            $map[$kategori.'|'.$kode] = $type;
        }

        return $map;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, SchoolClass>  $classes
     * @return array<string, Student>
     */
    private function importStudents(array $rows, array $classes, array &$stats): array
    {
        $map = [];

        foreach ($rows as $row) {
            $nis = trim((string) ($row['nis'] ?? ''));

            if ($nis === '' || empty($row['nama'])) {
                $stats['dilewati']++;

                continue;
            }

            $kelas = $row['kelas'] ?? null;
            $student = Student::query()->withTrashed()->firstOrNew(['nis' => $nis]);
            $exists = $student->exists;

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
                'kelompok_impor' => $row['kelompok_impor'] ?? null,
                'tanggal_masuk' => $row['tanggal_masuk'] ?? null,
                'tanggal_lulus_job' => $row['tanggal_lulus_job'] ?? null,
                'status' => $row['status'] ?? 'Aktif',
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
        }

        return $map;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, Student>  $students
     * @param  array<string, ExamType>  $types
     * @param  array<string, AssessmentPeriod>  $periods
     */
    private function importExamScores(array $rows, array $students, array $types, array $periods, array &$stats): void
    {
        foreach ($rows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            $type = $types[($row['exam_type_kategori'] ?? '').'|'.($row['exam_type_kode'] ?? '')] ?? null;
            $period = $periods[$row['period_label'] ?? ''] ?? null;

            if (! $student || ! $type || ! $period) {
                $stats['dilewati']++;

                continue;
            }

            $score = ExamScore::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'exam_type_id' => $type->id,
                    'period_id' => $period->id,
                    'percobaan' => $row['percobaan'] ?? 0,
                ],
                ['nilai' => $row['nilai'] ?? null],
            );

            $this->count($score, $stats);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, Student>  $students
     * @param  array<string, AssessmentPeriod>  $periods
     */
    private function importChapterScores(array $rows, array $students, array $periods, array &$stats): void
    {
        foreach ($rows as $row) {
            $student = $students[$row['nis'] ?? ''] ?? null;
            $period = $periods[$row['period_label'] ?? ''] ?? null;
            $kategori = $row['kategori'] ?? null;

            if (! $student || ! $period || ! in_array($kategori, ['kanji', 'kotoba'], true)) {
                $stats['dilewati']++;

                continue;
            }

            $score = ChapterScore::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'kategori' => $kategori,
                    'period_id' => $period->id,
                    'bab' => $row['bab'] ?? 0,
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
                [
                    'status' => $row['status'] ?? 'hadir',
                    'sumber' => $row['sumber'] ?? 'manual',
                    'catatan' => $row['catatan'] ?? null,
                ],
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

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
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

    /**
     * @param  array<string, mixed>|null  $data
     */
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
}
