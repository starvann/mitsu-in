<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('jenis_pelanggaran', 200);
            $table->unsignedSmallInteger('poin')->default(0);
            $table->string('tindakan', 200)->nullable();
            $table->string('jangka_waktu', 60)->nullable();
            $table->enum('status_tindakan', ['Sedang Berjalan', 'Selesai', 'Dibatalkan'])->default('Sedang Berjalan');
            $table->text('bukti_path')->nullable();
            $table->text('keterangan_bukti')->nullable();
            $table->foreignId('diinput_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('violations');
    }
};
