<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_achievements', function (Blueprint $table) {
            $table->foreignId('student_id')->primary()->constrained('students')->cascadeOnDelete();
            $table->enum('status', ['Belum Ikut', 'Tahap Wawancara', 'Lolos Job', 'Menunggu COE', 'Gagal / Re-interview'])
                ->default('Belum Ikut');
            $table->string('so', 120)->nullable();
            $table->string('jenis_pekerjaan', 120)->nullable();
            $table->string('penempatan', 120)->nullable();
            $table->string('nama_perusahaan', 160)->nullable();
            $table->date('tanggal_interview')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_achievements');
    }
};
