<x-academic title="Impor Siswa">
    <div class="page-head">
        <div>
            <h1>Impor Siswa</h1>
            <p>Unggah backup Sispensi (JSON), CSV, atau XLSX. NIS menjadi kunci unik.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.students.index') }}">Kembali</a>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>1. Pilih berkas</h2>
            <div class="actions">
                <a href="{{ route('academic.students.template.xlsx') }}">Unduh template Excel</a>
                <a href="{{ route('academic.students.template') }}">Unduh template CSV</a>
                <a href="{{ route('academic.students.migration.form') }}">Migrasi backup Sispensi</a>
            </div>
        </div>

        <form method="POST" action="{{ route('academic.students.import.preview') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-grid">
                <div class="field field-wide">
                    <label for="file">Berkas data</label>
                    <input id="file" name="file" type="file" accept=".json,.csv,.xlsx" required>
                    <p class="helper-text">
                        Backup Sispensi berformat <code>.json</code> didukung langsung.
                        Untuk spreadsheet gunakan kolom template Sispensi.
                    </p>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Pratinjau</button>
            </div>
        </form>
    </section>

    @isset($preview)
        <section class="panel">
            <div class="panel-head">
                <h2>2. Pratinjau</h2>
                <span class="badge badge-ok">Sumber: {{ $preview['source'] === 'backup' ? 'Backup Sispensi' : 'Spreadsheet' }}</span>
            </div>

            <div class="stat-grid">
                <div class="stat-card">
                    <span class="stat-label">Baris valid</span>
                    <strong class="stat-value">{{ number_format($summary['total'], 0, ',', '.') }}</strong>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Siswa baru</span>
                    <strong class="stat-value">{{ number_format($summary['baru'], 0, ',', '.') }}</strong>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Sudah ada</span>
                    <strong class="stat-value">{{ number_format($summary['diperbarui'], 0, ',', '.') }}</strong>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Baris bermasalah</span>
                    <strong class="stat-value">{{ number_format(count($preview['issues']), 0, ',', '.') }}</strong>
                </div>
            </div>

            @if(count($preview['issues']) > 0)
                <div class="flash error">
                    <strong>Baris berikut tidak akan diimpor:</strong>
                    <div class="table-scroll" style="margin-top:10px;max-height:280px;overflow:auto;">
                        <table class="data-table preview-table">
                            <thead>
                                <tr>
                                    <th>Baris</th>
                                    <th>Nama</th>
                                    <th>Masalah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(array_slice($preview['issues'], 0, 100) as $issue)
                                    <tr>
                                        <td>{{ $issue['baris'] }}</td>
                                        <td>{{ $issue['nama'] ?: '—' }}</td>
                                        <td class="issue-{{ $issue['level'] }}">{{ $issue['message'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="table-scroll" style="max-height:360px;overflow:auto;">
                <table class="data-table preview-table">
                    <thead>
                        <tr>
                            <th>Baris</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Cabang</th>
                            <th>Kelas</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(array_slice($preview['rows'], 0, 25) as $row)
                            <tr>
                                <td>{{ $row['baris'] }}</td>
                                <td class="nis">{{ $row['nis'] }}</td>
                                <td>{{ $row['nama'] }}</td>
                                <td>{{ $row['cabang'] ?: '—' }}</td>
                                <td>{{ $row['kelas'] ?: '—' }}</td>
                                <td>{{ $row['status'] ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">Tidak ada baris valid untuk diimpor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($summary['total'] > 0)
                <form method="POST" action="{{ route('academic.students.import.store') }}" style="margin-top:18px;">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    @if(! empty($classSuggestions))
                        <div class="panel" style="margin-bottom:16px;">
                            <div class="panel-head">
                                <h2>Kelas resmi hasil pratinjau</h2>
                                <span class="muted">Kelas dari kolom/tanggal masuk. Bisa disesuaikan ke kelas resmi sebelum impor.</span>
                            </div>
                            <div class="table-scroll">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Kelas terdeteksi</th>
                                            <th>Siswa</th>
                                            <th>Kelas resmi yang dipilih</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($classSuggestions as $suggestion)
                                            @php($key = base64_encode($suggestion['nama']))
                                            <tr>
                                                <td><strong>{{ $suggestion['nama'] }}</strong></td>
                                                <td>{{ $suggestion['count'] }}</td>
                                                <td>
                                                    <select name="class_existing[{{ $key }}]" data-searchable>
                                                        <option value="">— buat kelas baru dengan nama tersebut —</option>
                                                        @foreach($classes as $class)
                                                            <option value="{{ $class->id }}" @selected((int) $suggestion['existing_id'] === (int) $class->id)>{{ $class->nama }}</option>
                                                        @endforeach
                                                    </select>
                                                    <input name="class_new[{{ $key }}]" type="text" value="{{ $suggestion['existing_id'] ? '' : $suggestion['nama'] }}" placeholder="Nama kelas resmi baru (opsional)" style="margin-top:6px;">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <p class="helper-text">Isi nama kelas baru untuk membuat kelas resmi, atau pilih kelas yang sudah ada. Nama yang sama dengan kelas lama akan memakai kelas tersebut.</p>
                        </div>
                    @endif
                    <div class="filter-bar" style="margin-bottom:0;">
                        <div class="field">
                            <label for="mode">Mode impor</label>
                            <select id="mode" name="mode" required>
                                <option value="add">Tambah saja (lewati NIS yang sudah ada)</option>
                                <option value="update">Perbarui (buat baru + perbarui yang sudah ada)</option>
                            </select>
                        </div>
                        <div class="actions">
                            <button class="btn" type="submit"
                                    onclick="return confirm('Jalankan impor sekarang?')">Jalankan Impor</button>
                        </div>
                    </div>
                </form>
            @endif
        </section>
    @endisset
</x-academic>
