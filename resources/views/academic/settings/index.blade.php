<x-academic title="Pengaturan">
    <div class="page-head">
        <div>
            <h1>Pengaturan</h1>
            <p>Atur presensi dan impor data Sispensi. Pengaturan presensi dipakai saat menghitung hari kerja, persen kehadiran, dan rekap bulanan.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.dashboard') }}">Kembali ke Dashboard</a>
    </div>

    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Cabang</h2>
                <p class="helper-text">Kelola lokasi cabang yang dapat dipilih saat pendaftaran dan pengelolaan siswa.</p>
            </div>
        </div>

        @if($errors->has('branch') || $errors->has('nama'))
            <div class="flash error">
                {{ $errors->first('branch') ?: $errors->first('nama') }}
            </div>
        @endif

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama cabang</th>
                        <th>Siswa</th>
                        <th>Pengguna</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($branches as $branch)
                        <tr>
                            <td>
                                <form id="branch-update-{{ $branch->id }}" method="POST" action="{{ route('academic.settings.branches.update', $branch) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="nama" value="{{ $branch->nama }}" maxlength="100" required aria-label="Nama cabang {{ $branch->nama }}">
                                </form>
                            </td>
                            <td class="nis">{{ $branch->students_count }}</td>
                            <td class="nis">{{ $branch->user_details_count }}</td>
                            <td class="actions-col nowrap">
                                <button class="btn btn-secondary btn-small" type="submit" form="branch-update-{{ $branch->id }}">Simpan</button>
                                <form method="POST" action="{{ route('academic.settings.branches.destroy', $branch) }}" style="display:inline;" onsubmit="return confirm('Hapus cabang {{ $branch->nama }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">Belum ada cabang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('academic.settings.branches.store') }}" style="margin-top:12px;">
            @csrf
            <div class="filter-bar" style="margin-bottom:0;">
                <div class="field">
                    <label for="branch-nama">Tambah cabang baru</label>
                    <input id="branch-nama" type="text" name="nama" value="{{ old('nama') }}" maxlength="100" placeholder="MITSU BATANG" required>
                </div>
                <div class="actions">
                    <button class="btn" type="submit">Tambah Cabang</button>
                </div>
            </div>
        </form>
    </section>

    <section class="panel">
        <form method="POST" action="{{ route('academic.settings.assessment.update') }}">
            @csrf
            <div class="panel-head">
                <div>
                    <h2>Parameter penilaian</h2>
                    <p class="helper-text">Batas atas opsional: bila dikosongkan, tidak ada batas atas nilai. Parameter disimpan di pengaturan aplikasi dan langsung berlaku.</p>
                </div>
            </div>

            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Nilai maksimum</th>
                            <th>Ambang (opsional)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assessmentCategories as $category)
                            <tr>
                                <td><strong>{{ $category->label() }}</strong></td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="nilai_maks[{{ $category->value }}]"
                                           value="{{ old('nilai_maks.'.$category->value, $assessmentSettings['nilai_maks'][$category->value] ?? '') }}"
                                           placeholder="Tanpa batas atas">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="ambang_lulus[{{ $category->value }}]"
                                           value="{{ old('ambang_lulus.'.$category->value, $assessmentSettings['ambang_lulus'][$category->value] ?? '') }}"
                                           placeholder="Belum diset">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="field field-wide" style="margin-top:12px;">
                <label for="rumus">Catatan rumus (opsional)</label>
                <textarea id="rumus" name="rumus" maxlength="500" placeholder="Teks catatan rumus yang berlaku di LPK">{{ old('rumus', $assessmentSettings['rumus'] ?? '') }}</textarea>
                <p class="helper-text">Ambang bersifat informasi/konfigurasi; antarmuka nilai tidak menampilkan label lulus atau gagal.</p>
            </div>

            <div class="form-actions">
                <button class="btn" type="submit">Simpan Parameter Penilaian</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <form method="POST" action="{{ route('academic.settings.attendance.update') }}">
            @csrf
            <div class="panel-head">
                <div class="rows">
                    <label class="switch">
                        <input type="checkbox" name="enabled" value="1" role="switch" @checked($autoAlpha['enabled']) onchange="this.form.submit()">
                        <span class="switch-track" aria-hidden="true"></span>
                    </label>
                    <h2>Auto-alpha</h2>
                </div>
                <span class="badge {{ $autoAlpha['enabled'] ? 'badge-ok' : 'badge-muted' }}">
                    {{ $autoAlpha['enabled'] ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <div class="form-grid compact-grid">
                <div class="field">
                    <label for="auto-alpha-time">Jam jalan</label>
                    <input id="auto-alpha-time" type="time" name="time" value="{{ $autoAlpha['time'] }}" required>
                </div>
                <div class="field">
                    <label>Hari</label>
                    <div class="day-checks">
                        @foreach([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'] as $value => $label)
                            <label>
                                <input type="checkbox" name="days[]" value="{{ $value }}" @checked(in_array($value, $autoAlpha['days'], true))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn" type="submit">Simpan Pengaturan</button>
                <button class="btn btn-secondary" type="submit"
                        formaction="{{ route('academic.settings.attendance.dry-run') }}">Dry-run</button>
            </div>
        </form>

        <p class="helper-text">
            Auto-alpha hanya memproses hari kerja yang sudah lewat, melewati hari libur, dan tidak pernah menimpa catatan manual, pengajuan siswa, atau scan QR. Dry-run menyimulasikan hari ini bila jam jadwal sudah lewat, atau kemarin bila belum.
            @if($autoAlpha['last_run'])
                Terakhir jalan {{ \Carbon\Carbon::parse($autoAlpha['last_run'])->locale('id')->translatedFormat('d F Y') }}.
            @else
                Belum pernah dijalankan.
            @endif
        </p>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Data Libur Nasional ({{ $year }})</h2>
            <form method="POST" action="{{ route('academic.settings.holidays.sync') }}">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <button class="btn" type="submit">Sinkron sekarang</button>
            </form>
        </div>

        <div class="tab-bar">
            @foreach($years as $option)
                <a class="tab {{ (int) $option === (int) $year ? 'active' : '' }}"
                   href="{{ route('academic.settings.index', ['year' => $option]) }}">{{ $option }}</a>
            @endforeach
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama</th>
                        <th>Jenis</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($holidays as $holiday)
                        <tr>
                            <td>{{ $holiday->date->locale('id')->translatedFormat('l, d F Y') }}</td>
                            <td>{{ $holiday->name }}</td>
                            <td>
                                <span class="badge {{ $holiday->type->value === 'holiday' ? 'badge-ok' : 'badge-warn' }}">
                                    {{ $holiday->type->label() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">Belum ada data hari libur untuk {{ $year }}. Klik "Sinkron sekarang".</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="helper-text">
            Sumber: tanggalmerah.upset.dev. Sinkronisasi otomatis berjalan setiap awal bulan untuk tahun berjalan dan tahun depan.
            @if($lastFetchedAt)
                Terakhir diambil {{ $lastFetchedAt->locale('id')->translatedFormat('d F Y H:i') }}.
            @else
                Belum pernah disinkronkan.
            @endif
        </p>
    </section>

    <section class="panel">
        <form method="POST" action="{{ route('academic.settings.import.update') }}">
            @csrf
            <div class="panel-head">
                <div class="rows">
                    <label class="switch">
                        <input type="checkbox" name="allow_reimport" value="1" role="switch" @checked($importSettings['allow_reimport']) onchange="this.form.submit()">
                        <span class="switch-track" aria-hidden="true"></span>
                    </label>
                    <h2>Izinkan impor ulang Sispensi</h2>
                </div>
                <span class="badge {{ $importSettings['allow_reimport'] ? 'badge-ok' : 'badge-muted' }}">
                    {{ $importSettings['allow_reimport'] ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <div class="form-actions">
                <button class="btn" type="submit">Simpan Pengaturan</button>
            </div>
        </form>

        <p class="helper-text">
            Bila aktif, backup Sispensi dapat diimpor berkali-kali lewat menu <a href="{{ route('academic.students.migration.form') }}">Migrasi Sispensi</a>. Siswa dengan NIS yang sama akan diperbarui, bukan diduplikasi. Bila nonaktif, migrasi dikunci setelah impor pertama berhasil.
        </p>
    </section>
</x-academic>
