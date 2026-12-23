<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\StudentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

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

    public function test_backup_import_creates_student_official_class_and_job_data(): void
    {
        $path = $this->tempFile('json', json_encode($this->backupPayload()));

        $service = new StudentImportService;
        $result = $service->readBackup($path);

        $this->assertCount(1, $result['rows']);
        $this->assertSame([], $result['issues']);

        $stats = $service->apply($result['rows'], 'add');

        $this->assertSame(1, $stats['dibuat']);
        $class = SchoolClass::query()->where('nama', 'Agustus 2026')->first();
        $this->assertNotNull($class);
        $this->assertDatabaseHas('students', [
            'nis' => 'IMP-2026-001',
            'nama' => 'Siswa Impor',
            'kelas_id' => $class->id,
            'status' => 'Aktif',
            'dok_ktp' => 'https://example.org/ktp.pdf',
        ]);
        $this->assertDatabaseCount('exam_types', 2);
        $this->assertDatabaseHas('exam_types', [
            'kelas_id' => $class->id,
            'kategori' => 'ujikom',
            'slot' => 1,
        ]);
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
        $september = SchoolClass::query()->where('nama', 'September 2026')->first();
        $this->assertNotNull($september);
        $this->assertDatabaseHas('students', [
            'nis' => 'CSV-2',
            'status' => 'Lolos Job',
            'kelas_id' => $september->id,
        ]);
        $this->assertDatabaseHas('classes', ['nama' => 'Agustus 2026']);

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
        $admin = $this->admin();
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

    public function test_import_confirmation_creates_official_classes_and_is_idempotent(): void
    {
        $admin = $this->admin();
        $csv = "Nama Lengkap,NIS,Jenis Kelamin,Tanggal Masuk LPK,Status\n"
            ."Siswa Juni,TC16-1,Laki-laki,2026-06-10,Masih di Indonesia\n"
            ."Siswa Agustus,TC16-2,Perempuan,2026-08-10,Masih di Indonesia\n";
        $path = $this->tempFile('csv', $csv);

        $preview = $this->actingAs($admin)
            ->post('/academic/students/import/preview', [
                'file' => UploadedFile::fake()->createWithContent('siswa.csv', $csv),
            ])
            ->assertOk()
            ->assertSee('Juni 2026')
            ->assertSee('Agustus 2026');

        $token = $preview->viewData('token');

        $this->actingAs($admin)
            ->post('/academic/students/import', [
                'token' => $token,
                'mode' => 'add',
            ])
            ->assertRedirect('/academic/students');

        $this->assertDatabaseHas('classes', ['nama' => 'Juni 2026']);
        $this->assertDatabaseHas('classes', ['nama' => 'Agustus 2026']);
        $this->assertDatabaseCount('classes', 2);
        $this->assertDatabaseCount('exam_types', 4);
        $this->assertDatabaseHas('students', ['nis' => 'TC16-1']);
        $this->assertDatabaseHas('students', ['nis' => 'TC16-2']);
        $this->assertSame(
            SchoolClass::where('nama', 'Juni 2026')->value('id'),
            Student::where('nis', 'TC16-1')->value('kelas_id')
        );

        // Impor ulang berkas yang sama dengan mode update tidak menggandakan kelas/siswa.
        $previewAgain = $this->actingAs($admin)
            ->post('/academic/students/import/preview', [
                'file' => UploadedFile::fake()->createWithContent('siswa.csv', $csv),
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->post('/academic/students/import', [
                'token' => $previewAgain->viewData('token'),
                'mode' => 'update',
            ])
            ->assertRedirect('/academic/students');

        $this->assertDatabaseCount('classes', 2);
        $this->assertDatabaseCount('students', 2);
        $this->assertDatabaseCount('exam_types', 4);

        @unlink($path);
    }

    public function test_import_confirmation_can_override_class_names(): void
    {
        $admin = $this->admin();
        $existing = SchoolClass::factory()->create(['nama' => 'Kelas Pilihan']);
        $csv = "Nama Lengkap,NIS,Jenis Kelamin,Tanggal Masuk LPK,Status\n"
            ."Siswa Override,TC16-3,Laki-laki,2026-06-10,Masih di Indonesia\n";

        $preview = $this->actingAs($admin)
            ->post('/academic/students/import/preview', [
                'file' => UploadedFile::fake()->createWithContent('siswa.csv', $csv),
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->post('/academic/students/import', [
                'token' => $preview->viewData('token'),
                'mode' => 'add',
                'class_existing' => [base64_encode('Juni 2026') => $existing->id],
            ])
            ->assertRedirect('/academic/students');

        $this->assertDatabaseHas('students', [
            'nis' => 'TC16-3',
            'kelas_id' => $existing->id,
        ]);
        $this->assertDatabaseMissing('classes', ['nama' => 'Juni 2026']);
    }

    public function test_import_assigns_branch_from_sheet_and_defaults_blank_to_batang(): void
    {
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();
        $batang = Branch::query()->where('nama', 'MITSU Batang')->firstOrFail();

        $csv = "Nama Lengkap,NIS,Jenis Kelamin,Tanggal Masuk LPK,Status,Cabang\n"
            ."Siswa Magelang,BR-1,Laki-laki,2026-08-10,Masih di Indonesia,MITSU Magelang\n"
            ."Siswa Default,BR-2,Perempuan,2026-08-10,Masih di Indonesia,\n";
        $path = $this->tempFile('csv', $csv);

        $service = new StudentImportService;
        $result = $service->readFile($path, 'csv');
        $this->assertSame([], $result['issues']);

        $service->apply($result['rows'], 'add');

        $this->assertDatabaseHas('students', ['nis' => 'BR-1', 'branch_id' => $magelang->id]);
        $this->assertDatabaseHas('students', ['nis' => 'BR-2', 'branch_id' => $batang->id]);

        @unlink($path);
    }

    public function test_import_reports_unknown_branch_and_preserves_existing_branch_on_blank_update(): void
    {
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();
        Student::factory()->create(['nis' => 'BR-3', 'branch_id' => $magelang->id]);

        $csv = "Nama Lengkap,NIS,Jenis Kelamin,Tanggal Masuk LPK,Status,Cabang\n"
            ."Siswa Update,BR-3,Laki-laki,2026-08-10,Masih di Indonesia,\n"
            ."Siswa Salah Cabang,BR-4,Laki-laki,2026-08-10,Masih di Indonesia,MITSU TIDAK ADA\n";
        $path = $this->tempFile('csv', $csv);

        $service = new StudentImportService;
        $result = $service->readFile($path, 'csv');

        $this->assertCount(1, $result['rows']);
        $this->assertCount(1, $result['issues']);
        $this->assertStringContainsString('Cabang "MITSU TIDAK ADA" tidak ditemukan.', $result['issues'][0]['message']);

        $service->apply($result['rows'], 'update');

        $this->assertDatabaseHas('students', ['nis' => 'BR-3', 'branch_id' => $magelang->id]);
        $this->assertDatabaseMissing('students', ['nis' => 'BR-4']);

        @unlink($path);
    }

    public function test_export_includes_branch_column(): void
    {
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();
        Student::factory()->create(['nis' => 'BR-EXPORT', 'branch_id' => $magelang->id]);
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get('/academic/students/export');

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('Cabang', $content);
        $this->assertStringContainsString('MITSU Magelang', $content);
    }
}
