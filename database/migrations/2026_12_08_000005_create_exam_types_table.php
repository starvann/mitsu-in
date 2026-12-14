<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_types', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori', ['ujikom', 'shiken']);
            $table->foreignId('kelas_id')->nullable()->constrained('classes')->cascadeOnDelete();
            $table->string('kode', 60);
            $table->string('label', 120);
            $table->integer('urutan')->default(0);
            $table->smallInteger('bab_awal')->nullable();
            $table->smallInteger('bab_akhir')->nullable();
            $table->unsignedTinyInteger('max_remedial')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['kategori', 'kode']);
            $table->index(['kategori', 'kelas_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_types');
    }
};
