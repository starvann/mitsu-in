<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `student_attendances` MODIFY `sumber`
            ENUM('qr', 'pengajuan', 'manual', 'auto', 'legacy') NOT NULL DEFAULT 'manual'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `student_attendances` MODIFY `sumber`
            ENUM('qr', 'manual', 'auto') NOT NULL DEFAULT 'manual'");
    }
};
