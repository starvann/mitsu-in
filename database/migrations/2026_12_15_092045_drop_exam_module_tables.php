<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('exam_results');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('exams');
    }

    public function down(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('judul', 256)->unique();
            $table->string('deskripsi', 512);
            $table->datetime('deadline')->nullable();
            $table->boolean('siap_rilis')->default(false);
            $table->boolean('acak_soal')->default(false);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->text('soal');
            $table->json('jawaban');
            $table->tinyInteger('jwbn_yg_benar');
            $table->timestamps();
        });

        Schema::create('exam_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('nilai');
            $table->unsignedSmallInteger('total_salah');
            $table->unsignedSmallInteger('total_benar');
            $table->json('jawaban');
            $table->timestamps();
        });
    }
};
