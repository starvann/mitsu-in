<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Models\Violation;
use App\Models\ViolationType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ViolationEvidenceTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role = 'sensei'): User
    {
        return User::factory()->create(['role' => $role, 'status' => 'accepted']);
    }

    public function test_uploaded_evidence_is_private_and_served_through_signed_staff_url(): void
    {
        Storage::fake('local');
        $sensei = $this->staff();
        $student = Student::factory()->create(['nama' => 'Siswa Bukti']);
        $type = ViolationType::factory()->create(['nama' => 'Terlambat', 'poin' => 10]);

        $this->actingAs($sensei)->post('/academic/violations', [
            'student_id' => $student->id,
            'violation_type_id' => $type->id,
            'tanggal' => '2026-12-01',
            'status_tindakan' => 'Sedang Berjalan',
            'bukti_file' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
            'keterangan_bukti' => 'Foto keterlambatan',
        ])->assertRedirect();

        $violation = Violation::firstOrFail();
        $path = (string) $violation->bukti_path;

        $this->assertStringStartsWith('violation-evidence/', $path);
        Storage::disk('local')->assertExists($path);

        $index = $this->actingAs($sensei)->get('/academic/violations')->assertOk();
        $url = $index->viewData('evidenceUrls')[$violation->id];

        $this->assertNotNull($url);
        $this->assertStringContainsString('signature=', $url);

        $this->actingAs($sensei)->get($url)->assertOk();

        $this->actingAs($sensei)
            ->get('/academic/violations/'.$violation->id.'/evidence')
            ->assertForbidden();

        $studentUser = $this->staff('stdn');
        $this->actingAs($studentUser)->get($url)->assertForbidden();
    }

    public function test_legacy_external_evidence_url_is_used_directly_without_signed_route(): void
    {
        $sensei = $this->staff();
        $student = Student::factory()->create();
        $type = ViolationType::factory()->create();

        $this->actingAs($sensei)->post('/academic/violations', [
            'student_id' => $student->id,
            'violation_type_id' => $type->id,
            'tanggal' => '2026-12-01',
            'status_tindakan' => 'Sedang Berjalan',
            'bukti_path' => 'https://drive.example.com/bukti.pdf',
        ])->assertRedirect();

        $violation = Violation::firstOrFail();

        $this->assertSame('https://drive.example.com/bukti.pdf', $violation->bukti_path);

        $index = $this->actingAs($sensei)->get('/academic/violations')->assertOk();
        $this->assertSame(
            'https://drive.example.com/bukti.pdf',
            $index->viewData('evidenceUrls')[$violation->id]
        );
    }

    public function test_staff_cannot_download_missing_evidence_or_use_expired_signature(): void
    {
        Storage::fake('local');
        $sensei = $this->staff();
        $student = Student::factory()->create();
        $type = ViolationType::factory()->create();

        $this->actingAs($sensei)->post('/academic/violations', [
            'student_id' => $student->id,
            'violation_type_id' => $type->id,
            'tanggal' => '2026-12-01',
            'status_tindakan' => 'Sedang Berjalan',
            'bukti_file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ]);

        $violation = Violation::firstOrFail();

        $expired = URL::temporarySignedRoute(
            'academic.violations.evidence',
            now()->subMinute(),
            ['violation' => $violation->id]
        );

        $this->actingAs($sensei)->get($expired)->assertForbidden();

        Storage::disk('local')->delete($violation->bukti_path);

        $valid = URL::temporarySignedRoute(
            'academic.violations.evidence',
            now()->addMinutes(5),
            ['violation' => $violation->id]
        );

        $this->actingAs($sensei)->get($valid)->assertNotFound();
    }
}
