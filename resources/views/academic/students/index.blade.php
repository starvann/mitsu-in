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

    <section class="panel" x-data="studentDirectory({ isAdmin: @js(auth()->user()?->role === 'admn') })">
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

    <div class="ui-modal" x-show="open" x-cloak @keydown.escape.window="close()" @click.self="close()">
        <div class="ui-modal-panel ui-modal-panel--wide" role="dialog" aria-modal="true" aria-label="Detail siswa">
            <div class="ui-modal-head ui-modal-head--student">
                <div class="ui-modal-identity">
                    <span class="ui-modal-avatar" x-text="summary?.student?.inisial || student?.nama?.slice(0, 2).toUpperCase()"></span>
                    <div>
                        <span class="report-eyebrow">Detail siswa</span>
                        <h2 x-text="summary?.student?.nama || student?.nama"></h2>
                        <p>
                            <span x-text="summary?.student?.nis || student?.nis"></span>
                            · <span x-text="summary?.student?.kelas || student?.kelas"></span>
                            · <span x-text="summary?.student?.status || student?.status || '—'"></span>
                        </p>
                    </div>
                </div>
                <button class="ui-modal-close" type="button" @click="close()" aria-label="Tutup">&times;</button>
            </div>

            <div class="ui-modal-body">
                <div class="modal-loading" x-show="loading">
                    Memuat ringkasan siswa…
                </div>

                <div class="flash error" x-show="error" x-text="error"></div>

                <template x-if="summary">
                    <div>
                        <div class="ui-modal-stat">
                            <div>
                                <span>Kehadiran</span>
                                <strong x-text="percent(summary.attendance.persen)"></strong>
                            </div>
                            <div>
                                <span>Poin disiplin</span>
                                <strong x-text="number(summary.discipline.points)"></strong>
                            </div>
                            <div>
                                <span>JFT</span>
                                <strong x-text="summary.jft.poin === null ? '—' : number(summary.jft.poin)"></strong>
                            </div>
                            <div>
                                <span>Status job</span>
                                <strong class="is-text" x-text="summary.job.status"></strong>
                            </div>
                        </div>

                        <div class="identity-grid modal-identity">
                            <div><dt>Jenis kelamin</dt><dd x-text="summary.student.gender || '—'"></dd></div>
                            <div><dt>Tempat, tanggal lahir</dt><dd x-text="summary.student.ttl || '—'"></dd></div>
                            <div><dt>No HP</dt><dd x-text="summary.student.no_hp || '—'"></dd></div>
                            <div><dt>Sekolah asal</dt><dd x-text="summary.student.sekolah_asal || '—'"></dd></div>
                            <div><dt>Tanggal masuk</dt><dd x-text="summary.student.tanggal_masuk || '—'"></dd></div>
                            <div><dt>Status keberadaan</dt><dd x-text="summary.student.status_keberadaan || '—'"></dd></div>
                            <div class="field-wide"><dt>Alamat</dt><dd x-text="summary.student.alamat || '—'"></dd></div>
                        </div>

                        <section class="modal-section">
                            <div class="modal-section-head">
                                <h3>Nilai akademik</h3>
                                <span class="muted" x-text="summary.period || 'Belum ada periode'"></span>
                            </div>

                            <div class="score-grid">
                                <template x-for="item in summary.scores.ujikom" :key="'ujikom-' + item.label">
                                    <div class="score-item">
                                        <span class="score-label" x-text="item.label"></span>
                                        <strong class="score-value" x-text="score(item.value)"></strong>
                                        <span class="score-note" x-text="item.value === null ? 'Belum dinilai' : ('Huruf ' + item.letter + ' · ' + (item.kompeten ? 'Kompeten' : 'Belum kompeten'))"></span>
                                    </div>
                                </template>

                                <template x-for="item in summary.scores.shiken" :key="'shiken-' + item.label">
                                    <div class="score-item">
                                        <span class="score-label" x-text="item.label"></span>
                                        <strong class="score-value" x-text="score(item.value)"></strong>
                                        <span class="score-note" x-text="item.value === null ? 'Belum dinilai' : (item.lolos ? 'Lolos' : 'Belum lolos') + (item.bab ? ' · ' + item.bab : '')"></span>
                                    </div>
                                </template>

                                <div class="score-item">
                                    <span class="score-label">Kanji</span>
                                    <strong class="score-value" x-text="score(summary.scores.kanji.value)"></strong>
                                    <span class="score-note" x-text="'Huruf ' + (summary.scores.kanji.letter || '—')"></span>
                                </div>
                                <div class="score-item">
                                    <span class="score-label">Kotoba</span>
                                    <strong class="score-value" x-text="score(summary.scores.kotoba.value)"></strong>
                                    <span class="score-note" x-text="'Huruf ' + (summary.scores.kotoba.letter || '—')"></span>
                                </div>
                            </div>
                        </section>

                        <section class="modal-section">
                            <div class="modal-section-head">
                                <h3>Pelanggaran terakhir</h3>
                                <span class="muted" x-text="summary.discipline.level?.label || '—'"></span>
                            </div>

                            <div class="table-scroll" x-show="summary.violations.length">
                                <table class="data-table modal-table">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Pelanggaran</th>
                                            <th>Poin</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="(violation, index) in summary.violations" :key="'violation-' + index">
                                            <tr>
                                                <td class="nowrap" x-text="violation.tanggal || '—'"></td>
                                                <td>
                                                    <strong x-text="violation.jenis"></strong>
                                                    <div class="muted" x-show="violation.tindakan" x-text="violation.tindakan"></div>
                                                </td>
                                                <td x-text="violation.poin"></td>
                                                <td x-text="violation.status || '—'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                            <p class="modal-empty" x-show="!summary.violations.length">Belum ada catatan pelanggaran.</p>
                        </section>

                        <section class="modal-section">
                            <div class="modal-section-head">
                                <h3>Dokumen</h3>
                            </div>
                            <div class="document-list" x-show="Object.keys(summary.documents).length">
                                <template x-for="[label, url] in Object.entries(summary.documents)" :key="'doc-' + label">
                                    <a :href="url" target="_blank" rel="noopener">
                                        <span x-text="label"></span>
                                        <span class="muted">Buka</span>
                                    </a>
                                </template>
                            </div>
                            <p class="modal-empty" x-show="!Object.keys(summary.documents).length">Belum ada tautan dokumen.</p>
                        </section>
                    </div>
                </template>
            </div>

            <div class="ui-modal-foot">
                <template x-if="summary?.can_edit">
                    <a class="btn btn-secondary" :href="'/academic/students/' + summary.student.id + '/edit'">Edit siswa</a>
                </template>
                <a class="btn btn-secondary" :href="'/academic/students/' + (student?.id || '')">Buka detail penuh</a>
                <a class="btn" :href="'/academic/reports/student/' + (student?.id || '')" target="_blank" rel="noopener">Cetak rapor</a>
            </div>
        </div>
    </div>
    </section>
</x-academic>
