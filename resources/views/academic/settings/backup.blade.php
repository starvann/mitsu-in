<x-academic title="Backup Akademik">
    <div class="page-head">
        <div>
            <h1>Backup Akademik</h1>
            <p>
                Ekspor data akademik lengkap atau format yang kompatibel dengan Sispensi.
                @can('superadmin')
                    Superadmin juga dapat memulihkan backup kapan saja.
                @else
                    Restore dan impor backup hanya dapat dilakukan oleh superadmin.
                @endcan
            </p>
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
                <div class="stat-card"><span class="stat-label">Gagal</span><strong class="stat-value">{{ $stats['gagal'] ?? 0 }}</strong></div>
            </div>
            <p class="helper-text">
                Restore bersifat merge: data dicocokkan dengan NIS, nama kelas, dan kode ujian per kelas. Tidak ada data yang dihapus otomatis.
                Versi sumber: {{ $stats['versi'] ?? 2 }}.
            </p>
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
                    <dt><strong>Backup Mitsu-in format 2</strong></dt>
                    <dd>Semua data akademik: kelas beserta status, jenis ujian per kelas, nilai Shiken/Ujikom (tanpa periode) dan bab, presensi, pelanggaran, lari, JFT, job, serta branding.</dd>
                </div>
                <div>
                    <dt><strong>Kompatibel Sispensi</strong></dt>
                    <dd>Struktur <code>activeStudents</code> + <code>localStorage</code>. Nilai mingguan legacy dikosongkan karena tidak ada padanannya.</dd>
                </div>
            </dl>
            <p class="helper-text">Backup tidak berisi akun, password, sesi, atau berkas bukti fisik. Simpan berkas di tempat aman.</p>
        </section>

        @can('superadmin')
            <section class="panel">
                <div class="panel-head">
                    <h2>Pratinjau migrasi backup</h2>
                </div>
                <form method="POST" action="{{ route('academic.settings.backup.preview') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="field field-wide">
                        <label for="file">Berkas backup JSON</label>
                        <input id="file" name="file" type="file" accept=".json,application/json" required>
                        <p class="helper-text">Menerima format <code>mitsu-in-backup</code> versi 2 dan versi 1 (dimigrasi ke struktur per kelas).</p>
                    </div>
                    <div class="form-actions">
                        <button class="btn" type="submit">Pratinjau</button>
                    </div>
                </form>
            </section>
        @endcan
    </div>

    @can('superadmin')
        @isset($backupPreview)
        <section class="panel">
            <div class="panel-head">
                <h2>Hasil pratinjau (versi {{ $backupPreview['version'] }})</h2>
                <span class="muted">
                    Kelas {{ $backupPreview['totals']['classes'] }} · Jenis ujian {{ $backupPreview['totals']['exam_types'] }}
                    · Nilai {{ $backupPreview['totals']['exam_scores'] }} · Bab {{ $backupPreview['totals']['chapter_scores'] }}
                </span>
            </div>

            @if($backupPreview['version'] === 1)
                <div class="flash warning">
                    Backup versi 1 akan dimigrasi: Ujikom global disalin menjadi Ujikom 1 &amp; 2 tiap kelas dan nilai lama dipetakan ke Ujikom kelas siswa.
                </div>
            @endif

            <div class="stat-grid">
                <div class="stat-card"><span class="stat-label">Baru</span><strong class="stat-value">{{ $backupPreview['counts']['baru'] }}</strong></div>
                <div class="stat-card"><span class="stat-label">Identik (dilewati)</span><strong class="stat-value">{{ $backupPreview['counts']['identik'] }}</strong></div>
                <div class="stat-card"><span class="stat-label">Konflik</span><strong class="stat-value">{{ $backupPreview['counts']['konflik'] }}</strong></div>
            </div>

            @if($backupPreview['students'] !== [])
                <div class="table-scroll" style="max-height:340px;overflow:auto;margin-top:15px;">
                    <table class="data-table">
                        <thead>
                            <tr><th>NIS</th><th>Nama</th><th>Kelas di backup</th><th>Klasifikasi</th></tr>
                        </thead>
                        <tbody>
                            @foreach(array_slice($backupPreview['students'], 0, 200) as $row)
                                <tr>
                                    <td class="nis">{{ $row['nis'] }}</td>
                                    <td>{{ $row['nama'] }}</td>
                                    <td>{{ $row['kelas'] ?: '—' }}</td>
                                    <td>
                                        <span class="badge {{ $row['status'] === 'baru' ? 'badge-ok' : ($row['status'] === 'konflik' ? 'badge-warn' : 'badge-muted') }}">
                                            {{ $row['status'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <form method="POST" action="{{ route('academic.settings.backup.import') }}" style="margin-top:18px;"
                  onsubmit="return confirm('Terapkan restore dari pratinjau ini?')">
                @csrf
                <input type="hidden" name="token" value="{{ $backupToken }}">
                <div class="field">
                    <label class="check">
                        <input type="checkbox" name="overwrite_conflicts" value="1">
                        Timpa siswa yang berstatus konflik
                    </label>
                    <p class="helper-text">Tanpa centang ini, siswa konflik dan identik akan dilewati; hanya data baru yang dibuat.</p>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Terapkan Restore</button>
                </div>
            </form>
        </section>
        @endisset

        @unless(isset($backupPreview))
            <section class="panel">
                <div class="panel-head">
                    <h2>Restore langsung</h2>
                </div>
                <form method="POST" action="{{ route('academic.settings.backup.import') }}" enctype="multipart/form-data"
                      onsubmit="return confirm('Pulihkan backup ini? Data yang cocok akan diperbarui, bukan dihapus.')">
                    @csrf
                    <div class="field field-wide">
                        <label for="file-direct">Berkas backup JSON</label>
                        <input id="file-direct" name="file" type="file" accept=".json,application/json" required>
                        <p class="helper-text">Disarankan memakai Pratinjau di atas agar klasifikasi baru/identik/konflik terlihat lebih dulu.</p>
                    </div>
                    <div class="form-actions">
                        <button class="btn" type="submit">Jalankan Restore</button>
                    </div>
                </form>
            </section>
        @endunless
    @endcan
</x-academic>
