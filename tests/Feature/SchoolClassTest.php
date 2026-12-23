<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolClassTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_class(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($admin)->post('/academic/classes', [
            'nama' => 'Agustus 2026',
            'tanggal_mulai' => '2026-08-01',
        ])->assertRedirect();

        $this->assertDatabaseHas('classes', ['nama' => 'Agustus 2026']);
    }

    public function test_class_name_must_be_unique(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        SchoolClass::factory()->create(['nama' => 'Agustus 2026']);

        $this->actingAs($admin)->post('/academic/classes', [
            'nama' => 'Agustus 2026',
        ])->assertSessionHasErrors('nama');
    }

    public function test_class_with_students_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        $class = SchoolClass::factory()->create();
        Student::factory()->create(['kelas_id' => $class->id]);

        $this->actingAs($admin)
            ->delete('/academic/classes/'.$class->id)
            ->assertSessionHasErrors('class');

        $this->assertDatabaseHas('classes', ['id' => $class->id]);
    }

    public function test_empty_class_can_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        $class = SchoolClass::factory()->create();

        $this->actingAs($admin)
            ->delete('/academic/classes/'.$class->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('classes', ['id' => $class->id]);
    }
}
