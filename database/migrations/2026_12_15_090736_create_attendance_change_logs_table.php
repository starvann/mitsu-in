<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained('students')->cascadeOnDelete();
            $table->string('jenis', 16);
            $table->date('tanggal')->nullable();
            $table->date('periode')->nullable();
            $table->string('nilai_lama', 64)->nullable();
            $table->string('nilai_baru', 64)->nullable();
            $table->string('catatan', 384)->nullable();
            $table->foreignId('oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_change_logs');
    }
};
