<x-academic title="Kelas">
    <div class="page-head">
        <div>
            <h1>Kelas</h1>
            <p>Kelas mengikuti bulan impor Sispensi, misalnya "Agustus 2020".</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.dashboard') }}">Kembali ke Dashboard</a>
    </div>

    @can('admin')
        <section class="panel">
            <div class="panel-head">
                <h2>Tambah kelas</h2>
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
                <div class="form-actions">
                    <button class="btn" type="submit">Simpan Kelas</button>
                </div>
            </form>
        </section>
    @endcan

    <section class="panel">
        <div class="panel-head">
            <h2>Daftar kelas</h2>
            <span class="muted">{{ $classes->count() }} kelas</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Tanggal Mulai</th>
                        <th>Siswa</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classes as $class)
                        <tr>
                            <td><strong>{{ $class->nama }}</strong></td>
                            <td>{{ $class->tanggal_mulai?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <a href="{{ route('academic.students.index', ['kelas_id' => $class->id]) }}">
                                    {{ $class->students_count }} siswa
                                </a>
                            </td>
                            <td>{{ $class->keterangan ?: '—' }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-secondary btn-small" href="{{ route('academic.students.index', ['kelas_id' => $class->id]) }}">Lihat siswa</a>
                                    @can('admin')
                                        <form class="inline-form" method="POST" action="{{ route('academic.classes.destroy', $class) }}"
                                              onsubmit="return confirm('Hapus kelas {{ $class->nama }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                        </form>
                                    @endcan
                                </div>

                                @can('admin')
                                    <details class="row-editor">
                                        <summary>Edit kelas</summary>
                                        <div>
                                            <form method="POST" action="{{ route('academic.classes.update', $class) }}">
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
                                        </div>
                                    </details>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty">Belum ada kelas. Buat kelas atau impor data siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-academic>
