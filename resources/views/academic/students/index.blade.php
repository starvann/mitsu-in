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

    <section class="panel" x-data="studentDirectory()">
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
                                    <button class="table-link" type="button" @click="show(@js([
                                        'id' => $student->id,
                                        'nis' => $student->nis,
                                        'nama' => $student->nama,
                                        'kelas' => $student->namaKelas(),
                                        'status' => $student->status?->label(),
                                        'gender' => $student->jenis_kelamin?->label(),
                                        'ttl' => $student->ttl,
                                        'phone' => $student->no_hp,
                                        'school' => $student->sekolah_asal,
                                        'address' => $student->alamat,
                                        'jft' => $student->jft?->poin,
                                        'job' => $student->job?->status?->label(),
                                    ]))">{{ $student->nama }}</button>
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

    <div class="ui-modal" x-show="open" x-cloak @keydown.escape.window="close()" @click.self="close()">
        <div class="ui-modal-panel" role="dialog" aria-modal="true" aria-label="Detail siswa">
            <div class="ui-modal-head">
                <div>
                    <span class="report-eyebrow">Detail siswa</span>
                    <h2 x-text="student?.nama"></h2>
                    <p class="muted"><span x-text="student?.nis"></span> · <span x-text="student?.kelas"></span></p>
                </div>
                <button class="ui-modal-close" type="button" @click="close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="ui-modal-body identity-grid">
                <div><dt>Status</dt><dd x-text="student?.status || '—'"></dd></div>
                <div><dt>Jenis kelamin</dt><dd x-text="student?.gender || '—'"></dd></div>
                <div><dt>Tempat, tanggal lahir</dt><dd x-text="student?.ttl || '—'"></dd></div>
                <div><dt>No HP</dt><dd x-text="student?.phone || '—'"></dd></div>
                <div><dt>Sekolah asal</dt><dd x-text="student?.school || '—'"></dd></div>
                <div><dt>JFT</dt><dd x-text="student?.jft ?? '—'"></dd></div>
                <div><dt>Status job</dt><dd x-text="student?.job || '—'"></dd></div>
                <div class="field-wide"><dt>Alamat</dt><dd x-text="student?.address || '—'"></dd></div>
            </div>
            <div class="ui-modal-foot">
                <a class="btn btn-secondary" :href="student ? '/academic/students/' + student.id : '#'">Buka detail penuh</a>
                <a class="btn" :href="student ? '/academic/reports/student/' + student.id : '#'">Buka rapor</a>
            </div>
        </div>
    </div>
</x-academic>
