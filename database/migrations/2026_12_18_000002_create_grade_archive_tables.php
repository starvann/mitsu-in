<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archived_exam_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('original_id')->nullable();
            $table->unsignedBigInteger('student_id')->nullable()->index();
            $table->string('nis', 40)->nullable();
            $table->unsignedBigInteger('exam_type_id')->nullable();
            $table->string('kategori', 20)->nullable();
            $table->string('kode_ujian', 60)->nullable();
            $table->unsignedBigInteger('period_id')->nullable();
            $table->string('period_label', 120)->nullable();
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->decimal('nilai', 6, 2)->nullable();
            $table->unsignedBigInteger('diinput_oleh')->nullable();
            $table->timestamp('original_created_at')->nullable();
            $table->timestamp('original_updated_at')->nullable();
            $table->string('alasan', 120)->nullable();
            $table->timestamp('archived_at')->nullable();
        });

        Schema::create('archived_chapter_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('original_id')->nullable();
            $table->unsignedBigInteger('student_id')->nullable()->index();
            $table->string('nis', 40)->nullable();
            $table->string('kategori', 20)->nullable();
            $table->unsignedBigInteger('period_id')->nullable();
            $table->string('period_label', 120)->nullable();
            $table->smallInteger('bab');
            $table->decimal('nilai', 6, 2)->nullable();
            $table->unsignedBigInteger('diinput_oleh')->nullable();
            $table->timestamp('original_created_at')->nullable();
            $table->timestamp('original_updated_at')->nullable();
            $table->string('alasan', 120)->nullable();
            $table->timestamp('archived_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archived_chapter_scores');
        Schema::dropIfExists('archived_exam_scores');
    }
};
