<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('running_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedTinyInteger('minggu');
            $table->date('tanggal');
            $table->decimal('jarak_km', 6, 2);
            $table->decimal('waktu_menit', 6, 2);
            $table->decimal('kecepatan_kmh', 6, 2)->storedAs('ROUND(jarak_km / (waktu_menit / 60), 2)');
            $table->date('bulan');
            $table->text('catatan')->nullable();
            $table->foreignId('diinput_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'bulan', 'minggu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('running_sessions');
    }
};
