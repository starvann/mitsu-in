<?php

namespace Tests\Feature;

use App\Models\ChapterScore;
use App\Models\ExamScore;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Academic\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackupLegacyImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_v1_import_maps_global_ujikom_to_class_slots_and_restores_scores(): void
    {
        $payload = [
            'format' => 'mitsu-in-backup',
            'version' => 1,
            'classes' => [
                ['nama' => 'Kelas Lama', 'tanggal_mulai' => '2025-08-01'],
            ],
            'exam_types' => [
                ['kategori' => 'ujikom', 'kode' => 'UJK-A', 'label' => 'Ujikom Lama A', 'aktif' => true],
                ['kategori' => 'ujikom', 'kode' => 'UJK-B', 'label' => 'Ujikom Lama B', 'aktif' => true],
                [
                    'kategori' => 'shiken',
                    'kode' => 'SHK-A',
                    'label' => 'Shiken Lama',
                    'kelas' => 'Kelas Lama',
                    'urutan' => 1,
                    'bab_awal' => 1,
                    'bab_akhir' => 10,
                    'aktif' => true,
                ],
            ],
            'students' => [
                [
                    'nis' => 'LEG-001',
                    'nama' => 'Siswa Lama',
                    'kelas' => 'Kelas Lama',
                    'status' => 'Aktif',
                    'tanggal_masuk' => '2025-08-01',
                ],
            ],
            'exam_scores' => [
                [
                    'nis' => 'LEG-001',
                    'exam_type_kategori' => 'ujikom',
                    'exam_type_kode' => 'UJK-A',
                    'percobaan' => 0,
                    'nilai' => 80,
                    'period_label' => 'Periode Lama Diabaikan',
                ],
                [
                    'nis' => 'LEG-001',
                    'exam_type_kategori' => 'ujikom',
                    'exam_type_kode' => 'UJK-A',
                    'percobaan' => 1,
                    'nilai' => 85,
                    'period_label' => 'Periode Lama Diabaikan',
                ],
                [
                    'nis' => 'LEG-001',
                    'exam_type_kategori' => 'ujikom',
                    'exam_type_kode' => 'UJK-B',
                    'percobaan' => 0,
                    'nilai' => 90,
                ],
                [
                    'nis' => 'LEG-001',
                    'exam_type_kategori' => 'shiken',
                    'exam_type_kode' => 'SHK-A',
                    'kelas' => 'Kelas Lama',
                    'percobaan' => 0,
                    'nilai' => 77,
                ],
            ],
            'chapter_scores' => [
                ['nis' => 'LEG-001', 'kategori' => 'kanji', 'bab' => 1, 'nilai' => 66],
                ['nis' => 'LEG-001', 'kategori' => 'kotoba', 'bab' => 50, 'nilai' => 70],
            ],
        ];

        $stats = app(BackupService::class)->import($payload);

        $this->assertSame(0, $stats['gagal']);

        $class = SchoolClass::where('nama', 'Kelas Lama')->firstOrFail();
        $student = Student::where('nis', 'LEG-001')->firstOrFail();
        $this->assertSame($class->id, $student->kelas_id);

        $slot1 = ExamType::where('kelas_id', $class->id)->where('kategori', 'ujikom')->where('slot', 1)->firstOrFail();
        $slot2 = ExamType::where('kelas_id', $class->id)->where('kategori', 'ujikom')->where('slot', 2)->firstOrFail();
        $this->assertSame('ujikom-1', $slot1->kode);
        $this->assertSame('ujikom-2', $slot2->kode);
        $this->assertSame(2, $slot1->max_remedial);

        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'exam_type_id' => $slot1->id,
            'percobaan' => 0,
            'nilai' => 80,
        ]);
        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'exam_type_id' => $slot1->id,
            'percobaan' => 1,
            'nilai' => 85,
        ]);
        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'exam_type_id' => $slot2->id,
            'percobaan' => 0,
            'nilai' => 90,
        ]);

        $shiken = ExamType::where('kelas_id', $class->id)->where('kategori', 'shiken')->where('kode', 'SHK-A')->firstOrFail();
        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'exam_type_id' => $shiken->id,
            'percobaan' => 0,
            'nilai' => 77,
        ]);

        $this->assertDatabaseHas('chapter_scores', [
            'student_id' => $student->id,
            'kategori' => 'kanji',
            'bab' => 1,
            'nilai' => 66,
        ]);
        $this->assertDatabaseHas('chapter_scores', [
            'student_id' => $student->id,
            'kategori' => 'kotoba',
            'bab' => 50,
            'nilai' => 70,
        ]);
        $this->assertSame(2, ChapterScore::where('student_id', $student->id)->count());
        $this->assertSame(0, \App\Models\AssessmentPeriod::count());
    }

    public function test_legacy_import_keeps_existing_slot_config_and_skips_unknown_students(): void
    {
        $existingClass = SchoolClass::factory()->create(['nama' => 'Kelas Lama']);
        $existingClass->ujikomTypes()->where('slot', 1)->firstOrFail()->update(['kode' => 'UJK-EXIST']);

        $payload = [
            'format' => 'mitsu-in-backup',
            'version' => 1,
            'classes' => [],
            'exam_types' => [
                ['kategori' => 'ujikom', 'kode' => 'UJK-BARU', 'label' => 'Ujikom Baru', 'kelas' => 'Kelas Lama', 'slot' => 1],
                ['kategori' => 'ujikom', 'kode' => 'UJK-GLOBAL', 'label' => 'Ujikom Global'],
            ],
            'students' => [
                ['nis' => 'LEG-002', 'nama' => 'Siswa Lama Dua', 'kelas' => 'Kelas Lama', 'status' => 'Aktif'],
            ],
            'exam_scores' => [
                ['nis' => 'LEG-002', 'exam_type_kategori' => 'ujikom', 'exam_type_kode' => 'UJK-BARU', 'percobaan' => 0, 'nilai' => 81],
                ['nis' => 'LEG-999', 'exam_type_kategori' => 'ujikom', 'exam_type_kode' => 'UJK-GLOBAL', 'percobaan' => 0, 'nilai' => 99],
            ],
        ];

        $stats = app(BackupService::class)->import($payload);

        $this->assertGreaterThan(0, $stats['dilewati']);

        $slot1 = ExamType::where('kelas_id', $existingClass->id)->where('kategori', 'ujikom')->where('slot', 1)->firstOrFail();
        $this->assertSame('UJK-BARU', $slot1->kode);

        $student = Student::where('nis', 'LEG-002')->firstOrFail();
        $this->assertDatabaseHas('exam_scores', [
            'student_id' => $student->id,
            'exam_type_id' => $slot1->id,
            'percobaan' => 0,
            'nilai' => 81,
        ]);
        $this->assertSame(1, ExamScore::count());
    }
}
