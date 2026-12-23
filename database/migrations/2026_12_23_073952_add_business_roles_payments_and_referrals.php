<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admn','stdn','refl','sensei','superadmin','admin_akademik','admin_marketing','admin_finance','admin_jobplacement') NOT NULL DEFAULT 'stdn'");
        DB::table('users')->where('role', 'admn')->update(['role' => 'superadmin']);
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('stdn','refl','sensei','superadmin','admin_akademik','admin_marketing','admin_finance','admin_jobplacement') NOT NULL DEFAULT 'stdn'");

        Schema::table('users', function (Blueprint $table) {
            $table->enum('referrer_type', ['perorangan', 'sekolah'])->nullable()->after('role');
            $table->foreignId('referrer_id')->nullable()->after('kode_ref')->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('pelunasan_amount')->nullable()->after('referrer_id');
            $table->timestamp('fee_stage_1_paid_at')->nullable()->after('pelunasan_amount');
            $table->timestamp('fee_stage_2_paid_at')->nullable()->after('fee_stage_1_paid_at');
            $table->timestamp('archived_at')->nullable()->index()->after('fee_stage_2_paid_at');
        });

        Schema::create('student_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['pendaftaran', 'lanjutan', 'pelunasan']);
            $table->unsignedBigInteger('amount');
            $table->date('paid_at');
            $table->string('note', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'type']);
        });

        DB::statement('UPDATE users u JOIN users r ON r.kode_ref_saya = u.kode_ref SET u.referrer_id = r.id WHERE u.kode_ref IS NOT NULL AND u.kode_ref <> "" AND r.role = "refl"');
        DB::table('users')->where('role', 'refl')->whereNull('referrer_type')->update(['referrer_type' => 'perorangan']);

        DB::table('users')
            ->select(['id', 'created_at'])
            ->where('role', 'stdn')
            ->where('status', 'accepted')
            ->orderBy('id')
            ->chunkById(500, function ($users): void {
                $now = now();
                $rows = $users->map(fn ($user): array => [
                    'user_id' => $user->id,
                    'type' => 'pendaftaran',
                    'amount' => 500_000,
                    'paid_at' => $user->created_at ? substr((string) $user->created_at, 0, 10) : $now->toDateString(),
                    'note' => 'Backfill data lama (dianggap lunas Rp500.000)',
                    'recorded_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                DB::table('student_payments')->insert($rows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_payments');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['referrer_id']);
            $table->dropColumn([
                'referrer_type',
                'referrer_id',
                'pelunasan_amount',
                'fee_stage_1_paid_at',
                'fee_stage_2_paid_at',
                'archived_at',
            ]);
        });

        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admn','stdn','refl','sensei','superadmin','admin_akademik','admin_marketing','admin_finance','admin_jobplacement') NOT NULL DEFAULT 'stdn'");
        DB::table('users')->where('role', 'superadmin')->update(['role' => 'admn']);
        DB::table('users')->where('role', 'admin_akademik')->update(['role' => 'admn']);
        DB::table('users')->where('role', 'admin_marketing')->update(['role' => 'admn']);
        DB::table('users')->where('role', 'admin_finance')->update(['role' => 'admn']);
        DB::table('users')->where('role', 'admin_jobplacement')->update(['role' => 'admn']);
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admn','stdn','refl','sensei') NOT NULL DEFAULT 'stdn'");
    }
};
