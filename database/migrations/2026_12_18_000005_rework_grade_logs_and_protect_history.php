<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grade_change_logs', function (Blueprint $table) {
            $table->string('aksi', 20)->default('ubah')->after('record_id');
            $table->foreignId('kelas_id')->nullable()->after('student_id')->constrained('classes')->nullOnDelete();
            $table->foreignId('exam_type_id')->nullable()->after('kelas_id')->constrained('exam_types')->nullOnDelete();
            $table->string('kategori', 20)->nullable()->after('exam_type_id');
            $table->unsignedSmallInteger('bab')->nullable()->after('kategori');
            $table->unsignedTinyInteger('percobaan')->nullable()->after('bab');
            $table->decimal('nilai_lama', 6, 2)->nullable()->after('percobaan');
            $table->decimal('nilai_baru', 6, 2)->nullable()->after('nilai_lama');
            $table->json('konteks')->nullable()->after('after');

            $table->index(['student_id', 'exam_type_id', 'percobaan'], 'grade_logs_student_exam_idx');
            $table->index(['student_id', 'kategori', 'bab'], 'grade_logs_student_chapter_idx');
            $table->index('created_at');
        });

        // Protect history from cascading deletes.
        $this->replaceStudentForeignKey('exam_scores');
        $this->replaceStudentForeignKey('chapter_scores');
        $this->replaceStudentForeignKey('student_attendances');
        $this->replaceStudentForeignKey('monthly_attendances');
        $this->replaceStudentForeignKey('violations');
        $this->replaceStudentForeignKey('running_sessions');
        $this->replaceStudentForeignKey('jft_achievements');
        $this->replaceStudentForeignKey('job_achievements');
        $this->replaceStudentForeignKey('grade_change_logs');
        $this->replaceStudentForeignKey('attendance_change_logs', nullable: true);

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['kelompok_impor']);
            $table->dropColumn('kelompok_impor');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('kelompok_impor', 30)->nullable()->after('kelas_id');
            $table->index('kelompok_impor');
        });

        Schema::table('grade_change_logs', function (Blueprint $table) {
            $table->dropIndex('grade_logs_student_exam_idx');
            $table->dropIndex('grade_logs_student_chapter_idx');
            $table->dropIndex(['created_at']);
            $table->dropConstrainedForeignId('kelas_id');
            $table->dropConstrainedForeignId('exam_type_id');
            $table->dropColumn([
                'aksi', 'kategori', 'bab', 'percobaan', 'nilai_lama', 'nilai_baru', 'konteks',
            ]);
        });

        foreach ([
            'exam_scores', 'chapter_scores', 'student_attendances', 'monthly_attendances',
            'violations', 'running_sessions', 'jft_achievements', 'job_achievements', 'grade_change_logs',
        ] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropForeign(['student_id']);
                $table->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
            });
        }

        Schema::table('attendance_change_logs', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
        });
    }

    private function replaceStudentForeignKey(string $table, bool $nullable = false): void
    {
        Schema::table($table, function (Blueprint $blueprint) {
            $blueprint->dropForeign(['student_id']);
        });

        Schema::table($table, function (Blueprint $blueprint) use ($nullable) {
            if ($nullable) {
                $blueprint->foreign('student_id')->references('id')->on('students')->nullOnDelete();
            } else {
                $blueprint->foreign('student_id')->references('id')->on('students')->restrictOnDelete();
            }
        });
    }
};
