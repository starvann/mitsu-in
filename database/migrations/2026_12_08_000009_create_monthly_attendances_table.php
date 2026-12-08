<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('periode');
            $table->unsignedSmallInteger('total_hari')->default(0);
            $table->unsignedSmallInteger('hadir')->default(0);
            $table->unsignedSmallInteger('sakit')->default(0);
            $table->unsignedSmallInteger('izin')->default(0);
            $table->unsignedSmallInteger('darurat')->default(0);
            $table->unsignedSmallInteger('alpha')->default(0);
            $table->string('catatan', 384)->nullable();
            $table->foreignId('diinput_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'periode']);
        });

        DB::statement(
            'ALTER TABLE `monthly_attendances` ADD CONSTRAINT `monthly_attendances_total_check` '
            .'CHECK (`hadir` + `sakit` + `izin` + `darurat` + `alpha` <= `total_hari`)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_attendances');
    }
};
