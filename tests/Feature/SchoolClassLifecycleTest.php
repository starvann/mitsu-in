<?php

namespace Tests\Feature;

use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\GradeChangeLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\AssessmentConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolClassLifecycleTest extends TestCase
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

    public function test_new_class_auto_creates_two_ujikom_and_logs_initial_status(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/academic/classes', [
            'nama' => 'Kelas Baru',
            'tanggal_mulai' => '2026-08-01',
        ])->assertRedirect();

        $class = SchoolClass::where('nama', 'Kelas Baru')->firstOrFail();
        $this->assertSame('aktif', $class->status->value);
        $this->assertSame(
            ['ujikom-1', 'ujikom-2'],
            $class->ujikomTypes()->pluck('kode')->all()
        );
        $this->assertDatabaseHas('class_status_logs', [
            'class_id' => $class->id,
            'status_lama' => 'aktif',
            'status_baru' => 'aktif',
            'catatan' => 'Kelas dibuat.',
            'changed_by' => $admin->id,
        ]);
        $this->assertDatabaseCount('class_status_logs', 1);
    }

    public function test_finishing_and_reopening_class_controls_sensei_edit_access(): void
    {
        $admin = $this->admin();
        $sensei = $this->sensei();
        $class = SchoolClass::factory()->create(['nama' => 'Kelas Selesai']);
        app(AssessmentConfigService::class)->createShiken($class, 10, 1, 'Shiken 1');
        $student = Student::factory()->create(['kelas_id' => $class->id, 'nis' => 'LIF-001']);
        $shiken = ExamType::where('kelas_id', $class->id)->where('kategori', 'shiken')->firstOrFail();

        $this->actingAs($sensei)->post('/academic/assessments/exam-score', [
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 70,
        ])->assertOk();

        $this->actingAs($sensei)->post('/academic/classes/'.$class->id.'/status', [
            'status' => 'selesai',
        ])->assertForbidden();

        $this->actingAs($admin)->post('/academic/classes/'.$class->id.'/status', [
            'status' => 'selesai',
            'catatan' => 'Periode berakhir',
        ])->assertRedirect();

        $class->refresh();
        $this->assertSame('selesai', $class->status->value);
        $this->assertNotNull($class->tanggal_selesai);
        $this->assertDatabaseHas('class_status_logs', [
            'class_id' => $class->id,
            'status_lama' => 'aktif',
            'status_baru' => 'selesai',
            'catatan' => 'Periode berakhir',
            'changed_by' => $admin->id,
        ]);

        $this->actingAs($sensei)->post('/academic/assessments/exam-score', [
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 75,
        ])->assertForbidden();

        $this->actingAs($admin)->postJson('/academic/assessments/exam-score', [
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 75,
        ])->assertStatus(422)->assertJsonValidationErrors('confirm');

        $this->actingAs($admin)->post('/academic/assessments/exam-score', [
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 75,
            'konfirmasi' => true,
        ])->assertOk();

        $this->assertSame(75.0, (float) ExamScore::where('student_id', $student->id)->value('nilai'));
        $adminLog = GradeChangeLog::where('aksi', 'ubah')->latest('id')->firstOrFail();
        $this->assertTrue((bool) $adminLog->konteks['konfirmasi_kelas_selesai']);

        $this->actingAs($admin)->post('/academic/classes/'.$class->id.'/status', [
            'status' => 'aktif',
        ])->assertRedirect();

        $class->refresh();
        $this->assertSame('aktif', $class->status->value);
        $this->assertNull($class->tanggal_selesai);
        $this->assertDatabaseHas('class_status_logs', [
            'class_id' => $class->id,
            'status_lama' => 'selesai',
            'status_baru' => 'aktif',
        ]);

        $this->actingAs($sensei)->post('/academic/assessments/exam-score', [
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 80,
        ])->assertOk();

        $this->assertSame(80.0, (float) ExamScore::where('student_id', $student->id)->value('nilai'));
    }

    public function test_class_status_update_same_status_is_noop(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();

        $this->actingAs($admin)->post('/academic/classes/'.$class->id.'/status', [
            'status' => 'aktif',
        ])->assertRedirect()->assertSessionHas('success', 'Status kelas tidak berubah.');

        $this->assertDatabaseCount('class_status_logs', 0);
    }

    public function test_class_name_uniqueness_is_case_insensitive_and_sensei_cannot_modify_classes(): void
    {
        $admin = $this->admin();
        $sensei = $this->sensei();
        $class = SchoolClass::factory()->create(['nama' => 'Agustus 2026']);

        $this->actingAs($admin)->post('/academic/classes', [
            'nama' => '  agustus 2026 ',
        ])->assertSessionHasErrors('nama');

        $other = SchoolClass::factory()->create(['nama' => 'Juli 2026']);
        $this->actingAs($admin)->put('/academic/classes/'.$other->id, [
            'nama' => 'AGUSTUS 2026',
        ])->assertSessionHasErrors('nama');

        $this->actingAs($admin)->put('/academic/classes/'.$class->id, [
            'nama' => 'September 2026',
        ])->assertRedirect();
        $this->assertSame('September 2026', $class->fresh()->nama);

        $this->actingAs($sensei)->post('/academic/classes', ['nama' => 'Kelas Sensei'])->assertForbidden();
        $this->actingAs($sensei)->put('/academic/classes/'.$class->id, ['nama' => 'Ubah Sensei'])->assertForbidden();
        $this->actingAs($sensei)->post('/academic/classes/'.$class->id.'/status', ['status' => 'selesai'])->assertForbidden();
        $this->actingAs($sensei)->delete('/academic/classes/'.$class->id)->assertForbidden();
        $this->assertDatabaseHas('classes', ['id' => $class->id, 'nama' => 'September 2026']);
    }

    public function test_class_with_scores_or_students_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id]);
        $shiken = app(AssessmentConfigService::class)->createShiken($class, 10, 1, 'Shiken 1');
        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 80,
        ]);

        $this->actingAs($admin)->delete('/academic/classes/'.$class->id)
            ->assertSessionHasErrors('class');
        $this->assertDatabaseHas('classes', ['id' => $class->id]);

        $student->delete();
        $this->actingAs($admin)->delete('/academic/classes/'.$class->id)
            ->assertSessionHasErrors('class');
        $this->assertDatabaseHas('classes', ['id' => $class->id]);
    }
}
