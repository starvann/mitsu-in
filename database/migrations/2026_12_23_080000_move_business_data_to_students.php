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
            $table->foreignId('referrer_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('pelunasan_amount')->nullable()->after('referrer_id');
            $table->timestamp('fee_stage_1_paid_at')->nullable()->after('pelunasan_amount');
            $table->timestamp('fee_stage_2_paid_at')->nullable()->after('fee_stage_1_paid_at');
            $table->timestamp('archived_at')->nullable()->index()->after('fee_stage_2_paid_at');
        });

        $now = now();
        $studentUsers = DB::table('users')
            ->leftJoin('students', 'students.user_id', '=', 'users.id')
            ->leftJoin('user_details', 'user_details.user_id', '=', 'users.id')
            ->where('users.role', 'stdn')
            ->whereNull('students.id')
            ->select([
                'users.id',
                'users.nama',
                'users.gender',
                'users.no_hp',
                'users.created_at',
                'user_details.alamat',
                'user_details.branch_id',
            ])
            ->orderBy('users.id')
            ->get();

        foreach ($studentUsers as $user) {
            $sequence = 1;
            $nis = 'REG-'.$user->id;
            while (DB::table('students')->where('nis', $nis)->exists()) {
                $sequence++;
                $nis = 'REG-'.$user->id.'-'.$sequence;
            }

            DB::table('students')->insert([
                'user_id' => $user->id,
                'nis' => $nis,
                'nama' => $user->nama,
                'jenis_kelamin' => $user->gender === 'perempuan' ? 'Perempuan' : 'Laki-laki',
                'no_hp' => $user->no_hp,
                'alamat' => $user->alamat,
                'branch_id' => $user->branch_id,
                'tanggal_masuk' => $user->created_at ? substr((string) $user->created_at, 0, 10) : $now->toDateString(),
                'status' => 'Aktif',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::statement(
            'UPDATE students s JOIN users u ON u.id = s.user_id '
            .'SET s.referrer_id = u.referrer_id, '
            .'s.pelunasan_amount = u.pelunasan_amount, '
            .'s.fee_stage_1_paid_at = u.fee_stage_1_paid_at, '
            .'s.fee_stage_2_paid_at = u.fee_stage_2_paid_at, '
            .'s.archived_at = u.archived_at'
        );

        Schema::table('student_payments', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->after('id')->constrained('students')->cascadeOnDelete();
        });

        DB::statement('UPDATE student_payments sp JOIN students s ON s.user_id = sp.user_id SET sp.student_id = s.id WHERE sp.student_id IS NULL');

        if (DB::table('student_payments')->whereNull('student_id')->exists()) {
            DB::table('student_payments')->whereNull('student_id')->delete();
        }

        Schema::table('student_payments', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['user_id', 'type']);
            $table->dropColumn('user_id');
        });

        Schema::table('student_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('student_id')->nullable(false)->change();
            $table->index(['student_id', 'type']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['referrer_id']);
            $table->dropColumn([
                'referrer_id',
                'pelunasan_amount',
                'fee_stage_1_paid_at',
                'fee_stage_2_paid_at',
                'archived_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('referrer_id')->nullable()->after('kode_ref')->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('pelunasan_amount')->nullable()->after('referrer_id');
            $table->timestamp('fee_stage_1_paid_at')->nullable()->after('pelunasan_amount');
            $table->timestamp('fee_stage_2_paid_at')->nullable()->after('fee_stage_1_paid_at');
            $table->timestamp('archived_at')->nullable()->index()->after('fee_stage_2_paid_at');
        });

        DB::statement(
            'UPDATE users u JOIN students s ON s.user_id = u.id '
            .'SET u.referrer_id = s.referrer_id, '
            .'u.pelunasan_amount = s.pelunasan_amount, '
            .'u.fee_stage_1_paid_at = s.fee_stage_1_paid_at, '
            .'u.fee_stage_2_paid_at = s.fee_stage_2_paid_at, '
            .'u.archived_at = s.archived_at'
        );

        Schema::table('student_payments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
        });

        DB::statement('UPDATE student_payments sp JOIN students s ON s.id = sp.student_id SET sp.user_id = s.user_id WHERE sp.user_id IS NULL');

        if (DB::table('student_payments')->whereNull('user_id')->exists()) {
            DB::table('student_payments')->whereNull('user_id')->delete();
        }

        Schema::table('student_payments', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropIndex(['student_id', 'type']);
            $table->dropColumn('student_id');
        });

        Schema::table('student_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->index(['user_id', 'type']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['referrer_id']);
            $table->dropColumn([
                'referrer_id',
                'pelunasan_amount',
                'fee_stage_1_paid_at',
                'fee_stage_2_paid_at',
                'archived_at',
            ]);
        });
    }
};
