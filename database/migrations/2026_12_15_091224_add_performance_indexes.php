<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('kode_ref');
            $table->index('kode_ref_saya');
        });

        Schema::table('presences', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['kode_ref']);
            $table->dropIndex(['kode_ref_saya']);
        });

        Schema::table('presences', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });
    }
};
