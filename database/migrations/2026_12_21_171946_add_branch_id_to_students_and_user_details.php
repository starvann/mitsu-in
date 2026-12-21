<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('branch_id')
                ->nullable()
                ->after('kelas_id')
                ->constrained('branches')
                ->restrictOnDelete();
        });

        Schema::table('user_details', function (Blueprint $table) {
            $table->foreignId('branch_id')
                ->nullable()
                ->after('user_id')
                ->constrained('branches')
                ->restrictOnDelete();
        });

        $defaultBranchId = DB::table('branches')->where('nama', 'MITSU BATANG')->value('id');

        if ($defaultBranchId !== null) {
            DB::table('students')->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);
            DB::table('user_details')->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::table('user_details', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });
    }
};
