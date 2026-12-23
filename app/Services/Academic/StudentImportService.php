<?php

namespace App\Services\Academic;

use App\Enums\JobStatus;
use App\Enums\StudentPresence;
use App\Enums\StudentStatus;
use App\Models\Branch;
use App\Models\JftAchievement;
use App\Models\JobAchievement;
use App\Models\SchoolClass;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Impor data siswa dari backup Sispensi (JSON) maupun spreadsheet (CSV/XLSX).
 *
 * Prinsip:
 *  - NIS adalah kunci unik.
 *  - Sel kosong tidak menimpa data lama.
 *  - Mode "tambah" hanya membuat siswa baru; mode "perbarui" membuat dan memperbarui.
 */
class StudentImportService
{
    private const HEADER_ALIASES = [
        'nama' => ['nama lengkap', 'nama', 'nama siswa'],
        'nis' => ['nis', 'nim', 'nomor induk siswa'],
        'jenis_kelamin' => ['jenis kelamin', 'jk', 'kelamin'],
        'no_hp' => ['no telpon', 'no telepon', 'no telp', 'no hp', 'no wa', 'telepon', 'nomor telepon'],
        'ttl' => ['tempat tangal lahir', 'tempat tanggal lahir', 'ttl'],
        'alamat' => ['alamat'],
        'tanggal_masuk' => ['tanggal masuk lpk', 'tanggal masuk', 'tgl masuk lpk', 'tgl masuk'],
        'tanggal_lulus_job' => ['tanggal lulus job', 'tgl lulus job', 'tanggal lulus'],
        'jenis_pekerjaan' => ['job', 'pekerjaan', 'jenis pekerjaan'],
        'status_keberadaan' => ['status', 'status keberadaan'],
        'kode_lpk' => ['lpk', 'kode lpk'],
        'angkatan' => ['thun', 'tahun', 'angkatan'],
        'no_urut' => ['no urut', 'nomor urut'],
        'kelas' => ['kelas', 'kelas resmi'],
        'dok_pas_foto' => ['pas foto', 'foto'],
        'dok_ktp' => ['ktp'],
        'dok_akta' => ['akta', 'akte', 'akta kelahiran'],
        'dok_ijazah' => ['ijazah terakhir', 'ijazah'],
        'dok_surat_izin_ortu' => ['surat ijin orang tua', 'surat izin orang tua', 'surat ijin ortu', 'surat izin ortu'],
        'dok_mcu1' => ['mcu 1', 'mcu1', 'mcu'],
        'cabang' => ['cabang', 'branch', 'lokasi'],
    ];

    private const BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function readFile(string $path, string $extension): array
    {
        $extension = strtolower($extension);

        if ($extension === 'json') {
            return $this->readBackup($path);
        }

        $matrix = match ($extension) {
            'xlsx' => (new XlsxReader)->rows($path),
            'csv' => $this->readCsv($path),
            default => throw new RuntimeException('Format berkas tidak didukung. Gunakan JSON, CSV, atau XLSX.'),
        };

        return $this->readMatrix($matrix);
    }

