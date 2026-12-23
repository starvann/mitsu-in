<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Services\Academic\DisciplineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_violation_page_renders_with_discipline_summary(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $student = Student::factory()->create(['nama' => 'Siswa Disiplin']);
        ViolationType::factory()->create(['nama' => 'Terlambat', 'poin' => 15]);
        Violation::factory()->create(['student_id' => $student->id, 'poin' => 30]);

        $this->actingAs($admin)
            ->get('/academic/violations')
            ->assertOk()
            ->assertSee('Siswa Disiplin')
            ->assertSee('Peringatan 1 (SP1)')
            ->assertSee('Master Poin Pelanggaran')
            ->assertSee('Terlambat')
            ->assertSee('15 poin');
    }

    public function test_cancelled_violations_are_excluded_from_total_and_level(): void
    {
        $student = Student::factory()->create();

        Violation::factory()->create([
            'student_id' => $student->id,
            'poin' => 20,
            'status_tindakan' => 'Selesai',
        ]);
        Violation::factory()->create([
            'student_id' => $student->id,
            'poin' => 10,
            'status_tindakan' => 'Sedang Berjalan',
        ]);
        Violation::factory()->create([
            'student_id' => $student->id,
            'poin' => 50,
            'status_tindakan' => 'Dibatalkan',
        ]);

        $service = new DisciplineService;

        $this->assertSame(30, $service->totalPoints($student));
        $this->assertSame('Peringatan 1 (SP1)', $service->level(30)['label']);
    }

    public function test_discipline_level_boundaries(): void
    {
        $service = new DisciplineService;

        $this->assertSame('Tertib & Disiplin', $service->level(0)['label']);
        $this->assertSame('Teguran Lisan', $service->level(1)['label']);
        $this->assertSame('Teguran Lisan', $service->level(24)['label']);
        $this->assertSame('Peringatan 1 (SP1)', $service->level(25)['label']);
        $this->assertSame('Peringatan 1 (SP1)', $service->level(49)['label']);
        $this->assertSame('Peringatan 2 (SP2)', $service->level(50)['label']);
        $this->assertSame('Peringatan 2 (SP2)', $service->level(74)['label']);
        $this->assertSame('Peringatan Keras (SP3 / Evaluasi)', $service->level(75)['label']);
    }

    public function test_only_admin_can_delete_violations(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $student = Student::factory()->create();

        $violation = Violation::factory()->create([
            'student_id' => $student->id,
            'diinput_oleh' => $sensei->id,
        ]);

        $this->actingAs($sensei)
            ->delete('/academic/violations/'.$violation->id)
            ->assertForbidden();
        $this->assertDatabaseHas('violations', ['id' => $violation->id]);

        $this->actingAs($admin)
            ->delete('/academic/violations/'.$violation->id)
            ->assertRedirect();
        $this->assertDatabaseMissing('violations', ['id' => $violation->id]);
    }

    public function test_store_uses_master_name_and_points_as_snapshot(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $student = Student::factory()->create();
        $type = ViolationType::factory()->create([
            'nama' => 'Terlambat masuk kelas',
            'poin' => 15,
        ]);

        $this->actingAs($sensei)->post('/academic/violations', [
            'student_id' => $student->id,
            'violation_type_id' => $type->id,
            'tanggal' => '2026-12-01',
            'poin' => 999,
            'status_tindakan' => 'Sedang Berjalan',
        ])->assertRedirect();

        $this->assertDatabaseHas('violations', [
            'student_id' => $student->id,
            'jenis_pelanggaran' => 'Terlambat masuk kelas',
            'poin' => 15,
            'diinput_oleh' => $sensei->id,
        ]);

        $type->update(['nama' => 'Nama master berubah', 'poin' => 99]);

        $this->assertDatabaseHas('violations', [
            'student_id' => $student->id,
            'jenis_pelanggaran' => 'Terlambat masuk kelas',
            'poin' => 15,
        ]);
    }

    public function test_inactive_violation_type_cannot_be_used_for_new_violation(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $student = Student::factory()->create();
        $type = ViolationType::factory()->create(['aktif' => false]);

        $this->actingAs($sensei)->post('/academic/violations', [
            'student_id' => $student->id,
            'violation_type_id' => $type->id,
            'tanggal' => '2026-12-01',
            'status_tindakan' => 'Sedang Berjalan',
        ])->assertSessionHasErrors('violation_type_id');

        $this->assertDatabaseCount('violations', 0);
    }

    public function test_only_admin_can_manage_violation_types(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);

        $this->actingAs($sensei)->post('/academic/violations/types', [
            'nama' => 'Terlambat',
            'poin' => 10,
        ])->assertForbidden();

        $this->actingAs($admin)->post('/academic/violations/types', [
            'nama' => 'Terlambat',
            'poin' => 10,
        ])->assertRedirect();

        $type = ViolationType::where('nama', 'Terlambat')->firstOrFail();
        $this->assertTrue($type->aktif);

        $this->actingAs($admin)->put('/academic/violations/types/'.$type->id, [
            'nama' => 'Terlambat masuk kelas',
            'poin' => 20,
        ])->assertRedirect();

        $type->refresh();
        $this->assertSame('Terlambat masuk kelas', $type->nama);
        $this->assertSame(20, $type->poin);

        $this->actingAs($admin)->post('/academic/violations/types/'.$type->id.'/toggle')
            ->assertRedirect();
        $this->assertFalse($type->fresh()->aktif);
    }

    public function test_violation_type_name_must_be_unique_and_points_within_range(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        ViolationType::factory()->create(['nama' => 'Terlambat']);

        $this->actingAs($admin)->post('/academic/violations/types', [
            'nama' => 'terlambat',
            'poin' => 10,
        ])->assertSessionHasErrors('nama');

        $this->actingAs($admin)->post('/academic/violations/types', [
            'nama' => 'Poin terlalu besar',
            'poin' => 1001,
        ])->assertSessionHasErrors('poin');
    }
}
