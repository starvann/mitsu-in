<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('package_settled_total')->nullable()->after('pelunasan_amount');
        });

        DB::table('students')->orderBy('id')->chunkById(200, function ($students): void {
            foreach ($students as $student) {
                $paid = (int) DB::table('student_payments')
                    ->where('student_id', $student->id)
                    ->whereIn('type', ['pendaftaran', 'lanjutan'])
                    ->sum('amount');

                if ($paid >= 4_000_000) {
                    DB::table('students')
                        ->where('id', $student->id)
                        ->update(['package_settled_total' => 4_000_000]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('package_settled_total');
        });
    }
};
