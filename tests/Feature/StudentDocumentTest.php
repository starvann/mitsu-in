<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    private function sensei(): User
    {
        return User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
    }

    private function defaultBranchId(): int
    {
        return (int) Branch::query()->where('nama', 'MITSU Batang')->value('id');
    }

    public function test_admin_uploads_private_document_and_accesses_via_signed_url_only(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();

        $this->actingAs($admin)->post('/academic/students', [
            'nis' => 'DOK-001',
            'nama' => 'Siswa Dokumen',
            'jenis_kelamin' => 'Laki-laki',
            'kelas_id' => $class->id,
            'branch_id' => $this->defaultBranchId(),
            'status' => 'Aktif',
            'dok_ktp' => UploadedFile::fake()->create('ktp.pdf', 50, 'application/pdf'),
        ])->assertRedirect('/academic/students');

        $student = Student::where('nis', 'DOK-001')->firstOrFail();
        $path = (string) $student->dok_ktp;

        $this->assertNotSame('', $path);
        $this->assertStringStartsWith('student-documents/', $path);
        $this->assertStringNotContainsString('http', $path);
        Storage::disk('local')->assertExists($path);

        $index = $this->actingAs($admin)->get('/academic/students')->assertOk();
        $url = $index->viewData('documentUrls')[$student->id]['dok_ktp'];

        $this->assertNotNull($url);
        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('/students/'.$student->id.'/document/dok_ktp', $url);

        $this->actingAs($admin)->get($url)->assertOk();

        $this->actingAs($admin)
            ->get('/academic/students/'.$student->id.'/document/dok_ktp')
            ->assertForbidden();

        $this->actingAs($this->admin())->get($url.'tamper')->assertForbidden();
    }

    public function test_sensei_cannot_receive_document_urls_or_download_documents(): void
    {
        Storage::fake('local');
        $sensei = $this->sensei();
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())->post('/academic/students', [
            'nis' => 'DOK-002',
            'nama' => 'Siswa Dokumen Dua',
            'jenis_kelamin' => 'Perempuan',
            'kelas_id' => $class->id,
            'branch_id' => $this->defaultBranchId(),
            'status' => 'Aktif',
            'dok_ktp' => UploadedFile::fake()->create('ktp.pdf', 50, 'application/pdf'),
        ]);

        $student = Student::where('nis', 'DOK-002')->firstOrFail();

        $index = $this->actingAs($sensei)->get('/academic/students')->assertOk();
        $this->assertSame([], $index->viewData('documentUrls'));

        $show = $this->actingAs($sensei)->get('/academic/students/'.$student->id)->assertOk();
        $this->assertSame([], $show->viewData('documentUrls'));

        $signedForStaff = \URL::temporarySignedRoute(
            'academic.students.document',
            now()->addMinutes(5),
            ['student' => $student->id, 'field' => 'dok_ktp']
        );

        $this->actingAs($sensei)->get($signedForStaff)->assertForbidden();
    }

    public function test_updating_document_replaces_old_private_file(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();

        $this->actingAs($admin)->post('/academic/students', [
            'nis' => 'DOK-003',
            'nama' => 'Siswa Ganti Dok',
            'jenis_kelamin' => 'Laki-laki',
            'kelas_id' => $class->id,
            'branch_id' => $this->defaultBranchId(),
            'status' => 'Aktif',
            'dok_ktp' => UploadedFile::fake()->create('ktp1.pdf', 50, 'application/pdf'),
        ]);

        $student = Student::where('nis', 'DOK-003')->firstOrFail();
        $oldPath = $student->dok_ktp;

        $this->actingAs($admin)->put('/academic/students/'.$student->id, [
            'nis' => 'DOK-003',
            'nama' => 'Siswa Ganti Dok',
            'jenis_kelamin' => 'Laki-laki',
            'kelas_id' => $class->id,
            'branch_id' => $this->defaultBranchId(),
            'status' => 'Aktif',
            'dok_ktp' => UploadedFile::fake()->create('ktp2.pdf', 50, 'application/pdf'),
        ])->assertRedirect('/academic/students/'.$student->id);

        $newPath = $student->fresh()->dok_ktp;

        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($newPath);
    }
}
