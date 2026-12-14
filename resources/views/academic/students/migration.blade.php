<x-academic title="Migrasi Sispensi">
    <div class="page-head">
        <div>
            <h1>Migrasi Sispensi</h1>
            <p>Import backup Sispensi satu kali. Data tidak dihapus dan proses dikunci setelah berhasil.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.students.index') }}">Kembali</a>
    </div>

    <section class="panel">
        @if($migration)
            <div class="flash success">
                Migrasi sudah selesai pada {{ $migration->completed_at->format('d/m/Y H:i') }}.
                Sistem menolak migrasi kedua untuk mencegah duplikasi.
            </div>
            <dl class="detail-grid">
                <div><dt>Jumlah data</dt><dd>{{ number_format($migration->student_count, 0, ',', '.') }}</dd></div>
                <div><dt>Siswa baru</dt><dd>{{ number_format($migration->created_count, 0, ',', '.') }}</dd></div>
                <div><dt>Diperbarui</dt><dd>{{ number_format($migration->updated_count, 0, ',', '.') }}</dd></div>
            </dl>
        @else
            <div class="flash warning">
                Backup wajib disimpan sebelum proses. Migration hanya memindahkan identitas siswa dari JSON Sispensi.
                Data pelanggaran, nilai legacy, presensi, lari, JFT, dan JOB belum diimpor otomatis.
            </div>
            <form method="POST" action="{{ route('academic.students.migration.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="field field-wide">
                    <label for="file">Backup JSON Sispensi</label>
                    <input id="file" name="file" type="file" accept=".json,application/json" required>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit" onclick="return confirm('Migrasi hanya dapat dijalankan sekali. Lanjutkan?')">Jalankan migrasi satu kali</button>
                </div>
            </form>
        @endif
    </section>
</x-academic>
