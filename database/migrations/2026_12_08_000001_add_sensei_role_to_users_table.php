<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admn','stdn','refl','sensei') NOT NULL DEFAULT 'stdn'");
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'sensei')->update(['role' => 'stdn']);

        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admn','stdn','refl') NOT NULL DEFAULT 'stdn'");
    }
};
