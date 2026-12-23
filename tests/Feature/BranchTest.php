<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    private function createStudentAccount(Branch $branch): User
    {
        $user = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        $user->userDetail()->create($this->userDetailPayload($branch));

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function userDetailPayload(Branch $branch): array
    {
        return [
            'branch_id' => $branch->id,
            'tinggi_badan' => 170,
            'berat_badan' => 60,
            'status_pernikahan' => 'Belum menikah',
            'golongan_darah' => 'O',
            'agama' => 'Islam',
            'pernah_ke_jepang' => 0,
            'punya_paspor' => 0,
            'tangan_utama' => 'kanan',
            'alamat' => 'Jl. Uji No. 1, Banyuputih',
            'pendidikan' => [
                ['tahun' => 2019, 'nama_sekolah' => 'SMA Negeri 1', 'jurusan' => 'IPA'],
            ],
            'pengalaman' => ['Magang 6 bulan'],
            'struktur_keluarga' => [
                [
                    'relasi' => 'Ayah',
                    'nama' => 'Bapak Uji',
                    'umur' => 50,
                    'pekerjaan' => 'Petani',
                    'gaji' => 'Rp3.000.000',
                ],
            ],
            'tujuan_ke_jepang' => 'Bekerja di Jepang',
            'tujuan_stlh_kembali' => 'Membangun usaha',
            'kelebihan' => 'Disiplin',
            'kekurangan' => 'Pemalu',
            'hobi' => 'Membaca',
            'punya_sim_a' => 0,
        ];
    }

    public function test_settings_page_lists_seeded_branches(): void
    {
        $this->actingAs($this->admin())
            ->get('/academic/settings')
            ->assertOk()
            ->assertSee('MITSU Batang')
            ->assertSee('MITSU Magelang');
    }

    public function test_admin_can_create_rename_and_delete_unused_branch(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/academic/settings/branches', ['nama' => 'mitsu semarang'])
            ->assertRedirect();

        $branch = Branch::query()->where('nama', 'mitsu semarang')->firstOrFail();

        $this->actingAs($admin)
            ->put('/academic/settings/branches/'.$branch->id, ['nama' => 'Mitsu Solo'])
            ->assertRedirect();

        $this->assertDatabaseHas('branches', ['id' => $branch->id, 'nama' => 'Mitsu Solo']);

        $this->actingAs($admin)
            ->delete('/academic/settings/branches/'.$branch->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('branches', ['id' => $branch->id]);
    }

    public function test_rename_only_changes_capitalization(): void
    {
        $admin = $this->admin();
        $branch = Branch::query()->where('nama', 'MITSU Batang')->firstOrFail();

        $this->actingAs($admin)
            ->put('/academic/settings/branches/'.$branch->id, ['nama' => 'MITSU Batang'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'nama' => 'MITSU Batang',
        ]);
    }

    public function test_branch_name_must_be_unique_case_insensitively(): void
    {
        $admin = $this->admin();
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();

        $this->actingAs($admin)
            ->post('/academic/settings/branches', ['nama' => 'mitsu batang'])
            ->assertSessionHasErrors('nama');

        $this->actingAs($admin)
            ->put('/academic/settings/branches/'.$magelang->id, ['nama' => 'mitsu batang'])
            ->assertSessionHasErrors('nama');
    }

    public function test_branch_in_use_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();
        Student::factory()->create(['branch_id' => $magelang->id]);

        $this->actingAs($admin)
            ->delete('/academic/settings/branches/'.$magelang->id)
            ->assertSessionHasErrors('branch');

        $this->assertDatabaseHas('branches', ['id' => $magelang->id]);
    }

    public function test_last_branch_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $batang = Branch::query()->where('nama', 'MITSU Batang')->firstOrFail();
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();

        $this->actingAs($admin)
            ->delete('/academic/settings/branches/'.$magelang->id)
            ->assertRedirect();

        $this->actingAs($admin)
            ->delete('/academic/settings/branches/'.$batang->id)
            ->assertSessionHasErrors('branch');

        $this->assertDatabaseHas('branches', ['id' => $batang->id]);
    }

    public function test_sensei_cannot_manage_branches(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $branch = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();

        $this->actingAs($sensei)
            ->post('/academic/settings/branches', ['nama' => 'MITSU BARU'])
            ->assertForbidden();

        $this->actingAs($sensei)
            ->put('/academic/settings/branches/'.$branch->id, ['nama' => 'MITSU BARU'])
            ->assertForbidden();

        $this->actingAs($sensei)
            ->delete('/academic/settings/branches/'.$branch->id)
            ->assertForbidden();
    }

    public function test_user_list_filters_by_branch_and_shows_branch(): void
    {
        $admin = $this->admin();
        $batang = Branch::query()->where('nama', 'MITSU Batang')->firstOrFail();
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();

        $magelangAccount = $this->createStudentAccount($magelang);
        $batangAccount = $this->createStudentAccount($batang);

        $this->actingAs($admin)
            ->get('/dashboard/users?tab=stdn&branch_id='.$magelang->id)
            ->assertOk()
            ->assertSee($magelangAccount->nama)
            ->assertDontSee($batangAccount->nama)
            ->assertSee('MITSU Magelang');
    }

    public function test_user_detail_displays_branch(): void
    {
        $admin = $this->admin();
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();
        $account = $this->createStudentAccount($magelang);

        $this->actingAs($admin)
            ->get('/dashboard/view-user/'.$account->id)
            ->assertOk()
            ->assertSee('MITSU Magelang');
    }

    public function test_admin_can_update_student_branch_via_user_edit(): void
    {
        $admin = $this->admin();
        $batang = Branch::query()->where('nama', 'MITSU Batang')->firstOrFail();
        $magelang = Branch::query()->where('nama', 'MITSU Magelang')->firstOrFail();
        $account = $this->createStudentAccount($batang);

        $this->actingAs($admin)
            ->get('/dashboard/edit-user/'.$account->id)
            ->assertOk()
            ->assertSee('MITSU Batang');

        $payload = array_merge($this->userDetailPayload($magelang), [
            'status' => 'accepted',
            'role' => 'stdn',
            'nama' => $account->nama,
            'email' => $account->email,
            'no_hp' => $account->no_hp,
            'tanggal_lahir' => $account->tanggal_lahir?->format('Y-m-d'),
            'gender' => 'perempuan',
        ]);

        $this->actingAs($admin)
            ->put('/dashboard/edit-user/'.$account->id, $payload)
            ->assertRedirect('/dashboard/view-user/'.$account->id);

        $this->assertDatabaseHas('user_details', [
            'user_id' => $account->id,
            'branch_id' => $magelang->id,
        ]);
    }
}
