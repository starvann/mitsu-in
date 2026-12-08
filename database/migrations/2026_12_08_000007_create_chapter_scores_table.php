<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapter_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('kategori', ['kanji', 'kotoba']);
            $table->foreignId('period_id')->constrained('assessment_periods')->restrictOnDelete();
            $table->smallInteger('bab');
            $table->decimal('nilai', 6, 2)->nullable();
            $table->foreignId('diinput_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'kategori', 'period_id', 'bab'], 'chapter_scores_unique_chapter');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapter_scores');
    }
};
