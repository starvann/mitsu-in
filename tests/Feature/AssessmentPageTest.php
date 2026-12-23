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

class AssessmentPageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
    }

    private function sensei(): User
    {
        return User::factory()->create(['role' => 'sensei', 'status' => 'accepted']);
    }

    public function test_tabs_show_raw_scores_and_averages_ignore_empty_cells(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::factory()->create(['nama' => 'Kelas Halaman']);
        $config = app(AssessmentConfigService::class);
        $shiken1 = $config->createShiken($class, 10, 1, 'Shiken 1');
        $shiken2 = $config->createShiken($class, 20, null, 'Shiken 2');
        $studentA = Student::factory()->create(['kelas_id' => $class->id, 'nama' => 'Siswa A', 'nis' => 'HAL-001']);
        $studentB = Student::factory()->create(['kelas_id' => $class->id, 'nama' => 'Siswa B', 'nis' => 'HAL-002']);
        $inactive = Student::factory()->create([
            'kelas_id' => $class->id,
            'nama' => 'Siswa Nonaktif',
            'nis' => 'HAL-003',
        ]);
        $ujikom1 = ExamType::where('kelas_id', $class->id)->where('kategori', 'ujikom')->where('slot', 1)->firstOrFail();

        ExamScore::create(['student_id' => $studentA->id, 'exam_type_id' => $shiken1->id, 'percobaan' => 0, 'nilai' => 80]);
        ExamScore::create(['student_id' => $studentA->id, 'exam_type_id' => $shiken2->id, 'percobaan' => 0, 'nilai' => 90]);
        ExamScore::create(['student_id' => $studentB->id, 'exam_type_id' => $shiken1->id, 'percobaan' => 0, 'nilai' => 60]);
        ExamScore::create(['student_id' => $studentA->id, 'exam_type_id' => $ujikom1->id, 'percobaan' => 0, 'nilai' => 70]);
        ExamScore::create(['student_id' => $studentA->id, 'exam_type_id' => $ujikom1->id, 'percobaan' => 1, 'nilai' => 90]);
        ExamScore::create(['student_id' => $studentA->id, 'exam_type_id' => $ujikom1->id, 'percobaan' => 2, 'nilai' => 80]);
        ChapterScore::create(['student_id' => $studentA->id, 'kategori' => 'kanji', 'bab' => 1, 'nilai' => 100]);
        ChapterScore::create(['student_id' => $studentA->id, 'kategori' => 'kanji', 'bab' => 2, 'nilai' => 80]);
        ChapterScore::create(['student_id' => $studentB->id, 'kategori' => 'kanji', 'bab' => 1, 'nilai' => 40]);
        ChapterScore::create(['student_id' => $inactive->id, 'kategori' => 'kanji', 'bab' => 1, 'nilai' => 10]);
        $inactive->update(['status' => 'Non Aktif']);

        $shiken = $this->actingAs($admin)->get('/academic/assessments?kelas_id='.$class->id.'&tab=shiken')
            ->assertOk()
            ->assertSee('Shiken 1')
            ->assertSee('Shiken 2')
            ->assertSee('Bab 1–10')
            ->assertSee('Bab 11–20')
            ->assertDontSee('Lulus')
            ->assertDontSee('Gagal');

        $data = $shiken->viewData('studentAverages');
        $this->assertSame(85.0, $data[$studentA->id]);
        $this->assertSame(60.0, $data[$studentB->id]);
        $this->assertSame(72.5, $shiken->viewData('classAverage'));
        $this->assertSame(70.0, $shiken->viewData('classColumnAverages')[$shiken1->id]);
        $this->assertSame(90.0, $shiken->viewData('classColumnAverages')[$shiken2->id]);
        $this->assertCount(2, $shiken->viewData('students'));
        $this->assertCount(1, $shiken->viewData('inactiveStudents'));
        $shiken->assertSee('Siswa nonaktif — nilai hanya riwayat dan tidak dapat diubah.');
        $shiken->assertSee('data-grade-table', false);
        $shiken->assertSee('single-column-select', false);
        $shiken->assertSee('data-history-open', false);
        $shiken->assertSee('data-history-url="'.url('/academic/assessments/history').'"', false);

        $ujikom = $this->actingAs($admin)->get('/academic/assessments?kelas_id='.$class->id.'&tab=ujikom')
            ->assertOk()
            ->assertSee('Ujikom 1')
            ->assertSee('Ujikom 2')
            ->assertSee('Remedial 1')
            ->assertSee('Remedial 2');
        $this->assertSame(80.0, $ujikom->viewData('studentAverages')[$studentA->id][$ujikom1->id]);
        $this->assertSame(70.0, $ujikom->viewData('classColumnAverages')[$ujikom1->id][0]);
        $this->assertSame(90.0, $ujikom->viewData('classColumnAverages')[$ujikom1->id][1]);
        $this->assertSame(80.0, $ujikom->viewData('classColumnAverages')[$ujikom1->id][2]);

        $kanji = $this->actingAs($admin)->get('/academic/assessments?kelas_id='.$class->id.'&tab=kanji')
            ->assertOk()
            ->assertSee('Bab 1')
            ->assertSee('Bab 10')
            ->assertSee('block-tabs')
            ->assertDontSee('data-col-key="bab-11"', false);
        $this->assertSame(90.0, $kanji->viewData('studentAverages')[$studentA->id]);
        $this->assertSame(40.0, $kanji->viewData('studentAverages')[$studentB->id]);
        $this->assertSame(70.0, $kanji->viewData('classColumnAverages')[1]);

        $this->actingAs($admin)->get('/academic/assessments?kelas_id='.$class->id.'&tab=kanji&blok=2')
            ->assertOk()
            ->assertSee('Bab 11');

        $ringkasan = $this->actingAs($admin)->get('/academic/assessments?kelas_id='.$class->id.'&tab=ringkasan')
            ->assertOk()
            ->assertSee('Siswa A')
            ->assertDontSee('Siswa Nonaktif');
        $overview = $ringkasan->viewData('overview');
        $this->assertNotNull($overview);
        $this->assertSame(3, $overview['categories']['shiken']['filled']);
        $this->assertSame(4, $overview['categories']['shiken']['total']);
        $this->assertSame(3, $overview['categories']['ujikom']['filled']);
        $this->assertSame(12, $overview['categories']['ujikom']['total']);
    }

    public function test_belum_filter_and_active_only_columns_and_history_button_permissions(): void
    {
        $admin = $this->admin();
        $sensei = $this->sensei();
        $class = SchoolClass::factory()->create();
        $shiken = app(AssessmentConfigService::class)->createShiken($class, 10, 1, 'Shiken 1');
        $filled = Student::factory()->create(['kelas_id' => $class->id, 'nama' => 'Sudah Diisi', 'nis' => 'FIL-001']);
        $missing = Student::factory()->create(['kelas_id' => $class->id, 'nama' => 'Belum Diisi', 'nis' => 'FIL-002']);
        ExamScore::create(['student_id' => $filled->id, 'exam_type_id' => $shiken->id, 'percobaan' => 0, 'nilai' => 80]);

        $filtered = $this->actingAs($sensei)
            ->get('/academic/assessments?kelas_id='.$class->id.'&tab=shiken&belum=shiken:'.$shiken->id)
            ->assertOk()
            ->assertSee('Belum Diisi')
            ->assertDontSee('Sudah Diisi')
            ->assertDontSee('data-history-open', false);
        $this->assertCount(1, $filtered->viewData('students'));

        $chapterFiltered = $this->actingAs($admin)
            ->get('/academic/assessments?kelas_id='.$class->id.'&tab=kotoba&belum=bab:1')
            ->assertOk()
            ->assertSee('Sudah Diisi')
            ->assertSee('Belum Diisi');

        $class->update(['status' => 'selesai']);
        $this->actingAs($sensei)
            ->get('/academic/assessments?kelas_id='.$class->id.'&tab=shiken')
            ->assertOk()
            ->assertSee('disabled', false);
        $this->assertFalse(
            $this->actingAs($sensei)
                ->get('/academic/assessments?kelas_id='.$class->id.'&tab=shiken')
                ->viewData('canEdit')
        );
        $this->assertTrue(
            $this->actingAs($admin)
                ->get('/academic/assessments?kelas_id='.$class->id.'&tab=shiken')
                ->viewData('canEdit')
        );
    }

    public function test_blank_page_and_keyword_search(): void
    {
        $sensei = $this->sensei();

        $this->actingAs($sensei)->get('/academic/assessments')
            ->assertOk()
            ->assertSee('Pilih kelas');

        $class = SchoolClass::factory()->create();
        Student::factory()->create(['kelas_id' => $class->id, 'nama' => 'Siswa Dicari', 'nis' => 'CARI-001']);
        Student::factory()->create(['kelas_id' => $class->id, 'nama' => 'Siswa Lain', 'nis' => 'CARI-002']);

        $this->actingAs($sensei)
            ->get('/academic/assessments?kelas_id='.$class->id.'&q=Siswa+Di')
            ->assertOk()
            ->assertSee('Siswa Dicari')
            ->assertDontSee('Siswa Lain');
    }
}
