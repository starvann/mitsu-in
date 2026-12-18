<x-academic title="Jenis Ujian">
    <x-slot:head>
        <style>
            .bab-map { display: grid; grid-template-columns: repeat(10, minmax(0, 1fr)); gap: 3px; max-width: 480px; }
            .bab-map span { text-align: center; font-size: 10px; padding: 3px 0; border-radius: 4px; background: #eef0f4; color: #555; }
            .bab-map span.is-covered { background: #dbeafe; color: #1d4ed8; font-weight: 600; }
        </style>
    </x-slot:head>

    <div class="page-head">
        <div>
            <h1>Jenis Ujian</h1>
            <p>Ujikom 1 &amp; 2 disiapkan otomatis untuk setiap kelas. Shiken dibuat per kelas dengan rentang bab berurutan dan tidak tumpang tindih.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('academic.assessments.index') }}">Buka Penilaian</a>
            <a class="btn btn-secondary" href="{{ route('academic.classes.index') }}">Kelas</a>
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
                <h2>Tambah Shiken per kelas</h2>
            </div>
            <form method="POST" action="{{ route('academic.exam-types.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="shiken_kelas">Kelas</label>
                        <select id="shiken_kelas" name="kelas_id" required data-searchable>
                            <option value="">Pilih kelas</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" @selected((string) old('kelas_id') === (string) $class->id)>{{ $class->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="shiken_label">Label (opsional)</label>
                        <input id="shiken_label" name="label" type="text" value="{{ old('label') }}" placeholder="Otomatis: Shiken 1">
                    </div>
                    <div class="field">
                        <label for="shiken_bab_awal">Bab awal</label>
                        <input id="shiken_bab_awal" name="bab_awal" type="number" min="1" max="50" value="{{ old('bab_awal', 1) }}">
                        <p class="helper-text">Kosongkan untuk melanjutkan bab setelah Shiken terakhir.</p>
                    </div>
                    <div class="field">
                        <label for="shiken_bab_akhir">Bab akhir</label>
                        <input id="shiken_bab_akhir" name="bab_akhir" type="number" min="1" max="50" value="{{ old('bab_akhir', 25) }}" required>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Simpan Shiken</button>
                </div>
            </form>
        </section>
    @endcan

    @forelse($classes as $class)
        @php
            $covered = [];
            foreach ($class->shikenTypes as $type) {
                if ($type->bab_awal !== null && $type->bab_akhir !== null) {
                    for ($bab = (int) $type->bab_awal; $bab <= (int) $type->bab_akhir; $bab++) {
                        $covered[$bab] = true;
                    }
                }
            }
        @endphp
        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2>{{ $class->nama }}</h2>
                    <p class="helper-text">Peta bab Shiken: sel biru berarti bab sudah dicakup.</p>
                </div>
                <span class="muted">{{ $class->ujikomTypes->count() }} Ujikom · {{ $class->shikenTypes->count() }} Shiken</span>
            </div>

            <div class="bab-map" style="margin-bottom:14px;">
                @for($bab = 1; $bab <= 50; $bab++)
                    <span class="{{ isset($covered[$bab]) ? 'is-covered' : '' }}">{{ $bab }}</span>
                @endfor
            </div>

            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Kode / Label</th>
                            <th>Rentang bab</th>
                            <th>Remedial</th>
                            <th>Status</th>
                            <th class="num-col">Nilai</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($class->ujikomTypes->sortBy('slot') as $type)
                            <tr>
                                <td><span class="badge badge-warn">Ujikom {{ $type->slot }}</span></td>
                                <td><strong>{{ $type->label }}</strong><br><span class="muted">{{ $type->kode }}</span></td>
                                <td>{{ $type->rangeLabel() ?: '—' }}</td>
                                <td>{{ $type->max_remedial }} (Awal + 2 remedial)</td>
                                <td><span class="badge {{ $type->aktif ? 'badge-ok' : 'badge-danger' }}">{{ $type->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="num-col">{{ number_format($type->scores_count ?? 0, 0, ',', '.') }}</td>
                                <td>
                                    @can('admin')
                                        <details class="row-editor">
                                            <summary>Atur rentang</summary>
                                            <div>
                                                <form method="POST" action="{{ route('academic.exam-types.update', $type) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="form-grid">
                                                        <div class="field">
                                                            <label>Label</label>
                                                            <input name="label" type="text" value="{{ $type->label }}" maxlength="120">
                                                        </div>
                                                        <div class="field">
                                                            <label>Bab awal</label>
                                                            <input name="bab_awal" type="number" min="1" max="50" value="{{ $type->bab_awal }}">
                                                        </div>
                                                        <div class="field">
                                                            <label>Bab akhir</label>
                                                            <input name="bab_akhir" type="number" min="1" max="50" value="{{ $type->bab_akhir }}">
                                                        </div>
                                                    </div>
                                                    <p class="helper-text">Perubahan rentang Ujikom memerlukan konfirmasi dan dicatat pada log.</p>
                                                    <div class="form-actions">
                                                        <button class="btn btn-small" type="submit">Simpan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </details>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach

                        @forelse($class->shikenTypes->sortBy('urutan') as $type)
                            <tr>
                                <td><span class="badge badge-muted">Shiken {{ $type->urutan }}</span></td>
                                <td><strong>{{ $type->label }}</strong><br><span class="muted">{{ $type->kode }}</span></td>
                                <td>{{ $type->rangeLabel() ?: '—' }}</td>
                                <td>{{ $type->max_remedial }}</td>
                                <td><span class="badge {{ $type->aktif ? 'badge-ok' : 'badge-danger' }}">{{ $type->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="num-col">{{ number_format($type->scores_count ?? 0, 0, ',', '.') }}</td>
                                <td>
                                    @can('admin')
                                        <div class="row-actions">
                                            @if(($type->scores_count ?? 0) > 0)
                                                <form class="inline-form" method="POST" action="{{ route('academic.exam-types.toggle', $type) }}">
                                                    @csrf
                                                    <input type="hidden" name="aktif" value="{{ $type->aktif ? 0 : 1 }}">
                                                    <button class="btn btn-secondary btn-small" type="submit">{{ $type->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                                </form>
                                            @else
                                                <form class="inline-form" method="POST" action="{{ route('academic.exam-types.destroy', $type) }}"
                                                      onsubmit="return confirm('Hapus {{ $type->label }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                                </form>
                                            @endif
                                        </div>
                                        <details class="row-editor">
                                            <summary>Edit rentang</summary>
                                            <div>
                                                <form method="POST" action="{{ route('academic.exam-types.update', $type) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="form-grid">
                                                        <div class="field field-wide">
                                                            <label>Label</label>
                                                            <input name="label" type="text" value="{{ $type->label }}" maxlength="120">
                                                        </div>
                                                        <div class="field">
                                                            <label>Bab awal</label>
                                                            <input name="bab_awal" type="number" min="1" max="50" value="{{ $type->bab_awal }}" required>
                                                        </div>
                                                        <div class="field">
                                                            <label>Bab akhir</label>
                                                            <input name="bab_akhir" type="number" min="1" max="50" value="{{ $type->bab_akhir }}" required>
                                                        </div>
                                                    </div>
                                                    @if(($type->scores_count ?? 0) > 0)
                                                        <label class="check">
                                                            <input type="checkbox" name="confirm" value="1">
                                                            Saya Admin dan mengonfirmasi perubahan rentang Shiken yang sudah memiliki nilai (dicatat pada log).
                                                        </label>
                                                    @endif
                                                    <div class="form-actions">
                                                        <button class="btn btn-small" type="submit">Simpan Perubahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </details>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty">Belum ada Shiken untuk kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <section class="panel">
            <p class="empty">Belum ada kelas resmi. Buat kelas terlebih dahulu di menu Kelas.</p>
        </section>
    @endforelse
</x-academic>
