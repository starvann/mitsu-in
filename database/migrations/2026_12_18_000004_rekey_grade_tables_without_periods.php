<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $periods = DB::table('assessment_periods')->get()->keyBy('id');

        // Archive every legacy exam score first.
        $examScores = DB::table('exam_scores')
            ->leftJoin('students', 'students.id', '=', 'exam_scores.student_id')
            ->leftJoin('exam_types', 'exam_types.id', '=', 'exam_scores.exam_type_id')
            ->select([
                'exam_scores.*',
                'students.nis as student_nis',
                'exam_types.kategori as type_kategori',
                'exam_types.kode as type_kode',
            ])
            ->orderBy('exam_scores.id')
            ->get();

        $archiveExam = [];
        foreach ($examScores as $row) {
            $period = $periods->get($row->period_id);
            $archiveExam[] = [
                'original_id' => $row->id,
                'student_id' => $row->student_id,
                'nis' => $row->student_nis,
                'exam_type_id' => $row->exam_type_id,
                'kategori' => $row->type_kategori,
                'kode_ujian' => $row->type_kode,
                'period_id' => $row->period_id,
                'period_label' => $period?->label,
                'percobaan' => $row->percobaan,
                'nilai' => $row->nilai,
                'diinput_oleh' => $row->diinput_oleh,
                'original_created_at' => $row->created_at,
                'original_updated_at' => $row->updated_at,
                'alasan' => 'Arsip periode penilaian.',
                'archived_at' => $now,
            ];
        }
        foreach (array_chunk($archiveExam, 500) as $chunk) {
            DB::table('archived_exam_scores')->insert($chunk);
        }

        // Archive every legacy chapter score.
        $chapterScores = DB::table('chapter_scores')
            ->leftJoin('students', 'students.id', '=', 'chapter_scores.student_id')
            ->select(['chapter_scores.*', 'students.nis as student_nis'])
            ->orderBy('chapter_scores.id')
            ->get();

        $archiveChapter = [];
        foreach ($chapterScores as $row) {
            $period = $periods->get($row->period_id);
            $archiveChapter[] = [
                'original_id' => $row->id,
                'student_id' => $row->student_id,
                'nis' => $row->student_nis,
                'kategori' => $row->kategori,
                'period_id' => $row->period_id,
                'period_label' => $period?->label,
                'bab' => $row->bab,
                'nilai' => $row->nilai,
                'diinput_oleh' => $row->diinput_oleh,
                'original_created_at' => $row->created_at,
                'original_updated_at' => $row->updated_at,
                'alasan' => 'Arsip periode penilaian.',
                'archived_at' => $now,
            ];
        }
        foreach (array_chunk($archiveChapter, 500) as $chunk) {
            DB::table('archived_chapter_scores')->insert($chunk);
        }

        // Keep the newest period's value per (student, exam type, attempt).
        $periodOrder = DB::table('assessment_periods')
            ->orderByDesc('urutan')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->pluck('id')
            ->values()
            ->all();
        $periodRank = array_flip($periodOrder);

        $keepExam = [];
        $latestExamRank = [];
        foreach ($examScores as $row) {
            $key = $row->student_id.'|'.$row->exam_type_id.'|'.$row->percobaan;
            $rank = $periodRank[$row->period_id] ?? PHP_INT_MAX;
            if (! isset($keepExam[$key]) || $rank < $latestExamRank[$key]) {
                $keepExam[$key] = $row->id;
                $latestExamRank[$key] = $rank;
            }
        }
        $keepExamIds = array_values($keepExam);
        if ($keepExamIds === []) {
            DB::table('exam_scores')->delete();
        } else {
            DB::table('exam_scores')->whereNotIn('id', $keepExamIds)->delete();
        }

        $keepChapter = [];
        $latestChapterRank = [];
        foreach ($chapterScores as $row) {
            $key = $row->student_id.'|'.$row->kategori.'|'.$row->bab;
            $rank = $periodRank[$row->period_id] ?? PHP_INT_MAX;
            if (! isset($keepChapter[$key]) || $rank < $latestChapterRank[$key]) {
                $keepChapter[$key] = $row->id;
                $latestChapterRank[$key] = $rank;
            }
        }
        $keepChapterIds = array_values($keepChapter);
        if ($keepChapterIds === []) {
            DB::table('chapter_scores')->delete();
        } else {
            DB::table('chapter_scores')->whereNotIn('id', $keepChapterIds)->delete();
        }

        Schema::table('exam_scores', function (Blueprint $table) {
            $table->dropForeign(['period_id']);
        });
        Schema::table('exam_scores', function (Blueprint $table) {
            $table->index('student_id', 'exam_scores_student_id_tmp_idx');
        });
        Schema::table('exam_scores', function (Blueprint $table) {
            $table->dropUnique('exam_scores_unique_attempt');
            $table->dropColumn('period_id');
        });
        Schema::table('exam_scores', function (Blueprint $table) {
            $table->unique(['student_id', 'exam_type_id', 'percobaan'], 'exam_scores_unique_attempt');
            $table->dropIndex('exam_scores_student_id_tmp_idx');
        });

        Schema::table('chapter_scores', function (Blueprint $table) {
            $table->dropForeign(['period_id']);
        });
        Schema::table('chapter_scores', function (Blueprint $table) {
            $table->index('student_id', 'chapter_scores_student_id_tmp_idx');
        });
        Schema::table('chapter_scores', function (Blueprint $table) {
            $table->dropUnique('chapter_scores_unique_chapter');
            $table->dropColumn('period_id');
        });
        Schema::table('chapter_scores', function (Blueprint $table) {
            $table->unique(['student_id', 'kategori', 'bab'], 'chapter_scores_unique_chapter');
            $table->dropIndex('chapter_scores_student_id_tmp_idx');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE exam_scores ADD CONSTRAINT exam_scores_percobaan_check CHECK (percobaan BETWEEN 0 AND 2)");
            DB::statement("ALTER TABLE exam_scores ADD CONSTRAINT exam_scores_nilai_check CHECK (nilai IS NULL OR nilai >= 0)");
            DB::statement("ALTER TABLE chapter_scores ADD CONSTRAINT chapter_scores_bab_check CHECK (bab BETWEEN 1 AND 50)");
            DB::statement("ALTER TABLE chapter_scores ADD CONSTRAINT chapter_scores_nilai_check CHECK (nilai IS NULL OR nilai >= 0)");
            DB::statement("ALTER TABLE exam_types ADD CONSTRAINT exam_types_bab_check CHECK ((bab_awal IS NULL AND bab_akhir IS NULL) OR (bab_awal BETWEEN 1 AND 50 AND bab_akhir BETWEEN 1 AND 50 AND bab_awal <= bab_akhir))");
            DB::statement("ALTER TABLE exam_types ADD CONSTRAINT exam_types_max_remedial_check CHECK (max_remedial BETWEEN 0 AND 2)");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE exam_types DROP CHECK exam_types_bab_check');
            DB::statement('ALTER TABLE exam_types DROP CHECK exam_types_max_remedial_check');
            DB::statement('ALTER TABLE exam_scores DROP CHECK exam_scores_percobaan_check');
            DB::statement('ALTER TABLE exam_scores DROP CHECK exam_scores_nilai_check');
            DB::statement('ALTER TABLE chapter_scores DROP CHECK chapter_scores_bab_check');
            DB::statement('ALTER TABLE chapter_scores DROP CHECK chapter_scores_nilai_check');
        }

        Schema::table('chapter_scores', function (Blueprint $table) {
            $table->dropUnique('chapter_scores_unique_chapter');
        });
        Schema::table('chapter_scores', function (Blueprint $table) {
            $table->foreignId('period_id')->nullable()->constrained('assessment_periods')->restrictOnDelete();
        });
        Schema::table('chapter_scores', function (Blueprint $table) {
            $table->unique(['student_id', 'kategori', 'period_id', 'bab'], 'chapter_scores_unique_chapter');
        });

        Schema::table('exam_scores', function (Blueprint $table) {
            $table->dropUnique('exam_scores_unique_attempt');
        });
        Schema::table('exam_scores', function (Blueprint $table) {
            $table->foreignId('period_id')->nullable()->constrained('assessment_periods')->restrictOnDelete();
        });
        Schema::table('exam_scores', function (Blueprint $table) {
            $table->unique(['student_id', 'exam_type_id', 'period_id', 'percobaan'], 'exam_scores_unique_attempt');
        });
    }
};
