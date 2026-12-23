<?php

namespace Tests\Feature;

use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\ExamTypeChangeLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\AssessmentConfigService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExamTypeTest extends TestCase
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

    private function shikenType(SchoolClass $class, int $babAkhir = 10, ?int $babAwal = 1): ExamType
    {
        return app(AssessmentConfigService::class)->createShiken($class, $babEnd = $babAkhir, $babAwal, null);
    }

    public function test_new_class_automatically_has_exactly_two_ujikom_slots(): void
    {
        $class = SchoolClass::factory()->create();

        $types = ExamType::query()->where('kelas_id', $class->id)->orderBy('slot')->get();

        $this->assertCount(2, $types);
        $this->assertSame([1, 2], $types->pluck('slot')->all());
        $this->assertSame(['ujikom', 'ujikom'], $types->map(fn ($type) => $type->kategori->value)->all());
        $this->assertSame([2, 2], $types->pluck('max_remedial')->map(fn ($v) => (int) $v)->all());
        $this->assertNull($types[0]->bab_awal);
        $this->assertNull($types[0]->bab_akhir);

        $other = SchoolClass::factory()->create();
        $this->assertCount(2, ExamType::query()->where('kelas_id', $other->id)->get());
    }

    public function test_admin_can_create_shiken_with_only_bab_akhir_and_first_starts_at_one(): void
    {
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())
            ->post('/academic/exam-types', [
                'kelas_id' => $class->id,
                'bab_akhir' => 15,
            ])
            ->assertRedirect();

        $type = ExamType::query()
            ->where('kelas_id', $class->id)
            ->where('kategori', 'shiken')
            ->firstOrFail();

        $this->assertSame(1, (int) $type->bab_awal);
        $this->assertSame(15, (int) $type->bab_akhir);
        $this->assertSame(0, (int) $type->max_remedial);
        $this->assertSame('shiken-1', $type->kode);
        $this->assertSame('Shiken 1', $type->label);

        $this->assertDatabaseHas('exam_type_change_logs', [
            'exam_type_id' => $type->id,
            'aksi' => 'tambah',
        ]);
    }

    public function test_shiken_requires_a_class_and_valid_range(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();

        $this->actingAs($admin)
            ->post('/academic/exam-types', ['bab_akhir' => 10])
            ->assertSessionHasErrors('kelas_id');

        $this->actingAs($admin)
            ->post('/academic/exam-types', ['kelas_id' => $class->id, 'bab_awal' => 20, 'bab_akhir' => 10])
            ->assertSessionHasErrors('bab_akhir');

        $this->actingAs($admin)
            ->post('/academic/exam-types', ['kelas_id' => $class->id, 'bab_akhir' => 51])
            ->assertSessionHasErrors('bab_akhir');

        $this->actingAs($admin)
            ->post('/academic/exam-types', ['kelas_id' => $class->id, 'bab_awal' => 0, 'bab_akhir' => 10])
            ->assertSessionHasErrors('bab_awal');

        $this->assertDatabaseMissing('exam_types', ['kelas_id' => $class->id, 'kategori' => 'shiken']);
    }

    public function test_shiken_sequence_requires_contiguous_ranges(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $first = $this->shikenType($class, 15, 7);

        $this->actingAs($admin)
            ->post('/academic/exam-types', ['kelas_id' => $class->id, 'bab_awal' => 17, 'bab_akhir' => 20])
            ->assertSessionHasErrors('bab_awal');

        $this->actingAs($admin)
            ->post('/academic/exam-types', ['kelas_id' => $class->id, 'bab_awal' => 16, 'bab_akhir' => 20])
            ->assertRedirect();

        $second = ExamType::query()->where('kelas_id', $class->id)->where('kategori', 'shiken')->where('id', '!=', $first->id)->firstOrFail();
        $this->assertSame(16, (int) $second->bab_awal);
        $this->assertSame(20, (int) $second->bab_akhir);

        $this->actingAs($admin)
            ->post('/academic/exam-types', ['kelas_id' => $class->id, 'bab_akhir' => 25])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/academic/exam-types', ['kelas_id' => $class->id, 'bab_awal' => 27, 'bab_akhir' => 30])
            ->assertSessionHasErrors('bab_awal');

        $this->actingAs($admin)
            ->post('/academic/exam-types', ['kelas_id' => $class->id, 'bab_awal' => 26, 'bab_akhir' => 25])
            ->assertSessionHasErrors('bab_akhir');
    }

    public function test_first_shiken_can_start_after_bab_one(): void
    {
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())
            ->post('/academic/exam-types', [
                'kelas_id' => $class->id,
                'bab_awal' => 7,
                'bab_akhir' => 15,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_types', [
            'kelas_id' => $class->id,
            'kategori' => 'shiken',
            'bab_awal' => 7,
            'bab_akhir' => 15,
            'max_remedial' => 0,
        ]);
    }

    public function test_database_trigger_rejects_overlapping_or_non_contiguous_shiken(): void
    {
        $class = SchoolClass::factory()->create();
        $this->shikenType($class, 15, 7);

        $this->expectException(QueryException::class);

        DB::table('exam_types')->insert([
            'kelas_id' => $class->id,
            'kategori' => 'shiken',
            'slot' => null,
            'kode' => 'shiken-gap',
            'label' => 'Shiken Gap',
            'urutan' => 2,
            'bab_awal' => 17,
            'bab_akhir' => 20,
            'max_remedial' => 0,
            'aktif' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_database_trigger_rejects_third_ujikom_slot(): void
    {
        $class = SchoolClass::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('exam_types')->insert([
            'kelas_id' => $class->id,
            'kategori' => 'ujikom',
            'slot' => 3,
            'kode' => 'ujikom-3',
            'label' => 'Ujikom 3',
            'urutan' => 3,
            'max_remedial' => 2,
            'aktif' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_updating_scored_shiken_range_requires_admin_confirmation_and_is_logged(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id]);
        $type = $this->shikenType($class, 10, 1);

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'percobaan' => 0,
            'nilai' => 80,
        ]);

        $this->actingAs($admin)
            ->put('/academic/exam-types/'.$type->id, [
                'bab_awal' => 1,
                'bab_akhir' => 12,
                'label' => 'Shiken 1',
            ])
            ->assertSessionHasErrors('confirm');

        $this->assertDatabaseHas('exam_types', ['id' => $type->id, 'bab_akhir' => 10]);

        $this->actingAs($admin)
            ->put('/academic/exam-types/'.$type->id, [
                'bab_awal' => 1,
                'bab_akhir' => 12,
                'label' => 'Shiken 1',
                'confirm' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_types', ['id' => $type->id, 'bab_akhir' => 12]);

        $log = ExamTypeChangeLog::query()
            ->where('exam_type_id', $type->id)
            ->where('aksi', 'ubah-rentang-bernilai')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->changed_by);
        $this->assertSame(10, $log->before['bab_akhir']);
        $this->assertSame(12, $log->after['bab_akhir']);
    }

    public function test_updating_label_of_scored_shiken_does_not_require_confirmation(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id]);
        $type = $this->shikenType($class, 10, 1);

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $type->id,
            'percobaan' => 0,
            'nilai' => 80,
        ]);

        $this->actingAs($admin)
            ->put('/academic/exam-types/'.$type->id, [
                'bab_awal' => 1,
                'bab_akhir' => 10,
                'label' => 'Shiken Baru',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_types', ['id' => $type->id, 'label' => 'Shiken Baru']);
    }

    public function test_admin_can_update_ujikom_range_and_invalid_range_is_rejected(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $ujikom = ExamType::query()->where('kelas_id', $class->id)->where('kategori', 'ujikom')->where('slot', 1)->firstOrFail();

        $this->actingAs($admin)
            ->put('/academic/exam-types/'.$ujikom->id, [
                'bab_awal' => 1,
                'bab_akhir' => 25,
                'label' => 'Ujikom 1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_types', [
            'id' => $ujikom->id,
            'bab_awal' => 1,
            'bab_akhir' => 25,
        ]);

        $this->actingAs($admin)
            ->put('/academic/exam-types/'.$ujikom->id, [
                'bab_awal' => 20,
                'bab_akhir' => 10,
            ])
            ->assertSessionHasErrors('bab_akhir');

        $this->actingAs($admin)
            ->put('/academic/exam-types/'.$ujikom->id, [
                'bab_awal' => 5,
            ])
            ->assertSessionHasErrors('bab_awal');

        $this->actingAs($admin)
            ->delete('/academic/exam-types/'.$ujikom->id)
            ->assertSessionHasErrors('exam_type');
    }

    public function test_shiken_delete_and_toggle_only_allowed_for_last_shiken_without_scores(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id]);
        $first = $this->shikenType($class, 10, 1);
        $second = $this->shikenType($class, 20, 11);

        $this->actingAs($admin)
            ->delete('/academic/exam-types/'.$first->id)
            ->assertSessionHasErrors('exam_type');

        $this->actingAs($admin)
            ->post('/academic/exam-types/'.$first->id.'/toggle', ['aktif' => 0])
            ->assertSessionHasErrors('exam_type');

        $this->actingAs($admin)
            ->delete('/academic/exam-types/'.$second->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('exam_types', ['id' => $second->id]);
        $this->assertDatabaseHas('exam_type_change_logs', [
            'exam_type_id' => $second->id,
            'aksi' => 'hapus',
        ]);

        $third = $this->shikenType($class, 20, 11);
        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $third->id,
            'percobaan' => 0,
            'nilai' => 80,
        ]);

        $this->actingAs($admin)
            ->delete('/academic/exam-types/'.$third->id)
            ->assertSessionHasErrors('exam_type');

        $this->actingAs($admin)
            ->post('/academic/exam-types/'.$third->id.'/toggle', ['aktif' => 0])
            ->assertSessionHasErrors('exam_type');

        $fourth = $this->shikenType($class, 30, 21);
        $this->actingAs($admin)
            ->post('/academic/exam-types/'.$fourth->id.'/toggle', ['aktif' => 0])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_types', ['id' => $fourth->id, 'aktif' => false]);
    }

    public function test_copy_config_copies_ujikom_and_shiken_to_another_class_only(): void
    {
        $admin = $this->admin();
        $source = SchoolClass::factory()->create(['nama' => 'Kelas Sumber']);
        $target = SchoolClass::factory()->create(['nama' => 'Kelas Tujuan']);

        $sourceUjikom = ExamType::query()->where('kelas_id', $source->id)->where('slot', 1)->firstOrFail();
        $sourceUjikom->update(['bab_awal' => 1, 'bab_akhir' => 25]);
        $this->shikenType($source, 15, 1);
        $this->shikenType($source, 30, 16);

        $this->actingAs($admin)
            ->post('/academic/classes/'.$target->id.'/copy-config', [
                'source_class_id' => $source->id,
                'parts' => ['ujikom', 'shiken'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_types', [
            'kelas_id' => $target->id,
            'kategori' => 'ujikom',
            'slot' => 1,
            'bab_awal' => 1,
            'bab_akhir' => 25,
        ]);
        $this->assertSame(2, ExamType::query()->where('kelas_id', $target->id)->where('kategori', 'shiken')->count());
        $this->assertDatabaseHas('exam_types', [
            'kelas_id' => $target->id,
            'kategori' => 'shiken',
            'bab_awal' => 16,
            'bab_akhir' => 30,
        ]);
        $this->assertDatabaseHas('exam_types', [
            'kelas_id' => $source->id,
            'kategori' => 'shiken',
            'bab_awal' => 1,
            'bab_akhir' => 15,
        ]);
    }

    public function test_sensei_can_view_exam_types_but_cannot_manage_them(): void
    {
        $sensei = $this->sensei();
        $examType = ExamType::factory()->create();

        $this->actingAs($sensei)->get('/academic/exam-types')->assertOk();

        $this->actingAs($sensei)
            ->post('/academic/exam-types', [
                'kelas_id' => $examType->kelas_id,
                'bab_akhir' => 10,
            ])
            ->assertForbidden();

        $this->actingAs($sensei)
            ->put('/academic/exam-types/'.$examType->id, [
                'bab_awal' => 1,
                'bab_akhir' => 20,
            ])
            ->assertForbidden();

        $this->actingAs($sensei)
            ->delete('/academic/exam-types/'.$examType->id)
            ->assertForbidden();
    }
}
