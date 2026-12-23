<?php

namespace Tests\Feature;

use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\AssessmentConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    private function sampleClass(): SchoolClass
    {
        $class = SchoolClass::factory()->create(['nama' => 'Kelas Smoke']);
        $config = app(AssessmentConfigService::class);
        $config->createShiken($class, 10, 1, 'Shiken Smoke');

        return $class->fresh();
    }

    public function test_admin_pages_render_with_academic_data(): void
    {
        $admin = $this->admin();
        $class = $this->sampleClass();
        $student = Student::factory()->create([
            'kelas_id' => $class->id,
            'nama' => 'Siswa Smoke',
            'nis' => 'SMK-001',
        ]);
        $ujikom = ExamType::query()->where('kelas_id', $class->id)->where('kategori', 'ujikom')->orderBy('slot')->first();
        $shiken = ExamType::query()->where('kelas_id', $class->id)->where('kategori', 'shiken')->first();

        ExamScore::create([
            'student_id' => $student->id,
            'exam_type_id' => $ujikom->id,
            'percobaan' => 0,
            'nilai' => 80,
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
            'nilai' => 88,
        ]);

        $urls = [
            '/academic',
            '/academic/assessments',
            '/academic/assessments?kelas_id='.$class->id.'&tab=ringkasan',
            '/academic/assessments?kelas_id='.$class->id.'&tab=shiken',
            '/academic/assessments?kelas_id='.$class->id.'&tab=ujikom',
            '/academic/assessments?kelas_id='.$class->id.'&tab=kotoba',
            '/academic/assessments?kelas_id='.$class->id.'&tab=kanji',
            '/academic/classes',
            '/academic/exam-types',
            '/academic/periods',
            '/academic/students',
            '/academic/students/create',
            '/academic/students/import',
            '/academic/students/'.$student->id,
            '/academic/students/'.$student->id.'/edit',
            '/academic/students/'.$student->id.'/summary',
            '/academic/reports/student/'.$student->id,
            '/academic/reports/class?kelas_id='.$class->id,
            '/academic/violations',
            '/academic/settings',
            '/academic/settings/backup',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_sensei_can_open_read_only_staff_pages(): void
    {
        $sensei = User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
        $class = $this->sampleClass();
        Student::factory()->create(['kelas_id' => $class->id]);

        foreach ([
            '/academic',
            '/academic/assessments?kelas_id='.$class->id,
            '/academic/classes',
            '/academic/exam-types',
            '/academic/periods',
            '/academic/students',
            '/academic/reports/class',
            '/academic/violations',
        ] as $url) {
            $this->actingAs($sensei)->get($url)->assertOk();
        }
    }
}
