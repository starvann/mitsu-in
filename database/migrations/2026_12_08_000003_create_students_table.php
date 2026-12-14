<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nis', 40)->unique();
            $table->string('kode_lpk', 20)->nullable();
            $table->string('angkatan', 10)->nullable();
            $table->string('no_urut', 10)->nullable();
            $table->string('nama', 200);
            $table->enum('jenis_kelamin', ['Laki-laki', 'Perempuan']);
            $table->string('ttl', 200)->nullable();
            $table->text('alamat')->nullable();
            $table->string('sekolah_asal', 200)->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->foreignId('kelas_id')->nullable()->constrained('classes')->restrictOnDelete();
            $table->string('kelompok_impor', 30)->nullable();
            $table->date('tanggal_masuk')->nullable();
            $table->date('tanggal_lulus_job')->nullable();
            $table->enum('status', ['Aktif', 'Non Aktif', 'Keluar', 'Lolos Job'])->default('Aktif');
            $table->enum('status_keberadaan', ['Masih di Indonesia', 'Masih di Jepang', 'Sudah di Indonesia'])->nullable();
            $table->text('dok_pas_foto')->nullable();
            $table->text('dok_ktp')->nullable();
            $table->text('dok_akta')->nullable();
            $table->text('dok_ijazah')->nullable();
            $table->text('dok_surat_izin_ortu')->nullable();
            $table->text('dok_mcu1')->nullable();
            $table->text('catatan')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('status');
            $table->index('nama');
            $table->index('kelompok_impor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
