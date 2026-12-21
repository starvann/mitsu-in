<?php

namespace Tests\Feature;

use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */
    public function test_login_exist(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_login_failed(): void
    {
        $response = $this->post('/login', ['email' => '', 'password' => '']);

        $response->assertStatus(302);
    }

    public function test_register2_page_survives_refresh_with_session_draft(): void
    {
        $response = $this->withSession([
            'password' => 'P4ssword!',
            'register2_draft' => [
                'email' => 'draft@example.org',
                'nama' => 'Draft Siswa',
                'kode' => 'stdn',
                'no_hp' => '081234567890',
                'tanggal_lahir' => '2000-01-01',
            ],
        ])->get('/register2');

        $response->assertOk()->assertSee('Draft Siswa');
    }

    public function test_register2_redirects_without_session_draft(): void
    {
        $this->get('/register2')->assertRedirect('/register');
    }

    public function test_student_registration_persists_gender_and_details(): void
    {
        $branch = Branch::query()->where('nama', 'MITSU BATANG')->firstOrFail();

        $response = $this->post('/register2', [
            'nama' => 'Siswa Uji',
            'email' => 'siswa.uji@example.org',
            'password' => 'P4ssword!',
            'kode' => 'stdn',
            'no_hp' => '081234567890',
            'tanggal_lahir' => '2000-01-01',
            'branch_id' => $branch->id,
            'gender' => 'perempuan',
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
        ]);

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'email' => 'siswa.uji@example.org',
            'role' => 'stdn',
            'gender' => 'perempuan',
        ]);

        $this->assertDatabaseHas('user_details', [
            'tinggi_badan' => 170,
            'berat_badan' => 60,
            'status_pernikahan' => 'Belum menikah',
            'golongan_darah' => 'O',
            'alamat' => 'Jl. Uji No. 1, Banyuputih',
            'branch_id' => $branch->id,
        ]);
    }

    public function test_student_registration_requires_valid_branch(): void
    {
        $this->post('/register2', [
            'nama' => 'Siswa Uji',
            'email' => 'siswa.uji@example.org',
            'password' => 'P4ssword!',
            'kode' => 'stdn',
            'no_hp' => '081234567890',
            'tanggal_lahir' => '2000-01-01',
            'gender' => 'perempuan',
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
        ])->assertSessionHasErrors('branch_id');

        $this->assertDatabaseMissing('users', ['email' => 'siswa.uji@example.org']);
    }
}
