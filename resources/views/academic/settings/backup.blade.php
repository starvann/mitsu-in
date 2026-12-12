<x-academic title="Backup Akademik">
    <div class="page-head">
        <div>
            <h1>Backup Akademik</h1>
            <p>Ekspor data akademik lengkap atau format yang kompatibel dengan Sispensi, lalu pulihkan kapan saja.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.dashboard') }}">Kembali ke Dashboard</a>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-label">Siswa</span>
            <strong class="stat-value">{{ number_format($counts['students'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Kelas</span>
            <strong class="stat-value">{{ number_format($counts['classes'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Nilai ujian</span>
            <strong class="stat-value">{{ number_format($counts['exam_scores'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Pelanggaran</span>
            <strong class="stat-value">{{ number_format($counts['violations'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Sesi lari</span>
            <strong class="stat-value">{{ number_format($counts['running_sessions'], 0, ',', '.') }}</strong>
        </div>
    </div>

    @if($stats)
        <section class="panel">
            <div class="panel-head">
                <h2>Hasil restore terakhir</h2>
            </div>
            <div class="stat-grid">
                <div class="stat-card"><span class="stat-label">Dibuat</span><strong class="stat-value">{{ $stats['dibuat'] }}</strong></div>
                <div class="stat-card"><span class="stat-label">Diperbarui</span><strong class="stat-value">{{ $stats['diperbarui'] }}</strong></div>
                <div class="stat-card"><span class="stat-label">Dilewati</span><strong class="stat-value">{{ $stats['dilewati'] }}</strong></div>
            </div>
            <p class="helper-text">Restore bersifat merge: data dicocokkan dengan NIS, nama kelas, label periode, dan kode ujian. Tidak ada data yang dihapus.</p>
        </section>
    @endif

    <div class="section-split">
        <section class="panel">
            <div class="panel-head">
                <h2>Ekspor</h2>
            </div>
            <div class="backup-actions">
                <a class="btn" href="{{ route('academic.settings.backup.export') }}">Backup Mitsu-in (lengkap)</a>
                <a class="btn btn-secondary" href="{{ route('academic.settings.backup.export-sispensi') }}">Ekspor kompatibel Sispensi</a>
            </div>
            <dl class="detail-grid">
                <div>
                    <dt>Backup Mitsu-in</dt>
                    <dd>Semua data akademik: siswa, kelas, periode, nilai, presensi, pelanggaran, lari, JFT, job, dan branding.</dd>
                </div>
                <div>
                    <dt>Kompatibel Sispensi</dt>
                    <dd>Struktur <code>activeStudents</code> + <code>localStorage</code>. Nilai mingguan legacy dikosongkan karena tidak ada padanannya.</dd>
                </div>
            </dl>
            <p class="helper-text">Backup tidak berisi akun, password, sesi, atau berkas bukti fisik. Simpan berkas di tempat aman.</p>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Restore backup Mitsu-in</h2>
            </div>
            <form method="POST" action="{{ route('academic.settings.backup.import') }}" enctype="multipart/form-data"
                  onsubmit="return confirm('Pulihkan backup ini? Data yang cocok akan diperbarui, bukan dihapus.')">
                @csrf
                <div class="field field-wide">
                    <label for="file">Berkas backup JSON</label>
                    <input id="file" name="file" type="file" accept=".json,application/json" required>
                    <p class="helper-text">Hanya menerima format <code>mitsu-in-backup</code> versi 1.</p>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Jalankan Restore</button>
                </div>
            </form>
        </section>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Lewat command line</h2>
        </div>
        <pre class="code-block">php artisan academic:backup-export storage/app/backup.json
php artisan academic:backup-import storage/app/backup.json</pre>
    </section>
</x-academic>
