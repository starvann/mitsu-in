<?php

namespace Tests\Feature;

use App\Http\Controllers\PresenceController;
use App\Models\Holiday;
use App\Models\MonthlyAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Models\ViolationType;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    public function test_daily_and_monthly_attendance_pages_render(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        Student::factory()->create(['kelas_id' => $class->id]);

        $this->actingAs($admin)
            ->get('/academic/attendances?kelas_id='.$class->id)
            ->assertOk();

        $this->actingAs($admin)
            ->get('/academic/attendances/monthly?kelas_id='.$class->id)
            ->assertOk();
    }

    public function test_attendance_tabs_split_active_and_non_active_students(): void
    {
        $admin = $this->admin();
        Student::factory()->create(['nama' => 'Aktif Satu']);
        Student::factory()->create(['nama' => 'Nonaktif Dua', 'status' => 'Non Aktif']);

        $this->actingAs($admin)
            ->get('/academic/attendances')
            ->assertOk()
            ->assertSee('Aktif Satu')
            ->assertDontSee('Nonaktif Dua');

        $this->actingAs($admin)
            ->get('/academic/attendances?tab=nonaktif')
            ->assertOk()
            ->assertSee('Nonaktif Dua')
            ->assertDontSee('Aktif Satu');
    }

    public function test_attendance_page_exposes_violation_input_dialog(): void
    {
        $admin = $this->admin();
        Student::factory()->create(['nama' => 'Pelanggar Satu']);
        ViolationType::factory()->create(['nama' => 'Terlambat upacara', 'poin' => 5, 'aktif' => true]);

        $this->actingAs($admin)
            ->get('/academic/attendances')
            ->assertOk()
            ->assertSee('Input Pelanggaran')
            ->assertSee('Terlambat upacara');
    }

    public function test_monthly_recap_paginates_all_active_students(): void
    {
        $admin = $this->admin();
        Student::factory()->count(30)->create();

        $this->actingAs($admin)
            ->get('/academic/attendances/monthly')
            ->assertOk()
            ->assertSee('page=2', false);
    }

    public function test_daily_attendance_is_unique_per_student_and_date(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();

        $this->actingAs($admin)->post('/academic/attendances', [
            'student_id' => $student->id,
            'tanggal' => '2026-12-01',
            'status' => 'hadir',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/academic/attendances', [
            'student_id' => $student->id,
            'tanggal' => '2026-12-01',
            'status' => 'sakit',
            'catatan' => 'Demam',
        ])->assertRedirect();

        $this->assertDatabaseCount('student_attendances', 1);
        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'status' => 'sakit',
            'sumber' => 'manual',
        ]);
    }

    public function test_qr_scan_writes_linked_student_attendance(): void
    {
        $user = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        $student = Student::factory()->create(['user_id' => $user->id]);

        $token = PresenceController::get_presence_token((string) $user->id);

        $this->get('/presence/?token='.$token)->assertOk();

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'status' => 'hadir',
            'sumber' => 'qr',
        ]);
    }

    public function test_auto_alpha_marks_all_active_students_for_yesterday(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));

        $user = User::factory()->create([
            'role' => 'stdn',
            'status' => 'accepted',
            'created_at' => now()->subDays(30),
        ]);
        $linked = Student::factory()->create([
            'user_id' => $user->id,
            'created_at' => now()->subDays(30),
        ]);
        $unlinked = Student::factory()->create([
            'created_at' => now()->subDays(30),
        ]);
        Student::factory()->create([
            'status' => 'Non Aktif',
            'created_at' => now()->subDays(30),
        ]);
        $registeredToday = Student::factory()->create([
            'created_at' => now(),
            'tanggal_masuk' => today(),
        ]);

        $this->artisan('app:auto-alpha', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('student_attendances', 2);
        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $linked->id,
            'tanggal' => '2026-12-07',
            'status' => 'alpha',
            'sumber' => 'auto',
        ]);
        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $unlinked->id,
            'tanggal' => '2026-12-07',
            'status' => 'alpha',
        ]);
        $this->assertFalse(StudentAttendance::where('student_id', $registeredToday->id)->exists());
    }

    public function test_auto_alpha_skips_holidays_and_weekends(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));

        Student::factory()->create(['created_at' => now()->subDays(30)]);
        Holiday::factory()->create(['date' => '2026-12-07']);

        $this->artisan('app:auto-alpha', ['--force' => true])->assertSuccessful();
        $this->assertDatabaseCount('student_attendances', 0);

        $this->artisan('app:auto-alpha', ['--force' => true, '--date' => '2026-12-06'])->assertSuccessful();
        $this->assertDatabaseCount('student_attendances', 0);
    }

    public function test_auto_alpha_is_off_by_default(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));

        Student::factory()->create(['created_at' => now()->subDays(30)]);

        $this->artisan('app:auto-alpha')->assertSuccessful();

        $this->assertDatabaseCount('student_attendances', 0);
    }

    public function test_auto_alpha_dry_run_does_not_write(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));

        Student::factory()->create(['created_at' => now()->subDays(30)]);

        $this->artisan('app:auto-alpha', ['--force' => true, '--dry-run' => true])->assertSuccessful();

        $this->assertDatabaseCount('student_attendances', 0);
    }

    public function test_auto_alpha_does_not_overwrite_manual_attendance(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));

        $student = Student::factory()->create(['created_at' => now()->subDays(30)]);

        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => '2026-12-07',
            'status' => 'hadir',
            'sumber' => 'manual',
        ]);

        $this->artisan('app:auto-alpha', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'tanggal' => '2026-12-07',
            'status' => 'hadir',
            'sumber' => 'manual',
        ]);
        $this->assertDatabaseCount('student_attendances', 1);
    }

    public function test_admin_can_snapshot_auto_recap_and_restore_it(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));

        $admin = $this->admin();
        $student = Student::factory()->create();

        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => '2026-12-01',
            'status' => 'hadir',
        ]);
        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => '2026-12-02',
            'status' => 'izin',
        ]);

        $this->actingAs($admin)->post('/academic/attendances/monthly/snapshot', [
            'student_id' => $student->id,
            'bulan' => '2026-12',
        ])->assertRedirect();

        $snapshot = MonthlyAttendance::where('student_id', $student->id)->firstOrFail();
        $this->assertSame(1, $snapshot->hadir);
        $this->assertSame(1, $snapshot->izin);
        $this->assertSame(23, $snapshot->total_hari);

        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => '2026-12-03',
            'status' => 'hadir',
        ]);

        $this->assertSame(1, $snapshot->fresh()->hadir);

        $this->actingAs($admin)->post('/academic/attendances/monthly/restore', [
            'student_id' => $student->id,
            'bulan' => '2026-12',
        ])->assertRedirect();

        $this->assertDatabaseMissing('monthly_attendances', ['student_id' => $student->id]);
    }

    public function test_manual_recap_rejects_total_days_overflow(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create();

        $this->actingAs($admin)->post('/academic/attendances/monthly', [
            'student_id' => $student->id,
            'bulan' => '2026-12',
            'total_hari' => 10,
            'hadir' => 6,
            'sakit' => 2,
            'izin' => 2,
            'darurat' => 1,
            'alpha' => 0,
        ])->assertSessionHasErrors('total_hari');

        $this->assertDatabaseMissing('monthly_attendances', ['student_id' => $student->id]);
    }

    public function test_manual_save_creates_recap_while_recap_is_automatic(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));

        $admin = $this->admin();
        $student = Student::factory()->create();

        $this->actingAs($admin)->post('/academic/attendances/monthly', [
            'student_id' => $student->id,
            'bulan' => '2026-12',
            'total_hari' => 23,
            'hadir' => 10,
            'sakit' => 0,
            'izin' => 0,
            'darurat' => 0,
            'alpha' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('monthly_attendances', [
            'student_id' => $student->id,
            'hadir' => 10,
        ]);
    }

    public function test_monthly_page_shows_edit_dialog_for_automatic_recaps(): void
    {
        $admin = $this->admin();
        $student = Student::factory()->create(['nama' => 'Siswa Otomatis']);

        $this->actingAs($admin)
            ->get('/academic/attendances/monthly')
            ->assertOk()
            ->assertSee('Siswa Otomatis')
            ->assertSee('Ubah Rekap');
    }

    public function test_bulk_manual_and_auto_apply_to_filtered_students(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id]);

        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => '2026-12-01',
            'status' => 'hadir',
        ]);

        $this->actingAs($admin)->post('/academic/attendances/monthly/bulk-manual', [
            'bulan' => '2026-12',
            'kelas_id' => (string) $class->id,
            'tab' => 'aktif',
            'q' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('monthly_attendances', [
            'student_id' => $student->id,
            'hadir' => 1,
        ]);

        $this->actingAs($admin)->post('/academic/attendances/monthly/bulk-auto', [
            'bulan' => '2026-12',
            'kelas_id' => (string) $class->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('monthly_attendances', ['student_id' => $student->id]);
    }

    public function test_student_leave_request_mirrors_pengajuan_row_with_note(): void
    {
        $user = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        $student = Student::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post('/presence', [
            'status' => 'izin',
            'alasan' => 'Mengantar keluarga ke rumah sakit hari ini.',
            'doc_xtra' => UploadedFile::fake()->image('surat.jpg'),
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'status' => 'izin',
            'sumber' => 'pengajuan',
            'catatan' => 'Mengantar keluarga ke rumah sakit hari ini.',
        ]);
    }

    public function test_leave_request_is_allowed_after_auto_alpha(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        $user = User::factory()->create([
            'role' => 'stdn',
            'status' => 'accepted',
            'created_at' => now()->subDays(30),
        ]);
        $student = Student::factory()->create([
            'user_id' => $user->id,
            'created_at' => now()->subDays(30),
        ]);

        $this->artisan('app:auto-alpha', ['--force' => true, '--date' => '2026-12-07'])->assertSuccessful();

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'tanggal' => '2026-12-07',
            'status' => 'alpha',
            'sumber' => 'auto',
        ]);

        $this->actingAs($user)->post('/presence', [
            'status' => 'izin',
            'alasan' => 'Ada urusan keluarga mendesak yang harus dihadiri.',
            'doc_xtra' => UploadedFile::fake()->image('surat.jpg'),
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'tanggal' => '2026-12-07',
            'status' => 'izin',
            'sumber' => 'pengajuan',
        ]);
    }

    public function test_qr_scan_does_not_overwrite_manual_record(): void
    {
        $user = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        $student = Student::factory()->create(['user_id' => $user->id]);

        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'status' => 'izin',
            'sumber' => 'manual',
        ]);

        $token = PresenceController::get_presence_token((string) $user->id);

        $this->get('/presence/?token='.$token)->assertOk();

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'status' => 'izin',
            'sumber' => 'manual',
        ]);
    }

    public function test_duplicate_hadir_scan_is_rejected(): void
    {
        $user = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        Student::factory()->create(['user_id' => $user->id]);

        $token = PresenceController::get_presence_token((string) $user->id);
        $this->get('/presence/?token='.$token)->assertOk();

        $this->get('/presence/?token='.$token)->assertForbidden();
    }

    public function test_class_lists_are_ordered_chronologically(): void
    {
        $admin = $this->admin();
        SchoolClass::factory()->create(['nama' => 'Agustus 2026', 'tanggal_mulai' => '2026-08-01']);
        SchoolClass::factory()->create(['nama' => 'September 2020', 'tanggal_mulai' => '2020-09-01']);
        SchoolClass::factory()->create(['nama' => 'Agustus 2020', 'tanggal_mulai' => '2020-08-01']);

        $this->actingAs($admin)
            ->get('/academic/attendances/monthly')
            ->assertOk()
            ->assertSeeInOrder(['Agustus 2020', 'September 2020', 'Agustus 2026']);
    }

    public function test_monthly_recap_actions_use_icon_popovers(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['kelas_id' => $class->id]);

        $this->actingAs($admin)
            ->get('/academic/attendances/monthly')
            ->assertOk()
            ->assertSee('assets/icons/ellipsis-vertical.svg', false)
            ->assertSee('popovertarget="bulk-monthly-actions"', false)
            ->assertSee('id="monthly-row-actions-'.$student->id.'" popover', false)
            ->assertSee('popovertarget="monthly-row-actions-'.$student->id.'"', false);
    }
}
