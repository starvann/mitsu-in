<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Services\Academic\StudentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    private function backupPayload(string $nis = 'IMP-2026-001', string $nama = 'Siswa Impor'): array
    {
        return [
            'format' => 'sispensi-local-backup',
            'version' => 1,
            'activeStudents' => [
                [
                    'nim' => $nis,
                    'nama' => $nama,
                    'kelamin' => 'Laki-laki',
                    'alamat' => 'Jl. Contoh',
                    'ttl' => 'BATANG, 01 JANUARI 2005',
                    'sekolahAsal' => 'SMA 1',
                    'nomorTelepon' => '081234567890',
                    'tanggalDaftar' => '2026-08-05',
                    'kelas' => 'Agustus 2026',
                    'status' => 'Aktif',
                    'statusKeberadaan' => 'Masih di Indonesia',
                    'kodeLpk' => 'IMP',
                    'angkatan' => '2026',
                    'noUrut' => '001',
                    'dokumen' => ['ktp' => 'https://example.org/ktp.pdf'],
                    'job' => ['status' => 'Belum Ikut', 'jenisPekerjaan' => 'Perikanan'],
                    'jft' => ['poin' => 0],
                ],
            ],
        ];
    }

    private function tempFile(string $extension, string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'acad_').'.'.$extension;
        file_put_contents($path, $contents);

        return $path;
    }

    public function test_backup_import_creates_student_class_and_job_data(): void
    {
        $path = $this->tempFile('json', json_encode($this->backupPayload()));

        $service = new StudentImportService;
        $result = $service->readBackup($path);

        $this->assertCount(1, $result['rows']);
        $this->assertSame([], $result['issues']);

        $stats = $service->apply($result['rows'], 'add');

        $this->assertSame(1, $stats['dibuat']);
        $this->assertDatabaseHas('students', [
            'nis' => 'IMP-2026-001',
            'nama' => 'Siswa Impor',
            'kelompok_impor' => 'Agustus 2026',
            'status' => 'Aktif',
            'dok_ktp' => 'https://example.org/ktp.pdf',
        ]);
        $this->assertDatabaseHas('classes', ['nama' => 'Agustus 2026']);
        $this->assertDatabaseHas('job_achievements', ['jenis_pekerjaan' => 'Perikanan']);

        @unlink($path);
    }

    public function test_add_mode_skips_existing_nis(): void
    {
        Student::factory()->create(['nis' => 'IMP-2026-001', 'nama' => 'Nama Lama']);
        $path = $this->tempFile('json', json_encode($this->backupPayload()));

        $service = new StudentImportService;
        $result = $service->readBackup($path);
        $stats = $service->apply($result['rows'], 'add');

        $this->assertSame(0, $stats['dibuat']);
        $this->assertSame(1, $stats['dilewati']);
        $this->assertDatabaseHas('students', ['nis' => 'IMP-2026-001', 'nama' => 'Nama Lama']);

        @unlink($path);
    }

    public function test_update_mode_does_not_overwrite_with_empty_cells(): void
    {
        Student::factory()->create([
            'nis' => 'CSV-1',
            'nama' => 'Nama Lama',
            'alamat' => 'Alamat Lama',
        ]);

        $csv = "Nama Lengkap,NIS,Jenis Kelamin,Tanggal Masuk LPK,Status\n"
            ."Nama Baru,CSV-1,Laki-laki,2026-08-05,Masih di Indonesia\n"
            ."Siswa Kedua,CSV-2,Perempuan,2026-09-01,Sudah di Jepang\n";
        $path = $this->tempFile('csv', $csv);

        $service = new StudentImportService;
        $result = $service->readFile($path, 'csv');
        $stats = $service->apply($result['rows'], 'update');

        $this->assertSame(1, $stats['dibuat']);
        $this->assertSame(1, $stats['diperbarui']);
        $this->assertDatabaseHas('students', [
            'nis' => 'CSV-1',
            'nama' => 'Nama Baru',
            'alamat' => 'Alamat Lama',
        ]);
        $this->assertDatabaseHas('students', [
            'nis' => 'CSV-2',
            'status' => 'Lolos Job',
            'kelompok_impor' => 'September 2026',
        ]);

        @unlink($path);
    }

    public function test_invalid_rows_are_reported_and_not_imported(): void
    {
        $payload = $this->backupPayload('DUP-1', 'Pertama');
        $payload['activeStudents'][] = array_merge(
            $payload['activeStudents'][0],
            ['nim' => 'DUP-1', 'nama' => 'Kedua']
        );
        $payload['activeStudents'][] = array_merge(
            $payload['activeStudents'][0],
            ['nim' => 'TANPA-JK', 'nama' => 'Tanpa JK', 'kelamin' => '']
        );

        $path = $this->tempFile('json', json_encode($payload));
        $service = new StudentImportService;
        $result = $service->readBackup($path);

        $this->assertCount(1, $result['rows']);
        $this->assertCount(2, $result['issues']);

        @unlink($path);
    }

    public function test_admin_can_preview_backup_upload(): void
    {
        $admin = User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
        $file = UploadedFile::fake()->createWithContent(
            'backup.json',
            json_encode($this->backupPayload())
        );

        $this->actingAs($admin)
            ->post('/academic/students/import/preview', ['file' => $file])
            ->assertOk()
            ->assertSee('Siswa Impor')
            ->assertSee('Siswa baru');
    }
}
