<x-academic title="Data Siswa">
    <div class="page-head">
        <div>
            <h1>Data Siswa</h1>
            <p>Data identitas siswa, kelas, dan tautan akun.</p>
        </div>
        <div class="actions">
            @can('admin')
                <a class="btn btn-secondary" href="{{ route('academic.students.import.form') }}">Impor</a>
                <a class="btn btn-secondary" href="{{ route('academic.students.export') }}">Ekspor CSV</a>
                <a class="btn" href="{{ route('academic.students.create') }}">Tambah Siswa</a>
            @endcan
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('academic.students.index') }}">
        <div class="field">
            <label for="q">Cari nama / NIS</label>
            <input id="q" name="q" type="search" value="{{ $keyword }}" placeholder="Ketik nama atau NIS">
        </div>
        <div class="field">
            <label for="kelas_id">Kelas</label>
            <select id="kelas_id" name="kelas_id">
                <option value="">Semua kelas</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) request('kelas_id') === (string) $class->id)>{{ $class->nama }}</option>
                @endforeach
                <option value="none" @selected(request('kelas_id') === 'none')>Belum Ada Kelas</option>
            </select>
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <label class="check">
            <input type="checkbox" name="terhapus" value="1" @checked(request()->boolean('terhapus'))>
            Tampilkan siswa terhapus
        </label>
        <div class="actions">
            <button class="btn" type="submit">Terapkan</button>
            <a class="btn btn-secondary" href="{{ route('academic.students.index') }}">Reset</a>
        </div>
    </form>

    <section class="panel">
        <div class="panel-head">
            <h2>Daftar siswa</h2>
            <span class="muted">{{ $students->total() }} siswa</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th>Akun</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td class="nowrap">{{ $student->nis }}</td>
                            <td>
                                @if($student->trashed())
                                    {{ $student->nama }}
                                    <span class="badge badge-danger">Terhapus</span>
                                @else
                                    <a href="{{ route('academic.students.show', $student->id) }}">{{ $student->nama }}</a>
                                @endif
                            </td>
                            <td>{{ $student->namaKelas() }}</td>
                            <td>
                                <span class="badge {{ $student->status?->value === 'Aktif' ? 'badge-ok' : 'badge-muted' }}">
                                    {{ $student->status?->label() ?? '—' }}
                                </span>
                            </td>
                            <td>
                                @if($student->user)
                                    <span class="badge badge-ok">Tertaut</span>
                                @else
                                    <span class="badge badge-muted">Belum</span>
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    @if($student->trashed())
                                        @can('admin')
                                            <form class="inline-form" method="POST" action="{{ route('academic.students.restore', $student->id) }}">
                                                @csrf
                                                <button class="btn btn-small" type="submit">Pulihkan</button>
                                            </form>
                                        @endcan
                                    @else
                                        <a class="btn btn-secondary btn-small" href="{{ route('academic.students.show', $student->id) }}">Detail</a>
                                        @can('admin')
                                            <a class="btn btn-secondary btn-small" href="{{ route('academic.students.edit', $student) }}">Edit</a>
                                            <form class="inline-form" method="POST" action="{{ route('academic.students.destroy', $student) }}"
                                                  onsubmit="return confirm('Hapus siswa {{ $student->nama }}? Data dapat dipulihkan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">Tidak ada siswa yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $students->links('academic.partials.pagination') }}
    </section>
</x-academic>
