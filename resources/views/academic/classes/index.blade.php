<x-academic title="Kelas">
    <x-slot:head>
        <style>
            .bab-map { display: grid; grid-template-columns: repeat(10, minmax(0, 1fr)); gap: 4px; max-width: 520px; }
            .bab-map span { display: block; text-align: center; font-size: 10px; padding: 3px 0; border-radius: 4px; background: #eef0f4; color: #555; }
            .bab-map span.is-covered { background: #dbeafe; color: #1d4ed8; font-weight: 600; }
            .class-card { border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 16px; margin-bottom: 12px; }
            .class-card-head { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; align-items: center; margin-bottom: 8px; }
            .class-meta { display: flex; gap: 14px; flex-wrap: wrap; align-items: center; font-size: 13px; color: #555; }
            .status-history { margin: 8px 0 0; padding-left: 18px; font-size: 12px; color: #555; }
            .class-details { margin-top: 10px; }
            .class-details > summary { cursor: pointer; font-weight: 600; font-size: 13px; }
            .class-details > div { margin-top: 10px; }
        </style>
    </x-slot:head>

    <div class="page-head">
        <div>
            <h1>Kelas</h1>
            <p>Kelas resmi beserta status Aktif/Selesai, konfigurasi Ujikom 1 &amp; 2, serta rentang bab Shiken.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('academic.exam-types.index') }}">Jenis Ujian</a>
            <a class="btn btn-secondary" href="{{ route('academic.assessments.index') }}">Buka Penilaian</a>
            <a class="btn btn-secondary" href="{{ route('academic.dashboard') }}">Dashboard</a>
        </div>
    </div>

    @if($errors->any())
        <div class="flash error">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @can('admin')
        <section class="panel">
            <div class="panel-head">
                <h2>Tambah kelas resmi</h2>
            </div>
            <form method="POST" action="{{ route('academic.classes.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="nama">Nama kelas</label>
                        <input id="nama" name="nama" type="text" value="{{ old('nama') }}" placeholder="Agustus 2026" required>
                    </div>
                    <div class="field">
                        <label for="tanggal_mulai">Tanggal mulai</label>
                        <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai') }}">
                    </div>
                    <div class="field field-wide">
                        <label for="keterangan">Keterangan</label>
                        <input id="keterangan" name="keterangan" type="text" value="{{ old('keterangan') }}" placeholder="Opsional">
                    </div>
                </div>
                <p class="helper-text">Kelas baru otomatis memiliki konfigurasi Ujikom 1 dan Ujikom 2 dengan maksimal 2 remedial.</p>
                <div class="form-actions">
                    <button class="btn" type="submit">Simpan Kelas</button>
                </div>
            </form>
        </section>
    @endcan

    <section class="panel">
        <div class="panel-head">
            <h2>Daftar kelas resmi</h2>
            <span class="muted">{{ $classes->count() }} kelas</span>
        </div>

        @forelse($classes as $class)
            @php
                $isSelesai = $class->status?->value === 'selesai';
                $shikenTypes = $class->shikenTypes->sortBy('urutan')->values();
                $covered = [];
                foreach ($shikenTypes as $type) {
                    if ($type->bab_awal !== null && $type->bab_akhir !== null) {
                        for ($bab = (int) $type->bab_awal; $bab <= (int) $type->bab_akhir; $bab++) {
                            $covered[$bab] = true;
                        }
                    }
                }
            @endphp
            <article class="class-card">
                <div class="class-card-head">
                    <div>
                        <strong>{{ $class->nama }}</strong>
                        <span class="badge {{ $isSelesai ? 'badge-danger' : 'badge-ok' }}">{{ $class->status?->label() ?? 'Aktif' }}</span>
                    </div>
                    <div class="row-actions">
                        <a class="btn btn-secondary btn-small" href="{{ route('academic.students.index', ['kelas_id' => $class->id]) }}">{{ $class->students_count }} siswa</a>
                        <a class="btn btn-secondary btn-small" href="{{ route('academic.assessments.index', ['kelas_id' => $class->id]) }}">Penilaian</a>
                    </div>
                </div>
                <div class="class-meta">
                    <span>Mulai: {{ $class->tanggal_mulai?->format('d/m/Y') ?? '—' }}</span>
                    <span>Selesai: {{ $class->tanggal_selesai?->format('d/m/Y') ?? '—' }}</span>
                    <span>Ujikom: {{ $class->ujikomTypes->sortBy('slot')->map(fn ($type) => $type->displayLabel().($type->rangeLabel() ? ' ('.$type->rangeLabel().')' : ''))->implode(', ') ?: '—' }}</span>
                    <span>Shiken: {{ $shikenTypes->count() }}</span>
                </div>
                @if($class->keterangan)
                    <p class="helper-text">{{ $class->keterangan }}</p>
                @endif

                <details class="class-details">
                    <summary>Peta bab Shiken &amp; konfigurasi</summary>
                    <div>
                        <div class="bab-map" aria-label="Peta bab Shiken 1 sampai 50">
                            @for($bab = 1; $bab <= 50; $bab++)
                                <span class="{{ isset($covered[$bab]) ? 'is-covered' : '' }}" title="Bab {{ $bab }}">{{ $bab }}</span>
                            @endfor
                        </div>
                        <div class="table-scroll" style="margin-top:10px;">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Kategori</th><th>Label</th><th>Rentang bab</th><th>Slot</th><th>Remedial</th><th>Aktif</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($class->ujikomTypes->sortBy('slot') as $type)
                                        <tr>
                                            <td><span class="badge badge-warn">Ujikom</span></td>
                                            <td>{{ $type->label }}</td>
                                            <td>{{ $type->rangeLabel() ?: '—' }}</td>
                                            <td>{{ $type->slot }}</td>
                                            <td>{{ $type->max_remedial }}</td>
                                            <td>{{ $type->aktif ? 'Ya' : 'Tidak' }}</td>
                                        </tr>
                                    @endforeach
                                    @foreach($shikenTypes as $type)
                                        <tr>
                                            <td><span class="badge badge-muted">Shiken</span></td>
                                            <td>{{ $type->label }}</td>
                                            <td>{{ $type->rangeLabel() ?: '—' }}</td>
                                            <td>—</td>
                                            <td>{{ $type->max_remedial }}</td>
                                            <td>{{ $type->aktif ? 'Ya' : 'Tidak' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </details>

                @if($class->statusLogs->isNotEmpty())
                    <details class="class-details">
                        <summary>Riwayat status ({{ $class->statusLogs->count() }})</summary>
                        <ul class="status-history">
                            @foreach($class->statusLogs->sortByDesc('created_at') as $log)
                                <li>
                                    {{ $log->created_at?->locale('id')->translatedFormat('d M Y H:i') }} ·
                                    {{ $log->status_lama }} → <strong>{{ $log->status_baru }}</strong>
                                    · {{ $log->changedBy?->nama ?? 'Sistem' }}
                                    @if($log->catatan) — {{ $log->catatan }} @endif
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif

                @can('admin')
                    <details class="class-details">
                        <summary>Kelola kelas</summary>
                        <div>
                            <form method="POST" action="{{ route('academic.classes.update', $class) }}" style="margin-bottom:14px;">
                                @csrf
                                @method('PUT')
                                <div class="form-grid">
                                    <div class="field">
                                        <label>Nama kelas</label>
                                        <input name="nama" type="text" value="{{ $class->nama }}" required>
                                    </div>
                                    <div class="field">
                                        <label>Tanggal mulai</label>
                                        <input name="tanggal_mulai" type="date" value="{{ $class->tanggal_mulai?->format('Y-m-d') }}">
                                    </div>
                                    <div class="field field-wide">
                                        <label>Keterangan</label>
                                        <input name="keterangan" type="text" value="{{ $class->keterangan }}">
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button class="btn btn-small" type="submit">Simpan Perubahan</button>
                                </div>
                            </form>

                            <form method="POST" action="{{ route('academic.classes.status.update', $class) }}" style="margin-bottom:14px;"
                                  onsubmit="return confirm('{{ $isSelesai ? 'Buka kembali kelas ini menjadi Aktif?' : 'Tandai kelas Selesai? Sensei hanya dapat membaca nilai setelahnya.' }}')">
                                @csrf
                                <input type="hidden" name="status" value="{{ $isSelesai ? 'aktif' : 'selesai' }}">
                                <div class="form-grid">
                                    <div class="field field-wide">
                                        <label>Catatan perubahan status (opsional)</label>
                                        <input name="catatan" type="text" maxlength="500" placeholder="{{ $isSelesai ? 'Alasan membuka kembali' : 'Catatan kelulusan kelas' }}">
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button class="btn btn-secondary btn-small" type="submit">{{ $isSelesai ? 'Buka Kembali (Aktif)' : 'Tandai Selesai' }}</button>
                                </div>
                            </form>

                            @if($classes->where('id', '!=', $class->id)->isNotEmpty())
                                <form method="POST" action="{{ route('academic.classes.copy-config', $class) }}" style="margin-bottom:14px;">
                                    @csrf
                                    <div class="form-grid">
                                        <div class="field">
                                            <label>Sumber kelas</label>
                                            <select name="source_class_id" required data-searchable>
                                                @foreach($classes->where('id', '!=', $class->id) as $source)
                                                    <option value="{{ $source->id }}">{{ $source->nama }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Bagian yang disalin</label>
                                            <label class="check"><input type="checkbox" name="parts[]" value="ujikom" checked> Rentang Ujikom 1 &amp; 2</label>
                                            <label class="check"><input type="checkbox" name="parts[]" value="shiken"> Daftar Shiken</label>
                                        </div>
                                    </div>
                                    <p class="helper-text">Menyalin hanya memengaruhi konfigurasi kelas ini; nilai siswa tidak tersentuh.</p>
                                    <div class="form-actions">
                                        <button class="btn btn-secondary btn-small" type="submit">Salin Konfigurasi</button>
                                    </div>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('academic.classes.destroy', $class) }}"
                                  onsubmit="return confirm('Hapus kelas {{ $class->nama }}?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger btn-small" type="submit">Hapus Kelas</button>
                                <span class="helper-text">Kelas yang masih memiliki siswa atau nilai tidak dapat dihapus.</span>
                            </form>
                        </div>
                    </details>
                @endcan
            </article>
        @empty
            <p class="empty">Belum ada kelas resmi. Buat kelas atau impor data siswa.</p>
        @endforelse
    </section>
</x-academic>