    public function readBackup(string $path): array
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('Berkas backup tidak dapat dibaca.');
        }

        $payload = json_decode($contents, true);

        if (! is_array($payload)) {
            throw new RuntimeException('Berkas backup bukan JSON yang valid.');
        }

        $students = $payload['activeStudents'] ?? $payload['students'] ?? null;

        if (! is_array($students)) {
            throw new RuntimeException('Struktur backup Sispensi tidak dikenali.');
        }

        $rows = [];
        foreach ($students as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $dokumen = is_array($item['dokumen'] ?? null) ? $item['dokumen'] : [];
            $job = is_array($item['job'] ?? null) ? $item['job'] : [];
            $jft = is_array($item['jft'] ?? null) ? $item['jft'] : [];

            $rows[] = [
                'baris' => $index + 1,
                'nis' => $this->text($item['nim'] ?? $item['nis'] ?? ''),
                'nama' => $this->text($item['nama'] ?? ''),
                'jenis_kelamin' => $this->normaliseGender($item['kelamin'] ?? $item['jenis_kelamin'] ?? ''),
                'ttl' => $this->text($item['ttl'] ?? ''),
                'alamat' => $this->text($item['alamat'] ?? ''),
                'sekolah_asal' => $this->text($item['sekolahAsal'] ?? $item['sekolah_asal'] ?? ''),
                'no_hp' => $this->normalisePhone($item['nomorTelepon'] ?? $item['no_hp'] ?? ''),
                'kode_lpk' => $this->text($item['kodeLpk'] ?? $item['kode_lpk'] ?? ''),
                'angkatan' => $this->text($item['angkatan'] ?? ''),
                'no_urut' => $this->text($item['noUrut'] ?? $item['no_urut'] ?? ''),
                'kelas' => $this->text($item['kelas'] ?? ''),
                'cabang' => $this->text($item['cabang'] ?? $item['branch'] ?? ''),
                'tanggal_masuk' => $this->toIsoDate($item['tanggalDaftar'] ?? $item['tanggal_masuk'] ?? null),
                'tanggal_lulus_job' => $this->toIsoDate($item['tanggalLulusJob'] ?? $item['tanggal_lulus_job'] ?? null),
                'status' => $this->normaliseStatus($item['status'] ?? ''),
                'status_keberadaan' => $this->normalisePresence($item['statusKeberadaan'] ?? $item['status_keberadaan'] ?? ''),
                'dok_pas_foto' => $this->text($dokumen['pasFoto'] ?? ''),
                'dok_ktp' => $this->text($dokumen['ktp'] ?? ''),
                'dok_akta' => $this->text($dokumen['akta'] ?? ''),
                'dok_ijazah' => $this->text($dokumen['ijazah'] ?? ''),
                'dok_surat_izin_ortu' => $this->text($dokumen['suratIzinOrtu'] ?? ''),
                'dok_mcu1' => $this->text($dokumen['mcu1'] ?? ''),
                'jenis_pekerjaan' => $this->text($job['jenisPekerjaan'] ?? ''),
                'job_status' => $this->text($job['status'] ?? ''),
                'job_so' => $this->text($job['so'] ?? ''),
                'job_penempatan' => $this->text($job['penempatan'] ?? ''),
                'jft_poin' => (int) ($jft['poin'] ?? 0),
            ];
        }

        return $this->validateRows($rows, 'backup');
    }

    public function readMatrix(array $matrix): array
    {
        $matrix = array_values($matrix);

        $headerIndex = -1;

        foreach (array_slice($matrix, 0, 15, true) as $index => $row) {
            foreach ($row as $cell) {
                if (in_array($this->normHeader($cell), self::HEADER_ALIASES['nama'], true)) {
                    $headerIndex = $index;
                    break 2;
                }
            }
        }

        if ($headerIndex < 0) {
            throw new RuntimeException('Judul kolom "Nama Lengkap" tidak ditemukan. Pastikan baris judul sama dengan template.');
        }

        $columns = [];
        foreach ($matrix[$headerIndex] as $index => $cell) {
            $header = $this->normHeader($cell);
            if ($header === '') {
                continue;
            }
            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (in_array($header, $aliases, true) && ! isset($columns[$field])) {
                    $columns[$field] = $index;
                    break;
                }
            }
        }

        if (! isset($columns['nama'])) {
            throw new RuntimeException('Kolom nama tidak ditemukan pada berkas.');
        }

        if (! isset($columns['nis']) && ! (isset($columns['kode_lpk'], $columns['angkatan'], $columns['no_urut']))) {
            throw new RuntimeException('Kolom NIS (atau gabungan LPK + THUN + NO URUT) tidak ditemukan.');
        }

        $rows = [];

        foreach (array_slice($matrix, $headerIndex + 1) as $offset => $row) {
            if ($this->isEmptyRow($row)) {
                continue;
            }

            $value = fn (string $field) => isset($columns[$field]) ? ($row[$columns[$field]] ?? '') : '';

            $nis = $this->text($value('nis'));
            $kodeLpk = $this->text($value('kode_lpk'));
            $angkatan = $this->text($value('angkatan'));
            $noUrut = $this->text($value('no_urut'));

            if ($nis === '' && $kodeLpk !== '' && $angkatan !== '' && $noUrut !== '') {
                $nis = $kodeLpk.'-'.$angkatan.'-'.str_pad($noUrut, 3, '0', STR_PAD_LEFT);
            }

            $tanggalMasuk = $this->toIsoDate($value('tanggal_masuk'));
            $tanggalLulus = $this->toIsoDate($value('tanggal_lulus_job'));
            $keberadaan = $this->normalisePresence($value('status_keberadaan'));
            $kelasEksplisit = $this->text($value('kelas'));

            $rows[] = [
                'baris' => $headerIndex + $offset + 2,
                'nis' => $nis,
                'nama' => $this->text($value('nama')),
                'jenis_kelamin' => $this->normaliseGender($value('jenis_kelamin')),
                'ttl' => $this->text($value('ttl')),
                'alamat' => $this->text($value('alamat')),
                'sekolah_asal' => $this->text($value('sekolah_asal')),
                'no_hp' => $this->normalisePhone($value('no_hp')),
                'kode_lpk' => $kodeLpk,
                'angkatan' => $angkatan,
                'no_urut' => $noUrut,
                'kelas' => $kelasEksplisit !== '' ? $kelasEksplisit : $this->kelasDariTanggal($tanggalMasuk),
                'cabang' => $this->text($value('cabang')),
                'tanggal_masuk' => $tanggalMasuk,
                'tanggal_lulus_job' => $tanggalLulus,
                'status' => $this->statusSiswaDari($keberadaan, $tanggalLulus),
                'status_keberadaan' => $keberadaan,
                'dok_pas_foto' => $this->text($value('dok_pas_foto')),
                'dok_ktp' => $this->text($value('dok_ktp')),
                'dok_akta' => $this->text($value('dok_akta')),
                'dok_ijazah' => $this->text($value('dok_ijazah')),
                'dok_surat_izin_ortu' => $this->text($value('dok_surat_izin_ortu')),
                'dok_mcu1' => $this->text($value('dok_mcu1')),
                'jenis_pekerjaan' => $this->text($value('jenis_pekerjaan')),
                'job_status' => '',
                'job_so' => '',
                'job_penempatan' => '',
                'jft_poin' => 0,
            ];
        }

        return $this->validateRows($rows, 'sheet');
    }

    public function summarise(array $rows): array
    {
        $nises = array_values(array_filter(array_column($rows, 'nis')));
        $existing = $nises === []
            ? []
            : Student::withTrashed()->withoutGlobalScope(Student::VISIBILITY_SCOPE)->whereIn('nis', $nises)->pluck('nis')->all();
        $existing = array_flip($existing);

        $baru = 0;
        $diperbarui = 0;
        foreach ($rows as $row) {
            if (isset($existing[$row['nis']])) {
                $diperbarui++;
            } else {
                $baru++;
            }
        }

        return [
            'total' => count($rows),
            'baru' => $baru,
            'diperbarui' => $diperbarui,
        ];
    }

    /**
     * Daftar kelas yang disarankan dari baris impor beserta kelas resmi yang cocok.
     *
     * @return array<int, array{nama: string, existing_id: int|null, count: int}>
     */
    public function suggestedClasses(array $rows): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $nama = $this->text($row['kelas'] ?? '');
            if ($nama === '' || strcasecmp($nama, 'Belum Ada Kelas') === 0) {
                continue;
            }
            $key = mb_strtolower($nama);
            if (! isset($grouped[$key])) {
                $grouped[$key] = ['nama' => $nama, 'count' => 0];
            }
            $grouped[$key]['count']++;
        }

        $classes = SchoolClass::query()->get(['id', 'nama']);
        $result = [];

        foreach ($grouped as $item) {
            $match = $classes->first(fn (SchoolClass $class) => mb_strtolower(trim((string) $class->nama)) === mb_strtolower($item['nama']));
            $result[] = [
                'nama' => $item['nama'],
                'existing_id' => $match?->id,
                'count' => $item['count'],
            ];
        }

        usort($result, fn ($a, $b) => strcmp($a['nama'], $b['nama']));

        return $result;
    }

    public function apply(array $rows, string $mode, ?int $userId = null): array
    {
        $stats = ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'gagal' => 0];

        DB::transaction(function () use ($rows, $mode, &$stats) {
            foreach ($rows as $row) {
                try {
                    $student = Student::withTrashed()->withoutGlobalScope(Student::VISIBILITY_SCOPE)->where('nis', $row['nis'])->first();

                    if ($student && $student->trashed()) {
                        $student->restore();
                    }

                    if ($student && $mode === 'add') {
                        $stats['dilewati']++;

                        continue;
                    }

                    $data = $this->studentData($row);
                    $classId = ! empty($row['kelas_id'])
                        ? (SchoolClass::query()->whereKey((int) $row['kelas_id'])->value('id'))
                        : $this->resolveClassId($row['kelas'] ?? null);

                    if ($classId !== null) {
                        $data['kelas_id'] = $classId;
                    }

                    if ($student) {
                        $student->fill($data)->save();
                        $stats['diperbarui']++;
                    } else {
                        $data['nis'] = $row['nis'];
                        if (empty($data['branch_id'])) {
                            $data['branch_id'] = $this->defaultBranchId();
                        }
                        $student = Student::create($data);
                        $stats['dibuat']++;
                    }

                    $this->syncJob($student, $row);
                    $this->syncJft($student, $row);
                } catch (\Throwable $exception) {
                    report($exception);
                    $stats['gagal']++;
                }
            }
        });

        return $stats;
    }

    private function validateRows(array $rows, string $source): array
    {
        $issues = [];
        $valid = [];
        $seen = [];
        $branchMap = $this->branchMap();

        foreach ($rows as $row) {
            $errors = [];
            $cabang = $this->text($row['cabang'] ?? '');
            $row['branch_id'] = null;

            if ($cabang !== '') {
                $branchId = $branchMap[mb_strtolower($cabang)] ?? null;

                if ($branchId === null) {
                    $errors[] = 'Cabang "'.$cabang.'" tidak ditemukan.';
                } else {
                    $row['branch_id'] = $branchId;
                }
            }

            if ($row['nama'] === '') {
                $errors[] = 'Nama wajib diisi.';
            }

            if ($row['nis'] === '') {
                $errors[] = 'NIS wajib diisi (atau lengkapi LPK, angkatan, dan no urut).';
            } elseif (isset($seen[$row['nis']])) {
                $errors[] = 'NIS ganda di dalam berkas (baris '.$seen[$row['nis']].').';
            }

            if (! in_array($row['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) {
                $errors[] = 'Jenis kelamin harus "Laki-laki" atau "Perempuan".';
            }

            if ($errors === []) {
                $seen[$row['nis']] = $row['baris'];
                $valid[] = $row;
            } else {
                $issues[] = [
                    'baris' => $row['baris'],
                    'nama' => $row['nama'],
                    'level' => 'error',
                    'message' => implode(' ', $errors),
                ];
            }
        }

        return [
            'source' => $source,
            'rows' => $valid,
            'issues' => $issues,
        ];
    }

    private function studentData(array $row): array
    {
        $data = [];

        foreach ([
            'nama', 'ttl', 'alamat', 'sekolah_asal', 'no_hp', 'kode_lpk', 'angkatan',
            'no_urut', 'dok_pas_foto', 'dok_ktp', 'dok_akta', 'dok_ijazah',
            'dok_surat_izin_ortu', 'dok_mcu1', 'catatan',
        ] as $field) {
            $value = $this->text($row[$field] ?? '');
            if ($value !== '') {
                $data[$field] = $value;
            }
        }

        if (! empty($row['jenis_kelamin'])) {
            $data['jenis_kelamin'] = $row['jenis_kelamin'];
        }

        if (! empty($row['tanggal_masuk'])) {
            $data['tanggal_masuk'] = $row['tanggal_masuk'];
        }

        if (! empty($row['tanggal_lulus_job'])) {
            $data['tanggal_lulus_job'] = $row['tanggal_lulus_job'];
        }

        if (! empty($row['status']) && in_array($row['status'], array_column(StudentStatus::cases(), 'value'), true)) {
            $data['status'] = $row['status'];
        }

        if (! empty($row['status_keberadaan']) && in_array($row['status_keberadaan'], array_column(StudentPresence::cases(), 'value'), true)) {
            $data['status_keberadaan'] = $row['status_keberadaan'];
        }

        if (! empty($row['branch_id'])) {
            $data['branch_id'] = (int) $row['branch_id'];
        }

        return $data;
    }

    /**
     * @return array<string, int>
     */
    private function branchMap(): array
    {
        return Branch::query()
            ->get(['id', 'nama'])
            ->mapWithKeys(fn (Branch $branch): array => [mb_strtolower(trim((string) $branch->nama)) => $branch->id])
            ->all();
    }

    private function defaultBranchId(): ?int
    {
        return Branch::query()->where('nama', 'MITSU BATANG')->value('id')
            ?? Branch::query()->orderBy('id')->value('id');
    }

    private function resolveClassId(?string $name): ?int
    {
        $name = $this->text($name);

        if ($name === '' || strcasecmp($name, 'Belum Ada Kelas') === 0) {
            return null;
        }

        $class = SchoolClass::firstOrCreate(
            ['nama' => $name],
            ['tanggal_mulai' => $this->tanggalMulaiKelas($name)]
        );

        return $class->id;
    }

    private function syncJob(Student $student, array $row): void
    {
        $status = $this->text($row['job_status'] ?? '');
        $status = in_array($status, array_column(JobStatus::cases(), 'value'), true) ? $status : null;

        $payload = array_filter([
            'so' => $this->text($row['job_so'] ?? ''),
            'jenis_pekerjaan' => $this->text($row['jenis_pekerjaan'] ?? ''),
            'penempatan' => $this->text($row['job_penempatan'] ?? ''),
        ], fn ($value) => $value !== '');

        if ($status === null && $payload === []) {
            return;
        }

        if ($status !== null) {
            $payload['status'] = $status;
        }

        JobAchievement::updateOrCreate(['student_id' => $student->id], $payload);
    }

    private function syncJft(Student $student, array $row): void
    {
        $poin = (int) ($row['jft_poin'] ?? 0);

        if ($poin <= 0) {
            return;
        }

        JftAchievement::updateOrCreate(
            ['student_id' => $student->id],
            ['poin' => $poin]
        );
    }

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

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if ($this->text($cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normHeader($value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower((string) $value)));
    }

    private function text($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return trim(preg_replace('/\s+/', ' ', (string) $value));
    }

    private function normaliseGender($value): string
    {
        $value = strtolower($this->text($value));

        if (in_array($value, ['laki-laki', 'laki laki', 'l', 'laki2', 'pria', 'male'], true)) {
            return 'Laki-laki';
        }

        if (in_array($value, ['perempuan', 'p', 'wanita', 'female'], true)) {
            return 'Perempuan';
        }

        return '';
    }

    private function normalisePhone($value): string
    {
        $value = $this->text($value);

        if ($value === '' || preg_match('~^https?://~i', $value)) {
            return '';
        }

        $digits = preg_replace('/[^0-9]/', '', $value);

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    private function normaliseStatus($value): string
    {
        $value = $this->text($value);

        return in_array($value, array_column(StudentStatus::cases(), 'value'), true) ? $value : '';
    }

    private function normalisePresence($value): string
    {
        $value = strtolower($this->text($value));

        if ($value === '') {
            return '';
        }

        if (str_contains($value, 'jepang')) {
            return StudentPresence::MASIH_DI_JEPANG->value;
        }

        if (str_contains($value, 'indonesia')) {
            return str_contains($value, 'sudah')
                ? StudentPresence::SUDAH_DI_INDONESIA->value
                : StudentPresence::MASIH_DI_INDONESIA->value;
        }

        return '';
    }

    private function statusSiswaDari(string $keberadaan, ?string $tanggalLulusJob): string
    {
        if ($keberadaan === StudentPresence::MASIH_DI_INDONESIA->value && ! $tanggalLulusJob) {
            return StudentStatus::AKTIF->value;
        }

        return StudentStatus::LOLOS_JOB->value;
    }

    private function toIsoDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $serial = (float) $value;
            if ($serial > 20000 && $serial < 80000) {
                return Carbon::create(1899, 12, 30)->addDays((int) round($serial))->toDateString();
            }

            return null;
        }

        $value = trim((string) $value);

        if ($value === '' || $value === '-') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $value, $match)) {
            return sprintf('%04d-%02d-%02d', $match[1], $match[2], $match[3]);
        }

        if (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/', $value, $match)) {
            return sprintf('%04d-%02d-%02d', $match[3], $match[2], $match[1]);
        }

        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/', $value, $match)) {
            $month = $this->monthNumber($match[2]);
            if ($month > 0) {
                return sprintf('%04d-%02d-%02d', $match[3], $month, $match[1]);
            }
        }

        return null;
    }

    private function monthNumber(string $name): int
    {
        $name = strtolower($name);
        $english = [
            'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4,
            'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8,
            'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
        ];

        if (isset($english[$name])) {
            return $english[$name];
        }

        foreach (self::BULAN as $number => $label) {
            if (strtolower($label) === $name) {
                return $number;
            }
        }

        return 0;
    }

    private function kelasDariTanggal(?string $iso): string
    {
        if (! $iso) {
            return '';
        }

        [$year, $month] = array_map('intval', explode('-', $iso));

        return (self::BULAN[$month] ?? '').' '.$year;
    }

    private function tanggalMulaiKelas(string $name): ?string
    {
        if (preg_match('/^([A-Za-z]+)\s+(\d{4})$/', $name, $match)) {
            $month = $this->monthNumber($match[1]);
            if ($month > 0) {
                return sprintf('%04d-%02d-01', $match[2], $month);
            }
        }

        return null;
    }
}
