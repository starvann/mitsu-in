<?php

namespace Tests\Feature;

use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\JftAchievement;
use App\Models\JobAchievement;
use App\Models\RunningSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Models\Violation;
use App\Services\Academic\AssessmentConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    private function sampleStudent(): array
    {
        $class = SchoolClass::factory()->create(['nama' => 'Kelas Rapor']);
        $student = Student::factory()->create([
            'kelas_id' => $class->id,
            'nama' => 'Siswa Rapor',
        ]);
        $ujikom = ExamType::query()
            ->where('kelas_id', $class->id)
            ->where('kategori', 'ujikom')
            ->where('slot', 1)
            ->firstOrFail();
        $shiken = app(AssessmentConfigService::class)->createShiken($class, 10, 1, 'Shiken Rapor');

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $ujikom->id,
            'percobaan' => 0,
            'nilai' => 80,
        ]);
        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $ujikom->id,
            'percobaan' => 1,
            'nilai' => 90,
        ]);
        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 75,
        ]);
        ChapterScore::create([
            'student_id' => $student->id,
            'kategori' => 'kanji',
            'bab' => 1,
            'nilai' => 80,
        ]);
        ChapterScore::create([
            'student_id' => $student->id,
            'kategori' => 'kanji',
            'bab' => 2,
            'nilai' => 90,
        ]);

        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => now()->startOfMonth()->toDateString(),
            'status' => 'hadir',
        ]);
        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'tanggal' => now()->startOfMonth()->addDay()->toDateString(),
            'status' => 'alpha',
        ]);
        Violation::factory()->create([
            'student_id' => $student->id,
            'poin' => 25,
            'status_tindakan' => 'Sedang Berjalan',
        ]);

        foreach ([1, 2, 3, 4] as $week) {
            RunningSession::factory()->create([
                'student_id' => $student->id,
                'minggu' => $week,
                'tanggal' => now()->startOfMonth()->addWeeks($week - 1)->toDateString(),
                'jarak_km' => 5,
                'waktu_menit' => 30,
            ]);
        }

        JftAchievement::factory()->create([
            'student_id' => $student->id,
            'poin' => 200,
        ]);
        JobAchievement::factory()->create([
            'student_id' => $student->id,
            'status' => 'Lolos Job',
            'nama_perusahaan' => 'PT Rapor',
        ]);

        return [$student, $class];
    }

    public function test_report_data_uses_the_same_academic_rules_as_the_services(): void
    {
        [$student] = $this->sampleStudent();

        $this->actingAs($this->admin())
            ->get('/academic/reports/student/'.$student->id)
            ->assertOk()
            ->assertViewHas('data', function (array $data) {
                return $data['ujikom'][0]['value'] === 85.0
                    && $data['shiken'][0]['value'] === 75.0
                    && ! array_key_exists('lolos', $data['shiken'][0])
                    && ! array_key_exists('badge', $data['shiken'][0])
                    && $data['kanji']['value'] === 85.0
                    && $data['attendance']['hadir'] === 1
                    && $data['attendance']['alpha'] === 1
                    && $data['discipline']['points'] === 25
                    && $data['running']->count() === 4
                    && $data['jft']['category']['level'] === 'A2'
                    && $data['job']->status->value === 'Lolos Job';
            })
            ->assertDontSee('Nilai Ujikom')
            ->assertDontSee('Nilai Shiken')
            ->assertDontSee('Nilai Kanji')
            ->assertDontSee('Lulus')
            ->assertDontSee('Tidak Lulus');
    }

    public function test_student_can_only_open_their_own_report(): void
    {
        [$student] = $this->sampleStudent();
        $other = Student::factory()->create();
        $user = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        $student->update(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get('/academic/reports/student/'.$student->id)
            ->assertOk();

        $this->actingAs($user)
            ->get('/academic/reports/student/'.$other->id)
            ->assertForbidden();

        $this->actingAs($user)
            ->get('/academic/reports/me')
            ->assertRedirect(route('academic.reports.student', $student));
    }

    public function test_unlinked_student_and_referral_cannot_open_report(): void
    {
        [$student] = $this->sampleStudent();

        $unlinked = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        $referral = User::factory()->create(['role' => 'refl', 'status' => 'accepted']);

        $this->actingAs($unlinked)
            ->get('/academic/reports/student/'.$student->id)
            ->assertForbidden();

        $this->actingAs($referral)
            ->get('/academic/reports/student/'.$student->id)
            ->assertForbidden();
    }

    public function test_class_recap_page_and_csv_export(): void
    {
        [$student, $class] = $this->sampleStudent();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/academic/reports/class?kelas_id='.$class->id)
            ->assertOk()
            ->assertSee($student->nis)
            ->assertDontSee('Lulus')
            ->assertDontSee('Tidak Lulus');

        $response = $this->actingAs($admin)
            ->get('/academic/reports/class/export?kelas_id='.$class->id);

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString($student->nis, $response->streamedContent());
    }

    public function test_student_cannot_open_class_recap(): void
    {
        $user = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);

        $this->actingAs($user)
            ->get('/academic/reports/class')
            ->assertForbidden();
    }
}
