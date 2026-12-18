<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->enum('status', ['aktif', 'selesai'])->default('aktif')->after('nama');
            $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
        });

        Schema::create('class_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->string('status_lama', 20);
            $table->string('status_baru', 20);
            $table->text('catatan')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['class_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_status_logs');

        Schema::table('classes', function (Blueprint $table) {
            $table->dropColumn(['status', 'tanggal_selesai']);
        });
    }
};
