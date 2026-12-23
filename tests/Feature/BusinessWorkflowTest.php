<?php

namespace Tests\Feature;

use App\Events\PaymentProofUpdated;
use App\Events\UserRegistered;
use App\Models\Branch;
use App\Models\JobAchievement;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\User;
use App\Services\StudentFinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function branch(): Branch
    {
        return Branch::query()->first() ?? Branch::factory()->create();
    }

    private function admin(string $role, string $status = 'accepted'): User
    {
        return User::factory()->create(['role' => $role, 'status' => $status]);
    }

    private function referrer(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'refl',
            'status' => 'accepted',
            'referrer_type' => 'perorangan',
            'kode_ref_saya' => 'REF'.fake()->unique()->numerify('#####'),
        ], $attributes));
    }

    private function studentAccount(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'stdn',
            'status' => 'accepted',
        ], $attributes));
    }

    private function linkedStudent(User $account, array $attributes = []): Student
    {
        return Student::factory()->create(array_merge([
            'user_id' => $account->id,
            'branch_id' => $this->branch()->id,
            'status' => 'Aktif',
        ], $attributes));
    }

    private function profilePayload(): array
    {
        return [
            'branch_id' => $this->branch()->id,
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
            'pengalaman' => [],
            'struktur_keluarga' => [
                [
                    'relasi' => 'Ayah',
                    'nama' => 'Bapak Uji',
                    'umur' => 50,
                    'pekerjaan' => 'Petani',
                    'gaji' => 'Rp3.000.000',
                ],
            ],
            'tujuan_ke_jepang' => 'Bekerja',
            'tujuan_stlh_kembali' => 'Pulang',
            'kelebihan' => 'Disiplin',
            'kekurangan' => 'Pemalu',
            'hobi' => 'Membaca',
            'punya_sim_a' => 0,
        ];
    }

    private function recordPayment(User $student, string $type, int $amount, string $paidAt = '2026-12-20'): StudentPayment
    {
        return $student->payments()->create([
            'type' => $type,
            'amount' => $amount,
            'paid_at' => $paidAt,
        ]);
    }

    public function test_admin_akademik_runs_academic_modules_without_job_fields_or_restore_access(): void
    {
        $akademik = $this->admin(User::ROLE_AKADEMIK);
        $class = SchoolClass::factory()->create();
        $branch = $this->branch();
        $student = Student::factory()->create([
            'kelas_id' => $class->id,
            'branch_id' => $branch->id,
            'status' => 'Aktif',
        ]);

        $this->actingAs($akademik)->get('/academic')->assertOk();
        $this->actingAs($akademik)->get('/academic/students/create')->assertOk();
        $backupPage = $this->actingAs($akademik)->get('/academic/settings/backup')->assertOk();
        $backupPage->assertDontSee('Pratinjau migrasi backup');
        $backupPage->assertDontSee('Restore langsung');
        $this->actingAs($akademik)->get('/academic/settings/backup/export')->assertOk();

        $this->actingAs($akademik)->get('/academic/settings/branding')->assertForbidden();
        $this->actingAs($akademik)
            ->post('/academic/settings/backup/import', [
                'file' => UploadedFile::fake()->createWithContent('backup.json', json_encode([
                    'format' => 'mitsu-in-backup',
                    'version' => 1,
                    'students' => [],
                ])),
            ])
            ->assertForbidden();

        $this->actingAs($akademik)
            ->put('/academic/students/'.$student->id, [
                'nis' => $student->nis,
                'nama' => 'Siswa Akademik',
                'jenis_kelamin' => 'Laki-laki',
                'kelas_id' => $class->id,
                'branch_id' => $branch->id,
                'status' => 'Lolos Job',
                'tanggal_lulus_job' => '2026-12-01',
            ])
            ->assertRedirect('/academic/students/'.$student->id);

        $student->refresh();
        $this->assertSame('Aktif', $student->status->value);
        $this->assertNull($student->tanggal_lulus_job);

        $this->actingAs($akademik)
            ->post('/academic/achievements/job', [
                'student_id' => $student->id,
                'status' => 'Lolos Job',
            ])
            ->assertForbidden();
        $this->actingAs($akademik)->get('/dashboard/finance')->assertForbidden();
        $this->actingAs($akademik)->get('/dashboard/jobplacement')->assertForbidden();
    }

    public function test_marketing_manages_student_account_documents_and_initial_payment_only(): void
    {
        Storage::fake('local');
        $marketing = $this->admin(User::ROLE_MARKETING);
        $financeAdmin = $this->admin(User::ROLE_FINANCE);
        $referrer = $this->referrer();

        $pending = $this->studentAccount(['status' => 'pending', 'nama' => 'Siswa Pending']);
        $linked = $this->studentAccount(['nama' => 'Siswa Terkait']);
        $student = $this->linkedStudent($linked, ['nama' => 'Siswa Terkait']);
        $pending->userDetail()->create($this->profilePayload());
        $linked->userDetail()->create($this->profilePayload());

        $this->actingAs($marketing)
            ->get('/dashboard/users?tab=admin_finance')
            ->assertOk()
            ->assertSee('Siswa Pending')
            ->assertDontSee($financeAdmin->email);

        $this->actingAs($marketing)
            ->put('/dashboard/edit-user/'.$pending->id, [
                'stat_only' => true,
                'status' => 'accepted',
            ])
            ->assertRedirect('/dashboard/view-user/'.$pending->id);
        $this->assertSame('accepted', $pending->fresh()->status);

        $this->actingAs($marketing)->get('/dashboard/edit-user/'.$referrer->id)->assertForbidden();
        $this->actingAs($marketing)->get('/dashboard/edit-user/'.$financeAdmin->id)->assertForbidden();

        $docsPage = $this->actingAs($marketing)
            ->get(route('dashboard.marketing.documents', $linked))
            ->assertOk();

        $this->actingAs($marketing)
            ->post(route('dashboard.marketing.documents.update', $linked), [
                'dok_ktp' => UploadedFile::fake()->create('ktp.pdf', 50, 'application/pdf'),
            ])
            ->assertRedirect(route('dashboard.marketing.documents', $linked));

        $student->refresh();
        $this->assertStringStartsWith('student-documents/', $student->dok_ktp);
        Storage::disk('local')->assertExists($student->dok_ktp);

        $urls = $this->actingAs($marketing)
            ->get(route('dashboard.marketing.documents', $linked))
            ->assertOk()
            ->viewData('documentUrls');
        $this->assertNotNull($urls['dok_ktp']);
        $this->actingAs($marketing)->get($urls['dok_ktp'])->assertOk();
        $this->actingAs($financeAdmin)->get($urls['dok_ktp'])->assertForbidden();

        $this->actingAs($marketing)
            ->post(route('dashboard.marketing.verify-payment', $pending))
            ->assertRedirect();
        $this->assertSame('accepted', $pending->fresh()->status);
        $this->assertDatabaseHas('student_payments', [
            'user_id' => $pending->id,
            'type' => StudentPayment::TYPE_PENDAFTARAN,
            'amount' => StudentFinanceService::REGISTRATION_FEE,
        ]);

        $this->actingAs($marketing)->get('/academic')->assertForbidden();
        $this->actingAs($marketing)->get('/dashboard/finance')->assertForbidden();
        $this->actingAs($marketing)->get('/dashboard/jobplacement')->assertForbidden();
    }

    public function test_finance_handles_package_pelunasan_and_referrer_fee_with_archive_recalculation(): void
    {
        $finance = $this->admin(User::ROLE_FINANCE);
        $referrer = $this->referrer(['referrer_type' => 'sekolah', 'nama' => 'SMA Mitra']);
        $account = $this->studentAccount(['referrer_id' => $referrer->id]);
        $student = $this->linkedStudent($account);

        $this->recordPayment($account, StudentPayment::TYPE_PENDAFTARAN, 500_000);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.payments.store', $account), [
                'type' => StudentPayment::TYPE_LANJUTAN,
                'amount' => 3_500_000,
                'paid_at' => '2026-12-20',
            ])
            ->assertRedirect(route('dashboard.finance.show', $account));

        $this->actingAs($finance)
            ->post(route('dashboard.finance.pelunasan.update', $account), [
                'pelunasan_amount' => 2_000_000,
            ])
            ->assertRedirect(route('dashboard.finance.show', $account));

        $this->actingAs($finance)
            ->post(route('dashboard.finance.payments.store', $account), [
                'type' => StudentPayment::TYPE_PELUNASAN,
                'amount' => 2_000_000,
                'paid_at' => '2026-12-21',
            ])
            ->assertSessionHasErrors('type');

        $this->actingAs($finance)
            ->post(route('dashboard.finance.fee.toggle', [$account, 1]), ['paid' => 1])
            ->assertRedirect(route('dashboard.finance.show', $account));
        $this->assertNotNull($account->fresh()->fee_stage_1_paid_at);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.fee.toggle', [$account, 2]), ['paid' => 1])
            ->assertSessionHasErrors('fee');

        $this->actingAs($finance)
            ->post(route('dashboard.jobplacement.update', $student), [
                'status' => 'Lolos Job',
                'tanggal_lulus_job' => '2026-12-22',
            ])
            ->assertForbidden();

        $student->update(['status' => 'Lolos Job']);
        JobAchievement::create([
            'student_id' => $student->id,
            'status' => 'Lolos Job',
        ]);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.payments.store', $account), [
                'type' => StudentPayment::TYPE_PELUNASAN,
                'amount' => 2_000_000,
                'paid_at' => '2026-12-21',
            ])
            ->assertRedirect(route('dashboard.finance.show', $account));

        $this->actingAs($finance)
            ->post(route('dashboard.finance.fee.toggle', [$account, 2]), ['paid' => 1])
            ->assertRedirect(route('dashboard.finance.show', $account));

        $account->refresh();
        $this->assertNotNull($account->fee_stage_2_paid_at);
        $this->assertNotNull($account->archived_at);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.fee.toggle', [$account, 1]), ['paid' => 0])
            ->assertRedirect(route('dashboard.finance.show', $account));
        $this->assertNull($account->fresh()->archived_at);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.fee.toggle', [$account, 1]), ['paid' => 1])
            ->assertRedirect(route('dashboard.finance.show', $account));
        $this->assertNotNull($account->fresh()->archived_at);

        $this->actingAs($finance)->get('/academic')->assertForbidden();
        $this->actingAs($finance)->get('/dashboard/jobplacement')->assertForbidden();
        $this->actingAs($finance)->get('/dashboard/marketing/documents/'.$account->id)->assertForbidden();

        $noReferrer = $this->studentAccount();
        $noReferrerStudent = $this->linkedStudent($noReferrer);
        $noReferrerStudent->update(['status' => 'Lolos Job']);
        JobAchievement::create(['student_id' => $noReferrerStudent->id, 'status' => 'Lolos Job']);
        $this->recordPayment($noReferrer, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $this->recordPayment($noReferrer, StudentPayment::TYPE_LANJUTAN, 3_500_000);

        $accountNoRef = $noReferrer->fresh();
        $accountNoRef->update(['pelunasan_amount' => 1_000_000]);
        $this->recordPayment($accountNoRef, StudentPayment::TYPE_PELUNASAN, 1_000_000);
        $this->assertNotNull($accountNoRef->fresh()->archived_at);
    }

    public function test_jobplacement_syncs_job_status_student_status_and_date_both_ways(): void
    {
        $jobplacement = $this->admin(User::ROLE_JOBPLACEMENT);
        $account = $this->studentAccount();
        $student = $this->linkedStudent($account);
        $this->recordPayment($account, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $this->recordPayment($account, StudentPayment::TYPE_LANJUTAN, 3_500_000);
        $account->update(['pelunasan_amount' => 1_000_000]);
        $this->recordPayment($account, StudentPayment::TYPE_PELUNASAN, 1_000_000);
        $this->assertNull($account->fresh()->archived_at);

        $this->actingAs($jobplacement)
            ->post(route('dashboard.jobplacement.update', $student), [
                'status' => 'Lolos Job',
                'tanggal_lulus_job' => '2026-12-01',
            ])
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('Lolos Job', $student->status->value);
        $this->assertSame('2026-12-01', $student->tanggal_lulus_job?->toDateString());
        $this->assertSame('Lolos Job', $student->job?->status?->value);
        $this->assertNotNull($account->fresh()->archived_at);

        $this->actingAs($jobplacement)
            ->post(route('dashboard.jobplacement.update', $student), [
                'status' => 'Tahap Wawancara',
                'tanggal_lulus_job' => '',
            ])
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('Aktif', $student->status->value);
        $this->assertNull($student->tanggal_lulus_job);
        $this->assertSame('Tahap Wawancara', $student->job?->status?->value);
        $this->assertNull($account->fresh()->archived_at);

        $this->actingAs($jobplacement)->get('/academic')->assertForbidden();
        $this->actingAs($jobplacement)->get('/dashboard/finance')->assertForbidden();

        $superadmin = $this->admin(User::ROLE_SUPERADMIN);
        $otherAccount = $this->studentAccount();
        $otherStudent = $this->linkedStudent($otherAccount);
        $this->actingAs($superadmin)
            ->post('/academic/achievements/job', [
                'student_id' => $otherStudent->id,
                'status' => 'Lolos Job',
            ])
            ->assertRedirect();
        $this->assertSame('Lolos Job', $otherStudent->fresh()->status->value);
    }

    public function test_registration_and_payment_notifications_only_go_to_marketing(): void
    {
        $marketing = $this->admin(User::ROLE_MARKETING);
        $superadmin = $this->admin(User::ROLE_SUPERADMIN);
        $akademik = $this->admin(User::ROLE_AKADEMIK);
        $finance = $this->admin(User::ROLE_FINANCE);
        $jobplacement = $this->admin(User::ROLE_JOBPLACEMENT);
        $student = $this->studentAccount(['status' => 'pending']);

        event(new UserRegistered($student));

        $this->assertSame(1, $marketing->fresh()->notifications()->count());
        foreach ([$superadmin, $akademik, $finance, $jobplacement] as $admin) {
            $this->assertSame(0, $admin->fresh()->notifications()->count());
        }

        event(new PaymentProofUpdated($student));

        $this->assertSame(2, $marketing->fresh()->notifications()->count());
        foreach ([$superadmin, $akademik, $finance, $jobplacement] as $admin) {
            $this->assertSame(0, $admin->fresh()->notifications()->count());
        }
    }

    public function test_referrer_dashboard_shows_active_students_status_and_summary_with_archive_tab(): void
    {
        $referrer = $this->referrer(['nama' => 'Sekolah Referral', 'referrer_type' => 'sekolah']);

        $paidAccount = $this->studentAccount(['referrer_id' => $referrer->id, 'nama' => 'Siswa Lunas']);
        $this->linkedStudent($paidAccount);
        $this->recordPayment($paidAccount, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $this->recordPayment($paidAccount, StudentPayment::TYPE_LANJUTAN, 3_500_000);
        $paidAccount->update([
            'pelunasan_amount' => 1_000_000,
            'fee_stage_1_paid_at' => now(),
        ]);
        $this->recordPayment($paidAccount, StudentPayment::TYPE_PELUNASAN, 1_000_000);

        $eligibleAccount = $this->studentAccount(['referrer_id' => $referrer->id, 'nama' => 'Siswa Bisa Cair']);
        $eligibleStudent = $this->linkedStudent($eligibleAccount, ['status' => 'Lolos Job']);
        JobAchievement::create(['student_id' => $eligibleStudent->id, 'status' => 'Lolos Job']);
        $this->recordPayment($eligibleAccount, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $eligibleAccount->update(['pelunasan_amount' => 1_000_000]);
        $this->recordPayment($eligibleAccount, StudentPayment::TYPE_PELUNASAN, 1_000_000);

        $archivedAccount = $this->studentAccount([
            'referrer_id' => $referrer->id,
            'nama' => 'Siswa Terarsip',
            'archived_at' => now(),
        ]);
        $archivedStudent = $this->linkedStudent($archivedAccount, ['status' => 'Lolos Job']);
        JobAchievement::create(['student_id' => $archivedStudent->id, 'status' => 'Lolos Job']);
        $this->recordPayment($archivedAccount, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $this->recordPayment($archivedAccount, StudentPayment::TYPE_LANJUTAN, 3_500_000);
        $archivedAccount->update([
            'pelunasan_amount' => 1_000_000,
            'fee_stage_1_paid_at' => now(),
            'fee_stage_2_paid_at' => now(),
        ]);
        $this->recordPayment($archivedAccount, StudentPayment::TYPE_PELUNASAN, 1_000_000);
        $archivedAccount->update(['archived_at' => now()]);

        $response = $this->actingAs($referrer->fresh())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Siswa Lunas')
            ->assertSee('Siswa Bisa Cair')
            ->assertDontSee('Siswa Terarsip');

        $response->assertViewHas('summary', function (array $summary): bool {
            return $summary['referrals'] === 2
                && $summary['paid'] === 1
                && $summary['unpaid'] === 1;
        });

        $rows = collect($response->viewData('refUsers'))->keyBy(fn (array $row): string => $row['user']->nama);
        $this->assertTrue($rows['Siswa Lunas']['paid']);
        $this->assertTrue($rows['Siswa Lunas']['stage_1_paid']);
        $this->assertSame('Belum bisa', $rows['Siswa Lunas']['pencairan']);
        $this->assertFalse($rows['Siswa Bisa Cair']['paid']);
        $this->assertSame('Bisa dicairkan', $rows['Siswa Bisa Cair']['pencairan']);

        $this->actingAs($referrer->fresh())
            ->get('/dashboard?arsip=1')
            ->assertOk()
            ->assertSee('Siswa Terarsip')
            ->assertDontSee('Siswa Lunas')
            ->assertViewHas('summary', fn (array $summary): bool => $summary['referrals'] === 2);
    }

    public function test_archived_students_are_hidden_from_active_lists_but_available_in_archives_and_academic_job_lists(): void
    {
        $superadmin = $this->admin(User::ROLE_SUPERADMIN);
        $finance = $this->admin(User::ROLE_FINANCE);
        $marketing = $this->admin(User::ROLE_MARKETING);
        $jobplacement = $this->admin(User::ROLE_JOBPLACEMENT);

        $archivedAccount = $this->studentAccount(['nama' => 'Siswa Arsip Unik']);
        $this->linkedStudent($archivedAccount, ['nama' => 'Siswa Arsip Unik']);
        $archivedAccount->update(['archived_at' => now()]);
        $activeAccount = $this->studentAccount(['nama' => 'Siswa Aktif Unik']);
        $this->linkedStudent($activeAccount, ['nama' => 'Siswa Aktif Unik']);

        $this->actingAs($finance)
            ->get('/dashboard/finance')
            ->assertOk()
            ->assertSee('Siswa Aktif Unik')
            ->assertDontSee('Siswa Arsip Unik');
        $this->actingAs($finance)
            ->get('/dashboard/finance?arsip=1')
            ->assertOk()
            ->assertSee('Siswa Arsip Unik');

        $this->actingAs($marketing)
            ->get('/dashboard/users?tab=stdn')
            ->assertOk()
            ->assertSee('Siswa Aktif Unik')
            ->assertDontSee('Siswa Arsip Unik');
        $this->actingAs($marketing)
            ->get('/dashboard/users?tab=stdn&archived=1')
            ->assertOk()
            ->assertSee('Siswa Arsip Unik');

        $this->actingAs($superadmin)
            ->get('/academic/students')
            ->assertOk()
            ->assertSee('Siswa Arsip Unik');
        $this->actingAs($jobplacement)
            ->get('/dashboard/jobplacement')
            ->assertOk()
            ->assertSee('Siswa Arsip Unik');
    }

    public function test_referrer_registration_category_and_student_referral_id_relation(): void
    {
        $this->post('/register', [
            'nama' => 'Sekolah Mitra Baru',
            'email' => 'sekolah@example.org',
            'password' => 'P4ssword!',
            'password_confirm' => 'P4ssword!',
            'kode' => 'refl',
            'referrer_type' => 'sekolah',
            'no_hp' => '081234567890',
            'tanggal_lahir' => '1990-01-01',
        ])->assertRedirect('login');

        $referrer = User::where('email', 'sekolah@example.org')->firstOrFail();
        $this->assertSame('refl', $referrer->role);
        $this->assertSame('sekolah', $referrer->referrer_type);
        $this->assertSame('accepted', $referrer->status);
        $this->assertNotEmpty($referrer->kode_ref_saya);

        $this->post('/register', [
            'nama' => 'Admin Palsu',
            'email' => 'admin-palsu@example.org',
            'password' => 'P4ssword!',
            'password_confirm' => 'P4ssword!',
            'kode' => 'admn',
            'no_hp' => '081234567890',
            'tanggal_lahir' => '1990-01-01',
        ])->assertSessionHasErrors('kode');
        $this->assertDatabaseMissing('users', ['email' => 'admin-palsu@example.org']);

        $this->post('/register2', array_merge([
            'nama' => 'Siswa Referral',
            'email' => 'siswa.ref@example.org',
            'password' => 'P4ssword!',
            'kode' => 'stdn',
            'kode_ref' => $referrer->kode_ref_saya,
            'no_hp' => '081234567890',
            'tanggal_lahir' => '2000-01-01',
            'gender' => 'perempuan',
        ], $this->profilePayload()))->assertRedirect('/login');

        $student = User::where('email', 'siswa.ref@example.org')->firstOrFail();
        $this->assertSame('stdn', $student->role);
        $this->assertSame($referrer->id, $student->referrer_id);

        $this->post('/register', [
            'nama' => 'Sekolah Mitra Baru',
            'email' => 'sekolah-duplikat@example.org',
            'password' => 'P4ssword!',
            'password_confirm' => 'P4ssword!',
            'kode' => 'refl',
            'referrer_type' => 'sekolah',
            'no_hp' => '081234567890',
            'tanggal_lahir' => '1990-01-01',
        ])->assertSessionHasErrors('nama');
        $this->assertDatabaseMissing('users', ['email' => 'sekolah-duplikat@example.org']);
    }
}
