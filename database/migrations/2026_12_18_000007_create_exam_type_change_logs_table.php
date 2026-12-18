<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_type_change_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_type_id')->nullable()->index();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('aksi', 30);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_type_change_logs');
    }
};
