<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('exam_type_id')->constrained('exam_types')->restrictOnDelete();
            $table->foreignId('period_id')->constrained('assessment_periods')->restrictOnDelete();
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->decimal('nilai', 6, 2)->nullable();
            $table->foreignId('diinput_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'exam_type_id', 'period_id', 'percobaan'], 'exam_scores_unique_attempt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_scores');
    }
};
