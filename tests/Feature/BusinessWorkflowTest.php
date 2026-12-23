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

    private function recordPayment(Student $student, string $type, int $amount, string $paidAt = '2026-12-20'): StudentPayment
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
        $pendingStudent = $this->linkedStudent($pending, ['nama' => 'Siswa Pending']);
        $linked = $this->studentAccount(['nama' => 'Siswa Terkait']);
        $student = $this->linkedStudent($linked, ['nama' => 'Siswa Terkait']);
        $pending->userDetail()->create($this->profilePayload());
        $linked->userDetail()->create($this->profilePayload());

        $this->actingAs($marketing)
            ->get('/dashboard/users?tab=stdn')
            ->assertOk()
            ->assertSee('Siswa Pending')
            ->assertDontSee($financeAdmin->email);

        $this->actingAs($marketing)
            ->put('/dashboard/edit-user/'.$pending->id, [
                'stat_only' => true,
                'status' => 'accepted',
            ])
            ->assertForbidden();
        $this->assertSame('pending', $pending->fresh()->status);

        $this->actingAs($marketing)->get('/dashboard/edit-user/'.$referrer->id)->assertForbidden();
        $this->actingAs($marketing)->get('/dashboard/edit-user/'.$financeAdmin->id)->assertForbidden();

        $studentDetail = $this->actingAs($marketing)
            ->get('/dashboard/view-user/'.$linked->id)
            ->assertOk();
        $studentDetail->assertDontSee('dashboard/presences/'.$linked->id);
        $studentDetail->assertDontSee('id="presenceBox"', false);
        $this->actingAs($marketing)->get('/dashboard/presences/'.$linked->id)->assertForbidden();
        $this->actingAs($marketing)->get('/presence/percentage/'.$linked->id)->assertForbidden();

        $docsPage = $this->actingAs($marketing)
            ->get(route('dashboard.marketing.documents', $student))
            ->assertOk();
        $docsPage->assertSee('Siswa Terkait');

        $this->actingAs($marketing)
            ->post(route('dashboard.marketing.documents.update', $student), [
                'dok_ktp' => UploadedFile::fake()->create('ktp.pdf', 50, 'application/pdf'),
            ])
            ->assertRedirect(route('dashboard.marketing.documents', $student));

        $student->refresh();
        $this->assertStringStartsWith('student-documents/', $student->dok_ktp);
        Storage::disk('local')->assertExists($student->dok_ktp);

        $urls = $this->actingAs($marketing)
            ->get(route('dashboard.marketing.documents', $student))
            ->assertOk()
            ->viewData('documentUrls');
        $this->assertNotNull($urls['dok_ktp']);
        $this->actingAs($marketing)->get($urls['dok_ktp'])->assertOk();
        $this->actingAs($financeAdmin)->get($urls['dok_ktp'])->assertForbidden();

        $this->actingAs($marketing)
            ->post(route('dashboard.marketing.verify-payment', $pendingStudent))
            ->assertRedirect();
        $this->assertSame('accepted', $pending->fresh()->status);
        $this->assertDatabaseHas('student_payments', [
            'student_id' => $pendingStudent->id,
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
        $account = $this->studentAccount();
        $student = $this->linkedStudent($account, ['referrer_id' => $referrer->id]);

        $this->recordPayment($student, StudentPayment::TYPE_PENDAFTARAN, 500_000);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.payments.store', $student), [
                'type' => StudentPayment::TYPE_LANJUTAN,
                'amount' => 3_500_000,
                'paid_at' => '2026-12-20',
            ])
            ->assertRedirect(route('dashboard.finance.show', $student));

        $this->actingAs($finance)
            ->post(route('dashboard.finance.pelunasan.update', $student), [
                'pelunasan_amount' => 2_000_000,
            ])
            ->assertRedirect(route('dashboard.finance.show', $student));

        $this->actingAs($finance)
            ->post(route('dashboard.finance.payments.store', $student), [
                'type' => StudentPayment::TYPE_PELUNASAN,
                'amount' => 2_000_000,
                'paid_at' => '2026-12-21',
            ])
            ->assertSessionHasErrors('type');

        $this->actingAs($finance)
            ->post(route('dashboard.finance.fee.toggle', [$student, 1]), ['paid' => 1])
            ->assertRedirect(route('dashboard.finance.show', $student));
        $this->assertNotNull($student->fresh()->fee_stage_1_paid_at);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.fee.toggle', [$student, 2]), ['paid' => 1])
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
            ->post(route('dashboard.finance.payments.store', $student), [
                'type' => StudentPayment::TYPE_PELUNASAN,
                'amount' => 2_000_000,
                'paid_at' => '2026-12-21',
            ])
            ->assertRedirect(route('dashboard.finance.show', $student));

        $this->actingAs($finance)
            ->post(route('dashboard.finance.fee.toggle', [$student, 2]), ['paid' => 1])
            ->assertRedirect(route('dashboard.finance.show', $student));

        $student->refresh();
        $this->assertNotNull($student->fee_stage_2_paid_at);
        $this->assertNotNull($student->archived_at);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.fee.toggle', [$student, 1]), ['paid' => 0])
            ->assertRedirect(route('dashboard.finance.show', $student));
        $this->assertNull($student->fresh()->archived_at);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.fee.toggle', [$student, 1]), ['paid' => 1])
            ->assertRedirect(route('dashboard.finance.show', $student));
        $this->assertNotNull($student->fresh()->archived_at);

        $this->actingAs($finance)->get('/academic')->assertForbidden();
        $this->actingAs($finance)->get('/dashboard/jobplacement')->assertForbidden();
        $this->actingAs($finance)->get('/dashboard/marketing/documents/'.$student->id)->assertForbidden();

        $noReferrerStudent = Student::factory()->create([
            'branch_id' => $this->branch()->id,
            'status' => 'Lolos Job',
        ]);
        JobAchievement::create(['student_id' => $noReferrerStudent->id, 'status' => 'Lolos Job']);
        $this->recordPayment($noReferrerStudent, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $this->recordPayment($noReferrerStudent, StudentPayment::TYPE_LANJUTAN, 3_500_000);

        $noReferrerStudent->update(['pelunasan_amount' => 1_000_000]);
        $this->recordPayment($noReferrerStudent, StudentPayment::TYPE_PELUNASAN, 1_000_000);
        $this->assertNotNull($noReferrerStudent->fresh()->archived_at);
    }

    public function test_jobplacement_syncs_job_status_student_status_and_date_both_ways(): void
    {
        $jobplacement = $this->admin(User::ROLE_JOBPLACEMENT);
        $account = $this->studentAccount();
        $student = $this->linkedStudent($account);
        $this->recordPayment($student, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $this->recordPayment($student, StudentPayment::TYPE_LANJUTAN, 3_500_000);
        $student->update(['pelunasan_amount' => 1_000_000]);
        $this->recordPayment($student, StudentPayment::TYPE_PELUNASAN, 1_000_000);
        $this->assertNull($student->fresh()->archived_at);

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
        $this->assertNotNull($student->fresh()->archived_at);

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
        $this->assertNull($student->fresh()->archived_at);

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

        $paidAccount = $this->studentAccount(['nama' => 'Siswa Lunas']);
        $paidStudent = $this->linkedStudent($paidAccount, ['referrer_id' => $referrer->id, 'nama' => 'Siswa Lunas']);
        $this->recordPayment($paidStudent, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $this->recordPayment($paidStudent, StudentPayment::TYPE_LANJUTAN, 3_500_000);
        $paidStudent->update([
            'pelunasan_amount' => 1_000_000,
            'fee_stage_1_paid_at' => now(),
        ]);
        $this->recordPayment($paidStudent, StudentPayment::TYPE_PELUNASAN, 1_000_000);

        $eligibleAccount = $this->studentAccount(['nama' => 'Siswa Bisa Cair']);
        $eligibleStudent = $this->linkedStudent($eligibleAccount, [
            'referrer_id' => $referrer->id,
            'nama' => 'Siswa Bisa Cair',
            'status' => 'Lolos Job',
        ]);
        JobAchievement::create(['student_id' => $eligibleStudent->id, 'status' => 'Lolos Job']);
        $this->recordPayment($eligibleStudent, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $eligibleStudent->update(['pelunasan_amount' => 1_000_000]);
        $this->recordPayment($eligibleStudent, StudentPayment::TYPE_PELUNASAN, 1_000_000);

        $archivedAccount = $this->studentAccount(['nama' => 'Siswa Terarsip']);
        $archivedStudent = $this->linkedStudent($archivedAccount, [
            'referrer_id' => $referrer->id,
            'nama' => 'Siswa Terarsip',
            'status' => 'Lolos Job',
        ]);
        JobAchievement::create(['student_id' => $archivedStudent->id, 'status' => 'Lolos Job']);
        $this->recordPayment($archivedStudent, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $this->recordPayment($archivedStudent, StudentPayment::TYPE_LANJUTAN, 3_500_000);
        $archivedStudent->update([
            'pelunasan_amount' => 1_000_000,
            'fee_stage_1_paid_at' => now(),
            'fee_stage_2_paid_at' => now(),
        ]);
        $this->recordPayment($archivedStudent, StudentPayment::TYPE_PELUNASAN, 1_000_000);
        $archivedStudent->update(['archived_at' => now()]);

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

        $rows = collect($response->viewData('refUsers'))->keyBy(fn (array $row): string => $row['student']->nama);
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
        $this->linkedStudent($archivedAccount, ['nama' => 'Siswa Arsip Unik', 'archived_at' => now()]);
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

    public function test_global_payment_settings_keep_settled_students_paid_and_recalculate_others(): void
    {
        $finance = $this->admin(User::ROLE_FINANCE);
        $superadmin = $this->admin(User::ROLE_SUPERADMIN);
        $marketing = $this->admin(User::ROLE_MARKETING);
        $akademik = $this->admin(User::ROLE_AKADEMIK);
        $service = app(StudentFinanceService::class);

        $settledAccount = $this->studentAccount(['nama' => 'Siswa Sudah Lunas']);
        $settled = $this->linkedStudent($settledAccount, ['nama' => 'Siswa Sudah Lunas', 'status' => 'Lolos Job']);
        JobAchievement::create(['student_id' => $settled->id, 'status' => 'Lolos Job']);
        $this->recordPayment($settled, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $this->recordPayment($settled, StudentPayment::TYPE_LANJUTAN, 3_500_000);
        $settled->update(['pelunasan_amount' => 1_000_000]);
        $this->recordPayment($settled, StudentPayment::TYPE_PELUNASAN, 1_000_000);
        $settled->refresh();
        $this->assertSame(4_000_000, $settled->package_settled_total);
        $this->assertNotNull($settled->archived_at);

        $partialAccount = $this->studentAccount(['nama' => 'Siswa Baru Bayar Sebagian']);
        $partial = $this->linkedStudent($partialAccount, ['nama' => 'Siswa Baru Bayar Sebagian']);
        $this->recordPayment($partial, StudentPayment::TYPE_PENDAFTARAN, 500_000);

        $almostAccount = $this->studentAccount(['nama' => 'Siswa Hampir Lunas']);
        $almost = $this->linkedStudent($almostAccount, ['nama' => 'Siswa Hampir Lunas']);
        $this->recordPayment($almost, StudentPayment::TYPE_PENDAFTARAN, 500_000);
        $this->recordPayment($almost, StudentPayment::TYPE_LANJUTAN, 2_500_000);

        $this->actingAs($marketing)
            ->post(route('dashboard.finance.settings.update'), [
                'package_total' => 5_000_000,
                'registration_fee' => 600_000,
            ])
            ->assertForbidden();
        $this->actingAs($akademik)
            ->post(route('dashboard.finance.settings.update'), [
                'package_total' => 5_000_000,
                'registration_fee' => 600_000,
            ])
            ->assertForbidden();

        $this->actingAs($finance)
            ->post(route('dashboard.finance.settings.update'), [
                'package_total' => 5_000_000,
                'registration_fee' => 600_000,
            ])
            ->assertRedirect(route('dashboard.finance.index'))
            ->assertSessionHasNoErrors();

        $settledSummary = $service->summary($settled->fresh());
        $this->assertTrue($settledSummary['package_complete']);
        $this->assertSame(4_000_000, $settledSummary['package_total']);
        $this->assertSame(0, $settledSummary['package_remaining']);
        $this->assertTrue($settledSummary['fee_stage_1_eligible']);
        $this->assertNotNull($settled->fresh()->archived_at);

        $partialSummary = $service->summary($partial->fresh());
        $this->assertFalse($partialSummary['package_complete']);
        $this->assertSame(5_000_000, $partialSummary['package_total']);
        $this->assertSame(4_500_000, $partialSummary['package_remaining']);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.settings.update'), [
                'package_total' => 500_000,
                'registration_fee' => 600_000,
            ])
            ->assertSessionHasErrors('registration_fee');

        $settled->payments()->where('type', StudentPayment::TYPE_LANJUTAN)->first()->delete();
        $settled->refresh();
        $this->assertFalse($service->summary($settled)['package_complete']);
        $this->assertNull($settled->archived_at);

        $this->actingAs($superadmin)
            ->post(route('dashboard.finance.settings.update'), [
                'package_total' => 3_000_000,
                'registration_fee' => 400_000,
            ])
            ->assertRedirect(route('dashboard.finance.index'))
            ->assertSessionHasNoErrors();

        $almost->refresh();
        $almostSummary = $service->summary($almost);
        $this->assertTrue($almostSummary['package_complete']);
        $this->assertSame(3_000_000, $almostSummary['package_total']);
        $this->assertSame(3_000_000, $almost->package_settled_total);

        $partialSummary = $service->summary($partial->fresh());
        $this->assertFalse($partialSummary['package_complete']);
        $this->assertSame(3_000_000, $partialSummary['package_total']);
        $this->assertSame(2_500_000, $partialSummary['package_remaining']);
    }

    public function test_registration_fee_setting_applies_to_pending_page_and_new_verifications(): void
    {
        $finance = $this->admin(User::ROLE_FINANCE);
        $marketing = $this->admin(User::ROLE_MARKETING);

        $oldAccount = $this->studentAccount();
        $oldStudent = $this->linkedStudent($oldAccount);
        $this->recordPayment($oldStudent, StudentPayment::TYPE_PENDAFTARAN, 500_000);

        $this->actingAs($finance)
            ->post(route('dashboard.finance.settings.update'), [
                'package_total' => 4_500_000,
                'registration_fee' => 750_000,
            ])
            ->assertRedirect(route('dashboard.finance.index'));

        $pendingAccount = $this->studentAccount(['status' => 'pending']);
        $pendingStudent = $this->linkedStudent($pendingAccount);

        $this->actingAs($pendingAccount)
            ->get('/pending')
            ->assertOk()
            ->assertSee('750.000')
            ->assertSee('4.500.000');

        $this->actingAs($marketing)
            ->post(route('dashboard.marketing.verify-payment', $pendingStudent))
            ->assertRedirect();
        $this->assertDatabaseHas('student_payments', [
            'student_id' => $pendingStudent->id,
            'type' => StudentPayment::TYPE_PENDAFTARAN,
            'amount' => 750_000,
        ]);

        $this->actingAs($marketing)
            ->post(route('dashboard.marketing.verify-payment', $oldStudent))
            ->assertRedirect();
        $this->assertSame(1, $oldStudent->payments()->where('type', StudentPayment::TYPE_PENDAFTARAN)->count());
        $this->assertDatabaseHas('student_payments', [
            'student_id' => $oldStudent->id,
            'type' => StudentPayment::TYPE_PENDAFTARAN,
            'amount' => 500_000,
        ]);
    }

    public function test_finance_lists_can_filter_students_with_or_without_referrer(): void
    {
        $finance = $this->admin(User::ROLE_FINANCE);
        $referrer = $this->referrer(['nama' => 'Referrer Filter']);
        $withReferrer = Student::factory()->create([
            'nama' => 'Siswa Punya Referrer',
            'referrer_id' => $referrer->id,
            'branch_id' => $this->branch()->id,
            'status' => 'Aktif',
        ]);
        $withoutReferrer = Student::factory()->create([
            'nama' => 'Siswa Tanpa Referrer',
            'referrer_id' => null,
            'branch_id' => $this->branch()->id,
            'status' => 'Aktif',
        ]);

        $this->actingAs($finance)
            ->get('/dashboard/finance?referrer=with')
            ->assertOk()
            ->assertSee($withReferrer->nama)
            ->assertDontSee($withoutReferrer->nama)
            ->assertSee('Dengan referrer');

        $this->actingAs($finance)
            ->get('/dashboard/finance?referrer=without')
            ->assertOk()
            ->assertSee($withoutReferrer->nama)
            ->assertDontSee($withReferrer->nama)
            ->assertSee('Tanpa referrer');

        $this->actingAs($finance)
            ->get('/dashboard/finance')
            ->assertOk()
            ->assertSee($withReferrer->nama)
            ->assertSee($withoutReferrer->nama);
    }

    public function test_pending_student_is_hidden_from_non_marketing_admin_direct_urls(): void
    {
        $marketing = $this->admin(User::ROLE_MARKETING);
        $akademik = $this->admin(User::ROLE_AKADEMIK);
        $finance = $this->admin(User::ROLE_FINANCE);
        $superadmin = $this->admin(User::ROLE_SUPERADMIN);

        $pending = $this->studentAccount(['status' => 'pending', 'nama' => 'Siswa Pending Direct']);
        $this->linkedStudent($pending, ['nama' => 'Siswa Pending Direct']);

        foreach ([$akademik, $finance, $superadmin] as $admin) {
            $this->actingAs($admin)->get('/dashboard/view-user/'.$pending->id)->assertForbidden();
            $this->actingAs($admin)->get('/view-payment/'.$pending->id)->assertForbidden();
        }

        $this->actingAs($marketing)->get('/dashboard/view-user/'.$pending->id)->assertOk()->assertSee('Siswa Pending Direct');
        $this->actingAs($marketing)->get('/view-payment/'.$pending->id)->assertOk();
        $this->actingAs($pending)->get('/view-payment/'.$pending->id)->assertOk();
    }

    public function test_public_registration_creates_hidden_student_until_marketing_verification(): void
    {
        $superadmin = $this->admin(User::ROLE_SUPERADMIN);
        $finance = $this->admin(User::ROLE_FINANCE);
        $marketing = $this->admin(User::ROLE_MARKETING);
        $referrer = $this->referrer();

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

        $user = User::where('email', 'siswa.ref@example.org')->firstOrFail();
        $this->assertSame('stdn', $user->role);
        $this->assertSame('pending', $user->status);

        $student = Student::withoutGlobalScope(Student::VISIBILITY_SCOPE)
            ->where('user_id', $user->id)
            ->firstOrFail();
        $this->assertSame($referrer->id, $student->referrer_id);
        $this->assertSame('Siswa Referral', $student->nama);
        $this->assertSame('Perempuan', $student->jenis_kelamin?->value);
        $this->assertSame('081234567890', $student->no_hp);
        $this->assertSame('Jl. Uji No. 1, Banyuputih', $student->alamat);
        $this->assertSame($this->branch()->id, $student->branch_id);
        $this->assertNull($student->kelas_id);
        $this->assertStringStartsWith('REG-', $student->nis);

        $this->actingAs($superadmin)
            ->get('/academic/students')
            ->assertOk()
            ->assertDontSee('Siswa Referral');

        $this->actingAs($finance)
            ->get('/dashboard/finance')
            ->assertOk()
            ->assertDontSee('Siswa Referral');

        $this->actingAs($marketing)
            ->get('/dashboard/users?tab=stdn')
            ->assertOk()
            ->assertSee('Siswa Referral');

        $this->actingAs($marketing)
            ->get(route('dashboard.marketing.documents', $student))
            ->assertOk();

        $this->actingAs($marketing)
            ->post(route('dashboard.marketing.verify-payment', $student))
            ->assertRedirect();
        $this->assertSame('accepted', $user->fresh()->status);

        $this->actingAs($superadmin)
            ->get('/academic/students')
            ->assertOk()
            ->assertSee('Siswa Referral');
    }

    public function test_referrer_registration_category_and_duplicate_school_validation(): void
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

    public function test_superadmin_creates_student_account_from_student_detail(): void
    {
        $superadmin = $this->admin(User::ROLE_SUPERADMIN);
        $student = Student::factory()->create([
            'nama' => 'Siswa Tanpa Akun',
            'no_hp' => '081298765432',
            'jenis_kelamin' => 'Perempuan',
            'branch_id' => $this->branch()->id,
        ]);

        $this->actingAs($superadmin)
            ->get('/academic/students/'.$student->id)
            ->assertOk()
            ->assertSee('Buat Akun');

        $akademik = $this->admin(User::ROLE_AKADEMIK);
        $this->actingAs($akademik)
            ->post(route('academic.students.account.store', $student), [
                'email' => 'tidak.boleh@example.org',
                'tanggal_lahir' => '2000-05-06',
                'password' => 'P4ssword!',
            ])
            ->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'tidak.boleh@example.org']);

        $this->actingAs($superadmin)
            ->post(route('academic.students.account.store', $student), [
                'email' => 'akun.baru@example.org',
                'tanggal_lahir' => '2000-05-06',
                'password' => 'P4ssword!',
            ])
            ->assertRedirect(route('academic.students.show', $student));

        $user = User::where('email', 'akun.baru@example.org')->firstOrFail();
        $this->assertSame('stdn', $user->role);
        $this->assertSame('accepted', $user->status);
        $this->assertSame('Siswa Tanpa Akun', $user->nama);
        $this->assertSame('081298765432', $user->no_hp);
        $this->assertSame('perempuan', $user->gender);
        $this->assertSame($user->id, $student->fresh()->user_id);
    }

    public function test_superadmin_generic_account_creation_validates_roles_and_referrers(): void
    {
        $superadmin = $this->admin(User::ROLE_SUPERADMIN);

        $this->actingAs($superadmin)->get(route('dashboard.users.create'))->assertOk();

        $this->actingAs($superadmin)
            ->post(route('dashboard.users.store'), [
                'nama' => 'Admin Keuangan Baru',
                'email' => 'keuangan.baru@example.org',
                'password' => 'P4ssword!',
                'no_hp' => '081234567801',
                'tanggal_lahir' => '1990-01-01',
                'role' => User::ROLE_FINANCE,
            ])
            ->assertRedirect(route('dashboard.users', ['tab' => User::ROLE_FINANCE]));

        $finance = User::where('email', 'keuangan.baru@example.org')->firstOrFail();
        $this->assertSame(User::ROLE_FINANCE, $finance->role);
        $this->assertSame('accepted', $finance->status);

        $this->actingAs($superadmin)
            ->post(route('dashboard.users.store'), [
                'nama' => 'Sekolah Baru Mitra',
                'email' => 'sekolah.baru@example.org',
                'password' => 'P4ssword!',
                'no_hp' => '081234567802',
                'tanggal_lahir' => '1990-01-01',
                'role' => User::ROLE_REFERRER,
            ])
            ->assertSessionHasErrors('referrer_type');

        $this->actingAs($superadmin)
            ->post(route('dashboard.users.store'), [
                'nama' => 'Sekolah Baru Mitra',
                'email' => 'sekolah.baru@example.org',
                'password' => 'P4ssword!',
                'no_hp' => '081234567802',
                'tanggal_lahir' => '1990-01-01',
                'role' => User::ROLE_REFERRER,
                'referrer_type' => 'sekolah',
            ])
            ->assertRedirect(route('dashboard.users', ['tab' => User::ROLE_REFERRER]));

        $referrer = User::where('email', 'sekolah.baru@example.org')->firstOrFail();
        $this->assertSame('sekolah', $referrer->referrer_type);
        $this->assertSame('accepted', $referrer->status);
        $this->assertNotEmpty($referrer->kode_ref_saya);

        $this->actingAs($superadmin)
            ->post(route('dashboard.users.store'), [
                'nama' => 'sekolah baru mitra',
                'email' => 'sekolah.duplikat@example.org',
                'password' => 'P4ssword!',
                'no_hp' => '081234567803',
                'tanggal_lahir' => '1990-01-01',
                'role' => User::ROLE_REFERRER,
                'referrer_type' => 'sekolah',
            ])
            ->assertSessionHasErrors('nama');
        $this->assertDatabaseMissing('users', ['email' => 'sekolah.duplikat@example.org']);

        $this->actingAs($superadmin)
            ->post(route('dashboard.users.store'), [
                'nama' => 'Siswa Dari Form Umum',
                'email' => 'siswa.umum@example.org',
                'password' => 'P4ssword!',
                'no_hp' => '081234567804',
                'tanggal_lahir' => '2000-01-01',
                'role' => User::ROLE_STUDENT,
            ])
            ->assertSessionHasErrors('role');
    }

    public function test_superadmin_assigns_and_changes_student_referrer_directly(): void
    {
        $superadmin = $this->admin(User::ROLE_SUPERADMIN);
        $referrerA = $this->referrer(['nama' => 'Referrer A']);
        $referrerB = $this->referrer(['nama' => 'Referrer B']);
        $notReferrer = $this->admin(User::ROLE_FINANCE);
        $student = Student::factory()->create(['branch_id' => $this->branch()->id]);

        $this->actingAs($superadmin)
            ->put(route('academic.students.referrer.update', $student), [
                'referrer_id' => $referrerA->id,
            ])
            ->assertRedirect();
        $this->assertSame($referrerA->id, $student->fresh()->referrer_id);

        $this->actingAs($superadmin)
            ->put(route('academic.students.referrer.update', $student), [
                'referrer_id' => $referrerB->id,
            ])
            ->assertRedirect();
        $this->assertSame($referrerB->id, $student->fresh()->referrer_id);

        $this->actingAs($superadmin)
            ->put(route('academic.students.referrer.update', $student), [
                'referrer_id' => $notReferrer->id,
            ])
            ->assertSessionHasErrors('referrer_id');

        $this->actingAs($superadmin)
            ->put(route('academic.students.referrer.update', $student), [
                'referrer_id' => '',
            ])
            ->assertRedirect();
        $this->assertNull($student->fresh()->referrer_id);
    }
}
