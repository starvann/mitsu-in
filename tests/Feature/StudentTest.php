<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\JobAchievement;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    private function defaultBranchId(): int
    {
        return (int) Branch::query()->where('nama', 'MITSU Batang')->value('id');
    }

    private function attachUserDetail(User $user, Branch $branch): void
    {
        $user->userDetail()->create([
            'branch_id' => $branch->id,
            'tinggi_badan' => 170,
            'berat_badan' => 60,
            'status_pernikahan' => 'Belum menikah',
            'golongan_darah' => 'O',
            'agama' => 'Islam',
            'pernah_ke_jepang' => 0,
            'punya_paspor' => 0,
            'tangan_utama' => 'kanan',
            'alamat' => 'Jl. Uji No. 1',
            'pendidikan' => [],
            'pengalaman' => [],
            'struktur_keluarga' => [],
            'tujuan_ke_jepang' => 'Bekerja',
            'tujuan_stlh_kembali' => 'Pulang',
            'kelebihan' => 'Disiplin',
            'kekurangan' => 'Pemalu',
            'hobi' => 'Membaca',
            'punya_sim_a' => 0,
        ]);
    }

    public function test_admin_can_create_student_with_official_class(): void
    {
        $class = SchoolClass::factory()->create(['nama' => 'Agustus 2026']);
        $branchId = $this->defaultBranchId();

        $this->actingAs($this->admin())->post('/academic/students', [
            'nis' => 'MGB-2026-001',
            'nama' => 'Siswa Baru',
            'jenis_kelamin' => 'Laki-laki',
            'kelas_id' => $class->id,
            'branch_id' => $branchId,
            'tanggal_masuk' => '2026-08-05',
            'status' => 'Aktif',
        ])->assertRedirect('/academic/students');

        $this->assertDatabaseHas('students', [
            'nis' => 'MGB-2026-001',
            'kelas_id' => $class->id,
            'branch_id' => $branchId,
        ]);
        $this->assertDatabaseHas('classes', [
            'id' => $class->id,
            'nama' => 'Agustus 2026',
        ]);
    }

    public function test_student_columns_split_active_and_non_active_lists(): void
    {
        $admin = $this->admin();
        Student::factory()->create(['nama' => 'Aktif Satu']);
        Student::factory()->create(['nama' => 'Nonaktif Dua', 'status' => 'Non Aktif']);

        $this->actingAs($admin)
            ->get('/academic/students')
            ->assertOk()
            ->assertSee('Aktif Satu')
            ->assertDontSee('Nonaktif Dua');

        $this->actingAs($admin)
            ->get('/academic/students?kolom=nonaktif')
            ->assertOk()
            ->assertSee('Nonaktif Dua')
            ->assertDontSee('Aktif Satu');
    }

    public function test_student_list_filters_by_angkatan_and_job(): void
    {
        $admin = $this->admin();

        $match = Student::factory()->create([
            'nama' => 'Siswa Target',
            'angkatan' => '2024',
        ]);
        JobAchievement::create([
            'student_id' => $match->id,
            'status' => 'Lolos Job',
            'jenis_pekerjaan' => 'Kaigo',
        ]);

        Student::factory()->create([
            'nama' => 'Siswa Lain',
            'angkatan' => '2025',
        ]);

        $this->actingAs($admin)
            ->get('/academic/students?angkatan=2024&job=Kaigo')
            ->assertOk()
            ->assertSee('Siswa Target')
            ->assertDontSee('Siswa Lain');
    }

    public function test_nis_must_be_unique(): void
    {
        Student::factory()->create(['nis' => 'MGB-2026-001']);

        $this->actingAs($this->admin())->post('/academic/students', [
            'nis' => 'MGB-2026-001',
            'nama' => 'Duplikat',
            'jenis_kelamin' => 'Perempuan',
            'branch_id' => $this->defaultBranchId(),
            'status' => 'Aktif',
        ])->assertSessionHasErrors('nis');
    }

    public function test_student_can_be_soft_deleted_and_restored(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();

        $this->actingAs($admin)
            ->delete('/academic/students/'.$student->id)
            ->assertRedirect('/academic/students');

        $this->assertSoftDeleted('students', ['id' => $student->id]);

        $this->actingAs($admin)
            ->post('/academic/students/'.$student->id.'/restore')
            ->assertRedirect();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'deleted_at' => null]);
    }

    public function test_admin_can_link_and_unlink_student_account(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();
        $account = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);

        $this->actingAs($admin)
            ->post('/academic/students/'.$student->id.'/link', ['user_id' => $account->id])
            ->assertRedirect();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'user_id' => $account->id]);

        $this->actingAs($admin)
            ->delete('/academic/students/'.$student->id.'/link')
            ->assertRedirect();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'user_id' => null]);
    }

    public function test_account_already_linked_to_another_student_is_rejected(): void
    {
        $admin = $this->admin();
        $account = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        Student::factory()->create(['user_id' => $account->id]);
        $other = Student::factory()->create();

        $this->actingAs($admin)
            ->post('/academic/students/'.$other->id.'/link', ['user_id' => $account->id])
            ->assertSessionHasErrors('user_id');
    }

    public function test_account_linked_to_soft_deleted_student_is_still_rejected(): void
    {
        $admin = $this->admin();
        $account = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        $deleted = Student::factory()->create(['user_id' => $account->id]);
        $deleted->delete();
        $other = Student::factory()->create();

        $this->actingAs($admin)
            ->post('/academic/students/'.$other->id.'/link', ['user_id' => $account->id])
            ->assertSessionHasErrors('user_id');
    }

    public function test_non_student_account_cannot_be_linked(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();
        $referral = User::factory()->create(['role' => 'refl', 'status' => 'accepted']);

        $this->actingAs($admin)
            ->post('/academic/students/'.$student->id.'/link', ['user_id' => $referral->id])
            ->assertSessionHasErrors('user_id');
    }

    public function test_linking_account_copies_branch_when_student_branch_is_empty(): void
    {
        $admin = $this->admin();
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();
        $student = Student::factory()->create(['branch_id' => null]);
        $account = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        $this->attachUserDetail($account, $magelang);

        $this->actingAs($admin)
            ->post('/academic/students/'.$student->id.'/link', ['user_id' => $account->id])
            ->assertRedirect();

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'user_id' => $account->id,
            'branch_id' => $magelang->id,
        ]);
    }

    public function test_linking_account_keeps_existing_student_branch(): void
    {
        $admin = $this->admin();
        $batang = Branch::query()->where('nama', 'MITSU Batang')->firstOrFail();
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();
        $student = Student::factory()->create(['branch_id' => $batang->id]);
        $account = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        $this->attachUserDetail($account, $magelang);

        $this->actingAs($admin)
            ->post('/academic/students/'.$student->id.'/link', ['user_id' => $account->id])
            ->assertRedirect();

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'branch_id' => $batang->id,
        ]);
    }

    public function test_student_list_filters_by_branch(): void
    {
        $admin = $this->admin();
        $batang = Branch::query()->where('nama', 'MITSU Batang')->firstOrFail();
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();

        Student::factory()->create(['nama' => 'Siswa Batang', 'branch_id' => $batang->id]);
        Student::factory()->create(['nama' => 'Siswa Magelang', 'branch_id' => $magelang->id]);

        $this->actingAs($admin)
            ->get('/academic/students?branch_id='.$magelang->id)
            ->assertOk()
            ->assertSee('Siswa Magelang')
            ->assertDontSee('Siswa Batang');
    }

    public function test_student_create_requires_branch(): void
    {
        $class = SchoolClass::factory()->create(['nama' => 'Agustus 2026']);

        $this->actingAs($this->admin())->post('/academic/students', [
            'nis' => 'MGB-2026-002',
            'nama' => 'Tanpa Cabang',
            'jenis_kelamin' => 'Laki-laki',
            'kelas_id' => $class->id,
            'status' => 'Aktif',
        ])->assertSessionHasErrors('branch_id');
    }
}
