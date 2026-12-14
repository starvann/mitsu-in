<x-academic title="Jenis Ujian">
    <div class="page-head">
        <div>
            <h1>Jenis Ujian</h1>
            <p>Ujikom bersifat global. Shiken dibuat per kelas dengan rentang bab sendiri.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.assessments.index') }}">Buka Penilaian</a>
    </div>

    @can('admin')
        <div class="section-split">
            <section class="panel">
                <div class="panel-head">
                    <h2>Tambah Ujikom</h2>
                </div>
                <form method="POST" action="{{ route('academic.exam-types.store') }}">
                    @csrf
                    <input type="hidden" name="kategori" value="ujikom">
                    <div class="form-grid">
                        <div class="field">
                            <label for="ujikom_kode">Kode</label>
                            <input id="ujikom_kode" name="kode" type="text" value="{{ old('kategori') === 'ujikom' ? old('kode') : '' }}" placeholder="ujikom_1" required>
                        </div>
                        <div class="field">
                            <label for="ujikom_label">Label</label>
                            <input id="ujikom_label" name="label" type="text" value="{{ old('kategori') === 'ujikom' ? old('label') : '' }}" placeholder="Ujikom 1 (Bab 1–25)" required>
                        </div>
                        <div class="field">
                            <label for="ujikom_bab_awal">Bab awal</label>
                            <input id="ujikom_bab_awal" name="bab_awal" type="number" min="1" max="50" value="{{ old('kategori') === 'ujikom' ? old('bab_awal', 1) : 1 }}">
                        </div>
                        <div class="field">
                            <label for="ujikom_bab_akhir">Bab akhir</label>
                            <input id="ujikom_bab_akhir" name="bab_akhir" type="number" min="1" max="50" value="{{ old('kategori') === 'ujikom' ? old('bab_akhir', 25) : 25 }}">
                        </div>
                        <div class="field">
                            <label for="ujikom_max_remedial">Maks. remedial</label>
                            <input id="ujikom_max_remedial" name="max_remedial" type="number" min="0" max="2" value="{{ old('kategori') === 'ujikom' ? old('max_remedial', 2) : 2 }}">
                        </div>
                        <div class="field">
                            <label for="ujikom_urutan">Urutan</label>
                            <input id="ujikom_urutan" name="urutan" type="number" min="0" value="{{ old('kategori') === 'ujikom' ? old('urutan', 0) : 0 }}">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn" type="submit">Simpan Ujikom</button>
                    </div>
                </form>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>Tambah Shiken</h2>
                </div>
                <form method="POST" action="{{ route('academic.exam-types.store') }}">
                    @csrf
                    <input type="hidden" name="kategori" value="shiken">
                    <div class="form-grid">
                        <div class="field field-wide">
                            <label for="shiken_kelas">Kelas</label>
                            <select id="shiken_kelas" name="kelas_id" required data-searchable>
                                <option value="">Pilih kelas</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}" @selected(old('kategori') === 'shiken' && (string) old('kelas_id') === (string) $class->id)>{{ $class->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="shiken_kode">Kode</label>
                            <input id="shiken_kode" name="kode" type="text" value="{{ old('kategori') === 'shiken' ? old('kode') : '' }}" placeholder="shiken_agustus_1" required>
                        </div>
                        <div class="field">
                            <label for="shiken_label">Label</label>
                            <input id="shiken_label" name="label" type="text" value="{{ old('kategori') === 'shiken' ? old('label') : '' }}" placeholder="Shiken 1" required>
                        </div>
                        <div class="field">
                            <label for="shiken_bab_awal">Bab awal</label>
                            <input id="shiken_bab_awal" name="bab_awal" type="number" min="1" max="50" value="{{ old('kategori') === 'shiken' ? old('bab_awal', 1) : 1 }}" required>
                        </div>
                        <div class="field">
                            <label for="shiken_bab_akhir">Bab akhir</label>
                            <input id="shiken_bab_akhir" name="bab_akhir" type="number" min="1" max="50" value="{{ old('kategori') === 'shiken' ? old('bab_akhir', 25) : 25 }}" required>
                        </div>
                        <div class="field">
                            <label for="shiken_urutan">Urutan</label>
                            <input id="shiken_urutan" name="urutan" type="number" min="0" value="{{ old('kategori') === 'shiken' ? old('urutan', 0) : 0 }}">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn" type="submit">Simpan Shiken</button>
                    </div>
                </form>
            </section>
        </div>
    @endcan

    <section class="panel">
        <div class="panel-head">
            <h2>Daftar jenis ujian</h2>
            <span class="muted">{{ $examTypes->count() }} jenis</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Kode / Label</th>
                        <th>Kelas</th>
                        <th>Bab</th>
                        <th>Remedial</th>
                        <th>Status</th>
                        <th>Nilai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($examTypes as $examType)
                        <tr>
                            <td>
                                <span class="badge {{ $examType->kategori?->value === 'ujikom' ? 'badge-warn' : 'badge-muted' }}">
                                    {{ $examType->kategori?->label() }}
                                </span>
                            </td>
                            <td>
                                <strong>{{ $examType->label }}</strong><br>
                                <span class="muted">{{ $examType->kode }}</span>
                            </td>
                            <td>{{ $examType->schoolClass?->nama ?? 'Global' }}</td>
                            <td>
                                @if($examType->bab_awal !== null)
                                    {{ $examType->bab_awal }}–{{ $examType->bab_akhir }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $examType->max_remedial }}</td>
                            <td>
                                <span class="badge {{ $examType->aktif ? 'badge-ok' : 'badge-danger' }}">
                                    {{ $examType->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>{{ number_format($examType->scores_count, 0, ',', '.') }}</td>
                            <td>
                                <div class="row-actions">
                                    @can('admin')
                                        @if($examType->scores_count > 0)
                                            <form class="inline-form" method="POST" action="{{ route('academic.exam-types.toggle', $examType) }}">
                                                @csrf
                                                <input type="hidden" name="aktif" value="{{ $examType->aktif ? 0 : 1 }}">
                                                <button class="btn btn-secondary btn-small" type="submit">
                                                    {{ $examType->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @else
                                            <form class="inline-form" method="POST" action="{{ route('academic.exam-types.destroy', $examType) }}"
                                                  onsubmit="return confirm('Hapus {{ $examType->label }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>

                                @can('admin')
                                    @if($examType->scores_count > 0)
                                        <p class="helper-text">Sudah memiliki nilai. Hanya status aktif yang dapat diubah.</p>
                                    @else
                                        <details class="row-editor">
                                            <summary>Edit</summary>
                                            <div>
                                                <form method="POST" action="{{ route('academic.exam-types.update', $examType) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="kategori" value="{{ $examType->kategori?->value }}">
                                                    <input type="hidden" name="aktif" value="0">
                                                    <div class="form-grid">
                                                        @if($examType->kategori?->value === 'shiken')
                                                            <div class="field field-wide">
                                                                <label>Kelas</label>
                                                                <select name="kelas_id" required data-searchable>
                                                                    @foreach($classes as $class)
                                                                        <option value="{{ $class->id }}" @selected((int) $examType->kelas_id === $class->id)>{{ $class->nama }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        @endif
                                                        <div class="field">
                                                            <label>Kode</label>
                                                            <input name="kode" type="text" value="{{ $examType->kode }}" required>
                                                        </div>
                                                        <div class="field">
                                                            <label>Label</label>
                                                            <input name="label" type="text" value="{{ $examType->label }}" required>
                                                        </div>
                                                        <div class="field">
                                                            <label>Bab awal</label>
                                                            <input name="bab_awal" type="number" min="1" max="50" value="{{ $examType->bab_awal }}">
                                                        </div>
                                                        <div class="field">
                                                            <label>Bab akhir</label>
                                                            <input name="bab_akhir" type="number" min="1" max="50" value="{{ $examType->bab_akhir }}">
                                                        </div>
                                                        @if($examType->kategori?->value === 'ujikom')
                                                            <div class="field">
                                                                <label>Maks. remedial</label>
                                                                <input name="max_remedial" type="number" min="0" max="2" value="{{ $examType->max_remedial }}">
                                                            </div>
                                                        @endif
                                                        <div class="field">
                                                            <label>Urutan</label>
                                                            <input name="urutan" type="number" min="0" value="{{ $examType->urutan }}">
                                                        </div>
                                                        <div class="field field-wide">
                                                            <label class="check">
                                                                <input name="aktif" type="checkbox" value="1" @checked($examType->aktif)>
                                                                Aktif
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="form-actions">
                                                        <button class="btn btn-small" type="submit">Simpan Perubahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </details>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">Belum ada jenis ujian. Tambahkan Ujikom atau Shiken.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-academic>
