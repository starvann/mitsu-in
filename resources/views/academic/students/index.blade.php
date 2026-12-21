<x-academic title="Data Siswa">
    <div class="page-head">
        <div>
            <h1>Data Siswa</h1>
            <p>Data identitas siswa, kelas, dan tautan akun.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('academic.students.export', ['format' => 'xlsx']) }}">Ekspor XLSX</a>
            <a class="btn btn-secondary" href="{{ route('academic.students.export') }}">Ekspor CSV</a>
            @can('admin')
                <a class="btn btn-secondary" href="{{ route('academic.students.import.form') }}">Impor</a>
                <a class="btn" href="{{ route('academic.students.create') }}">Tambah Siswa</a>
            @endcan
        </div>
    </div>

    <div class="student-column-switch">
        <a class="student-column-card {{ $kolom === 'aktif' && ! $terhapus ? 'is-active' : '' }}"
           href="{{ route('academic.students.index', array_merge(request()->except(['page', 'terhapus']), ['kolom' => 'aktif'])) }}">
            <span class="student-column-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <span class="student-column-copy">
                <strong>Kolom Siswa Aktif Penilaian</strong>
                <small>Peserta yang sedang aktif dievaluasi (ujian, disiplin, &amp; fisik).</small>
            </span>
            <span class="student-column-count nis">{{ $activeCount }}</span>
        </a>
        <a class="student-column-card {{ $kolom === 'nonaktif' && ! $terhapus ? 'is-active' : '' }}"
           href="{{ route('academic.students.index', array_merge(request()->except(['page', 'terhapus']), ['kolom' => 'nonaktif'])) }}">
            <span class="student-column-icon student-column-icon--muted">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M4 7h16v13H4zM4 7l3-3h10l3 3M9 12h6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <span class="student-column-copy">
                <strong>Kolom Siswa Non Aktif, Lolos Job &amp; Keluar</strong>
                <small>Otomatis keluar dari sistem penilaian rutin LPK.</small>
            </span>
            <span class="student-column-count nis">{{ $nonActiveCount }}</span>
        </a>
    </div>

    <p class="student-column-note {{ $kolom === 'aktif' ? 'is-active' : 'is-muted' }}">
        <span>
            <strong>{{ $kolom === 'aktif' ? 'Sistem penilaian aktif:' : 'Kolom terpisah (non-aktif / lolos / keluar):' }}</strong>
            {{ $kolom === 'aktif'
                ? 'Siswa yang masih di Indonesia dan belum lulus job masuk ke lembar ujian, presensi, dan tes lari rutin.'
                : 'Siswa yang sudah Lolos Job, Keluar, dan Non-Aktif otomatis dipindahkan ke kolom ini.' }}
        </span>
        <span class="student-gender-legend">
            Kelamin: <b class="is-male">Laki-laki</b> · <b class="is-female">Perempuan</b>
        </span>
    </p>

    <form class="filter-bar student-filter" method="GET" action="{{ route('academic.students.index') }}">
        <input type="hidden" name="kolom" value="{{ $kolom }}">
        <div class="field field-search">
            <label for="q">Cari</label>
            <input id="q" name="q" type="search" value="{{ $keyword }}" placeholder="Nama, NIS, TTL, alamat, no. telepon, job…">
        </div>
        <div class="field">
            <label for="kelas_id">Kelas</label>
            <select id="kelas_id" name="kelas_id" data-searchable>
                <option value="">Semua kelas</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) request('kelas_id') === (string) $class->id)>{{ $class->nama }}</option>
                @endforeach
                <option value="none" @selected(request('kelas_id') === 'none')>Belum Ada Kelas</option>
            </select>
        </div>
        <div class="field">
            <label for="branch_id">Cabang</label>
            <select id="branch_id" name="branch_id">
                <option value="">Semua cabang</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="angkatan">Angkatan</label>
            <select id="angkatan" name="angkatan" data-searchable>
                <option value="">Semua angkatan</option>
                @foreach($angkatans as $angkatan)
                    <option value="{{ $angkatan }}" @selected((string) request('angkatan') === (string) $angkatan)>Angkatan {{ $angkatan }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="job">Job</label>
            <select id="job" name="job" data-searchable>
                <option value="">Semua job</option>
                @foreach($jobs as $job)
                    <option value="{{ $job }}" @selected(request('job') === $job)>{{ $job }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status_keberadaan">Status</label>
            <select id="status_keberadaan" name="status_keberadaan">
                <option value="">Semua status</option>
                @foreach($presences as $presence)
                    <option value="{{ $presence->value }}" @selected(request('status_keberadaan') === $presence->value)>{{ $presence->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="urutan">Urutan</label>
            <select id="urutan" name="urutan">
                <option value="no-asc" @selected($urutan === 'no-asc')>No ↑ (lama dulu)</option>
                <option value="no-desc" @selected($urutan === 'no-desc')>No ↓ (terbaru dulu)</option>
                <option value="nama" @selected($urutan === 'nama')>Nama A–Z</option>
                <option value="nis" @selected($urutan === 'nis')>NIS</option>
            </select>
        </div>
        <label class="check">
            <input type="checkbox" name="terhapus" value="1" @checked($terhapus)>
            Tampilkan siswa terhapus
        </label>
        <div class="actions">
            <button class="btn" type="submit">Terapkan</button>
            <a class="btn btn-secondary" href="{{ route('academic.students.index', ['kolom' => $kolom]) }}">Reset</a>
        </div>
    </form>

    <section class="panel" x-data="studentDirectory({ isAdmin: @js(auth()->user()?->role === 'admn') })">
        <div class="panel-head">
            <h2>{{ $terhapus ? 'Siswa terhapus' : ($kolom === 'aktif' ? 'Siswa aktif' : 'Siswa non-aktif / lolos job') }}</h2>
            <div class="students-panel-tools">
                <span class="muted">{{ $students->total() }} siswa</span>
                <div class="view-toggle" role="group" aria-label="Tampilan tabel">
                    <button type="button" :class="! lengkap ? 'is-active' : ''" @click="lengkap = false">Ringkas</button>
                    <button type="button" :class="lengkap ? 'is-active' : ''" @click="lengkap = true">Semua Kolom</button>
                </div>
            </div>
        </div>

        <div class="table-scroll students-table-scroll">
            <table class="data-table students-table" x-show="! lengkap">
                <thead>
                    <tr>
                        <th>Identitas siswa</th>
                        <th>Kelas</th>
                        <th>Cabang</th>
                        <th class="center-col">Jenis kelamin</th>
                        <th>TTL &amp; alamat</th>
                        <th>No. telepon</th>
                        <th>Job</th>
                        <th class="center-col">Status</th>
                        <th class="center-col">Berkas</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        @php($docCount = collect([
                            $student->dok_pas_foto,
                            $student->dok_ktp,
                            $student->dok_akta,
                            $student->dok_ijazah,
                            $student->dok_surat_izin_ortu,
                            $student->dok_mcu1,
                        ])->filter()->count())
                        <tr>
                            <td>
                                <div class="student-identity">
                                    <span class="student-avatar {{ $student->jenis_kelamin?->value === 'Perempuan' ? 'is-female' : 'is-male' }}">
                                        {{ mb_strtoupper(mb_substr($student->nama, 0, 2)) }}
                                    </span>
                                    <div>
                                        @if($student->trashed())
                                            <strong>{{ $student->nama }}</strong>
                                            <span class="badge badge-danger">Terhapus</span>
                                        @else
                                            <button class="table-link" type="button" @click="show(@js([
                                                'id' => $student->id,
                                                'nis' => $student->nis,
                                                'nama' => $student->nama,
                                                'kelas' => $student->namaKelas(),
                                                'branch' => $student->branch?->nama,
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
                                        <div class="student-nis nis">{{ $student->nis }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="nowrap">
                                <strong>{{ $student->namaKelas() }}</strong>
                                @if($student->angkatan)
                                    <div class="muted">Angkatan {{ $student->angkatan }}</div>
                                @endif
                            </td>
                            <td class="nowrap">{{ $student->branch?->nama ?? '—' }}</td>
                            <td class="center-col nowrap">
                                <span class="badge {{ $student->jenis_kelamin?->value === 'Perempuan' ? 'badge-danger' : 'badge-ok' }}">
                                    {{ $student->jenis_kelamin?->label() ?? '—' }}
                                </span>
                            </td>
                            <td class="student-ttl">
                                <strong>{{ $student->ttl ?: '—' }}</strong>
                                <span class="muted" title="{{ $student->alamat }}">{{ \Illuminate\Support\Str::limit($student->alamat, 60) ?: '—' }}</span>
                            </td>
                            <td class="nowrap nis">{{ $student->no_hp ?: '—' }}</td>
                            <td>
                                @if($student->job?->jenis_pekerjaan)
                                    <strong>{{ $student->job->jenis_pekerjaan }}</strong>
                                    @if($student->job?->so)
                                        <div class="muted">{{ $student->job->so }}</div>
                                    @endif
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td class="center-col nowrap">
                                <span class="badge {{ $student->status?->value === 'Aktif' ? 'badge-ok' : ($student->status?->value === 'Lolos Job' ? 'badge-warn' : 'badge-muted') }}">
                                    {{ $student->status?->label() ?? '—' }}
                                </span>
                                @if($student->status_keberadaan)
                                    <div class="muted small">{{ $student->status_keberadaan->label() }}</div>
                                @endif
                            </td>
                            <td class="center-col nowrap">
                                @can('admin')
                                    <span class="badge {{ $docCount === 6 ? 'badge-ok' : ($docCount === 0 ? 'badge-muted' : 'badge-warn') }} nis">
                                        {{ $docCount }}/6
                                    </span>
                                @else
                                    <span class="muted">Terlindungi</span>
                                @endcan
                            </td>
                            <td class="actions-col nowrap">
                                @include('academic.students.partials.row-actions', ['student' => $student])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="empty">Tidak ada siswa yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <table class="data-table students-table students-table--full" x-show="lengkap" x-cloak>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama lengkap</th>
                        <th>Pas foto</th>
                        <th>NIS</th>
                        <th>Jenis kelamin</th>
                        <th>No. telepon</th>
                        <th>KTP</th>
                        <th>Akta</th>
                        <th>Ijazah</th>
                        <th>Surat izin ortu</th>
                        <th>MCU 1</th>
                        <th>TTL</th>
                        <th>Alamat</th>
                        <th>Tanggal masuk</th>
                        <th>Tanggal lulus job</th>
                        <th>Job</th>
                        <th>Status</th>
                        <th>LPK</th>
                        <th>Angkatan</th>
                        <th>No urut</th>
                        <th>Kelas</th>
                        <th>Cabang</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td class="nis">{{ $student->no_urut ?: '—' }}</td>
                            <td class="nowrap">
                                @if($student->trashed())
                                    <strong>{{ $student->nama }}</strong>
                                @else
                                    <button class="table-link" type="button" @click="show(@js([
                                        'id' => $student->id,
                                        'nis' => $student->nis,
                                        'nama' => $student->nama,
                                        'kelas' => $student->namaKelas(),
                                        'branch' => $student->branch?->nama,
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
                            <td>@include('academic.students.partials.doc-link', ['student' => $student, 'field' => 'dok_pas_foto'])</td>
                            <td class="nis nowrap">{{ $student->nis }}</td>
                            <td class="nowrap">{{ $student->jenis_kelamin?->label() ?? '—' }}</td>
                            <td class="nis nowrap">{{ $student->no_hp ?: '—' }}</td>
                            <td>@include('academic.students.partials.doc-link', ['student' => $student, 'field' => 'dok_ktp'])</td>
                            <td>@include('academic.students.partials.doc-link', ['student' => $student, 'field' => 'dok_akta'])</td>
                            <td>@include('academic.students.partials.doc-link', ['student' => $student, 'field' => 'dok_ijazah'])</td>
                            <td>@include('academic.students.partials.doc-link', ['student' => $student, 'field' => 'dok_surat_izin_ortu'])</td>
                            <td>@include('academic.students.partials.doc-link', ['student' => $student, 'field' => 'dok_mcu1'])</td>
                            <td class="nowrap">{{ $student->ttl ?: '—' }}</td>
                            <td class="student-address">{{ $student->alamat ?: '—' }}</td>
                            <td class="nowrap">{{ $student->tanggal_masuk?->format('d/m/Y') ?? '—' }}</td>
                            <td class="nowrap">{{ $student->tanggal_lulus_job?->format('d/m/Y') ?? '—' }}</td>
                            <td class="nowrap">{{ $student->job?->jenis_pekerjaan ?: '—' }}</td>
                            <td class="nowrap">{{ $student->status_keberadaan?->label() ?? $student->status?->label() ?? '—' }}</td>
                            <td class="nis">{{ $student->kode_lpk ?: '—' }}</td>
                            <td class="nis">{{ $student->angkatan ?: '—' }}</td>
                            <td class="nis">{{ $student->no_urut ?: '—' }}</td>
                            <td class="nowrap">{{ $student->namaKelas() }}</td>
                            <td class="nowrap">{{ $student->branch?->nama ?? '—' }}</td>
                            <td class="actions-col nowrap">
                                @include('academic.students.partials.row-actions', ['student' => $student])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="23" class="empty">Tidak ada siswa yang cocok dengan filter.</td>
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
                            <span class="nis" x-text="summary?.student?.nis || student?.nis"></span>
                            · <span x-text="summary?.student?.kelas || student?.kelas"></span>
                        </p>
                    </div>
                </div>
                <div class="ui-modal-head-tail">
                    <span class="job-status-pill" x-text="summary?.job?.status || student?.job || 'Belum Ikut'"></span>
                    <button class="ui-modal-close" type="button" @click="close()" aria-label="Tutup">&times;</button>
                </div>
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
                        </div>

                        <div class="identity-grid modal-identity">
                            <div><dt>Cabang</dt><dd x-text="summary.student.branch || student?.branch || '—'"></dd></div>
                            <div><dt>Status siswa</dt><dd x-text="summary.student.status || '—'"></dd></div>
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
