<?php

namespace Tests\Feature;

use App\Models\ChapterScore;
use App\Models\GradeChangeLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\AssessmentSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChapterScoreTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
    }

    private function sensei(): User
    {
        return User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
    }

    private function student(array $attributes = []): Student
    {
        $class = SchoolClass::factory()->create();

        return Student::factory()->create(['kelas_id' => $class->id] + $attributes);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Student $student, int $bab, int|float|string|null $nilai, string $kategori = 'kanji'): array
    {
        return [
            'student_id' => $student->id,
            'kategori' => $kategori,
            'bab' => $bab,
            'nilai' => $nilai,
        ];
    }

    public function test_admin_can_upsert_chapter_score_and_average_is_recomputed(): void
    {
        $admin = $this->admin();
        $student = $this->student();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 80))
            ->assertOk()
            ->assertJsonPath('nilai', 80)
            ->assertJsonPath('average', 80)
            ->assertJsonMissingPath('letter')
            ->assertJsonMissingPath('badge');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 2, 100))
            ->assertOk()
            ->assertJsonPath('average', 90);

        $this->assertDatabaseCount('chapter_scores', 2);
    }

    public function test_same_chapter_is_updated_not_duplicated_and_kanji_is_separate_from_kotoba(): void
    {
        $admin = $this->admin();
        $student = $this->student();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 60))
            ->assertOk();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 90))
            ->assertOk();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 5, 70, 'kotoba'))
            ->assertOk();

        $this->assertDatabaseCount('chapter_scores', 2);
        $this->assertDatabaseHas('chapter_scores', [
            'student_id' => $student->id,
            'kategori' => 'kanji',
            'bab' => 1,
            'nilai' => 90,
        ]);
        $this->assertDatabaseHas('chapter_scores', [
            'student_id' => $student->id,
            'kategori' => 'kotoba',
            'bab' => 5,
            'nilai' => 70,
        ]);
    }

    public function test_chapter_must_be_between_one_and_fifty(): void
    {
        $admin = $this->admin();
        $student = $this->student();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 0, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('bab');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 51, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('bab');
    }

    public function test_category_must_be_kanji_or_kotoba(): void
    {
        $admin = $this->admin();
        $student = $this->student();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 80, 'ujikom'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('kategori');
    }

    public function test_negative_and_too_many_decimal_values_are_rejected_and_zero_is_allowed(): void
    {
        $admin = $this->admin();
        $student = $this->student();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, -1))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nilai');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, '80.555'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nilai');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 0))
            ->assertOk()
            ->assertJsonPath('nilai', 0);
    }

    public function test_no_upper_limit_until_nilai_maks_is_configured(): void
    {
        $admin = $this->admin();
        $student = $this->student();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 150))
            ->assertOk();

        app(AssessmentSettingService::class)->update(['kanji' => 100], [], null);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 2, 101))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nilai');

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 2, 100))
            ->assertOk();
    }

    public function test_sensei_can_write_on_active_class_and_change_is_logged(): void
    {
        $sensei = $this->sensei();
        $student = $this->student();

        $this->actingAs($sensei)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 80))
            ->assertOk();

        $log = GradeChangeLog::first();

        $this->assertNotNull($log);
        $this->assertSame('isi', $log->aksi);
        $this->assertSame('chapter_scores', $log->tabel);
        $this->assertSame($student->id, $log->student_id);
        $this->assertSame($student->kelas_id, $log->kelas_id);
        $this->assertSame('kanji', $log->kategori);
        $this->assertSame(1, $log->bab);
        $this->assertNull($log->nilai_lama);
        $this->assertEquals(80, $log->nilai_baru);
        $this->assertSame($sensei->id, $log->changed_by);
    }

    public function test_clearing_chapter_logs_kosongkan(): void
    {
        $admin = $this->admin();
        $student = $this->student();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 80))
            ->assertOk();

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, null))
            ->assertOk()
            ->assertJsonPath('nilai', null)
            ->assertJsonPath('average', null);

        $this->assertDatabaseCount('chapter_scores', 0);
        $log = GradeChangeLog::where('aksi', 'kosongkan')->first();
        $this->assertNotNull($log);
        $this->assertEquals(80, $log->nilai_lama);
        $this->assertNull($log->nilai_baru);
    }

    public function test_sensei_cannot_write_on_finished_class(): void
    {
        $sensei = $this->sensei();
        $student = $this->student();
        $student->schoolClass->update(['status' => 'selesai']);

        $this->actingAs($sensei)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 80))
            ->assertForbidden();
    }

    public function test_admin_can_write_on_finished_class_only_with_explicit_confirmation(): void
    {
        $admin = $this->admin();
        $student = $this->student();
        $student->schoolClass->update(['status' => 'selesai']);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('confirm');

        $this->assertDatabaseCount('chapter_scores', 0);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 80) + ['konfirmasi' => true])
            ->assertOk();

        $log = GradeChangeLog::where('aksi', 'isi')->first();
        $this->assertNotNull($log);
        $this->assertTrue($log->konteks['konfirmasi_kelas_selesai'] ?? false);
    }

    public function test_inactive_student_cannot_receive_new_chapter_score(): void
    {
        $admin = $this->admin();
        $student = $this->student(['status' => 'Non Aktif']);

        $this->actingAs($admin)
            ->postJson('/academic/assessments/chapter-score', $this->payload($student, 1, 80))
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_id');
    }
}
