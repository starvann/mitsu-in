<x-academic title="Rekap Kehadiran Bulanan">
    <div class="page-head">
        <div>
            <h1>Rekap Kehadiran Bulanan</h1>
            <p>Rekap bulanan default manual. Nilai awal diambil dari hari kerja dan presensi harian, lalu bisa disunting staf. Kembalikan ke otomatis kapan saja.</p>
        </div>
        <div class="actions">
            <a href="{{ route('academic.violations.index') }}#master-pelanggaran">Kelola jenis pelanggaran</a>
            <a class="btn btn-secondary" href="{{ route('academic.attendances.index', ['tanggal' => now()->toDateString(), 'kelas_id' => $kelasId]) }}">Kehadiran Harian</a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('academic.attendances.monthly') }}">
        <div class="field">
            <label for="q">Cari siswa</label>
            <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Nama atau NIS">
        </div>
        <div class="field">
            <label for="bulan">Bulan</label>
            <input id="bulan" type="month" name="bulan" value="{{ $month->format('Y-m') }}">
        </div>
        <div class="field">
            <label for="kelas_id">Kelas</label>
            <select id="kelas_id" name="kelas_id" data-searchable>
                <option value="all" @selected($kelasId === 'all')>Semua kelas</option>
                <option value="none" @selected($kelasId === 'none')>Tanpa kelas</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) $class->id === $kelasId)>{{ $class->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="actions">
            <button class="btn btn-secondary" type="submit">Terapkan</button>
        </div>
    </form>

    @include('academic.partials.attendance-status-tabs', ['tab' => $tab, 'routeName' => 'academic.attendances.monthly'])

    @php($violationDate = $month->isSameMonth(now()) ? now()->toDateString() : $month->copy()->endOfMonth()->toDateString())

    <section class="panel">
        <div class="panel-head">
            <h2>{{ $month->locale('id')->translatedFormat('F Y') }}</h2>
            <div class="row-actions">
                <span class="muted">{{ $students->total() }} siswa</span>
                @can('admin')
                    <button type="button" class="ui-icon-btn action-popover-trigger"
                            popovertarget="bulk-monthly-actions"
                            aria-label="Aksi rekap untuk semua siswa" title="Aksi rekap untuk semua siswa">
                        <img src="{{ url('assets/icons/ellipsis-vertical.svg') }}" alt="">
                    </button>
                    <div id="bulk-monthly-actions" popover class="action-popover-menu">
                        <button type="button" class="action-popover-item"
                                onclick="this.closest('[popover]').hidePopover(); document.getElementById('bulk-manual').showModal()">Jadikan semua manual</button>
                        <button type="button" class="action-popover-item"
                                onclick="this.closest('[popover]').hidePopover(); document.getElementById('bulk-auto').showModal()">Jadikan semua otomatis</button>
                    </div>
                @endcan
            </div>
        </div>

        @if($students->isEmpty())
            <p class="empty">
                {{ $tab === 'aktif' ? 'Tidak ada siswa aktif pada pilihan kelas ini.' : 'Tidak ada siswa nonaktif pada pilihan kelas ini.' }}
            </p>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th class="num-col">Total Hari</th>
                            <th class="num-col">Hadir</th>
                            <th class="num-col">Sakit</th>
                            <th class="num-col">Izin</th>
                            <th class="num-col">Darurat</th>
                            <th class="num-col">Alpha</th>
                            <th class="num-col">%</th>
                            <th>Sumber</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php($recap = $recaps[$student->id])
                            <tr>
                                <td>
                                    <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                    <br><span class="muted nis">{{ $student->nis }}</span>
                                </td>
                                <td class="num-col">{{ $recap['total_hari'] }}</td>
                                <td class="num-col">{{ $recap['hadir'] }}</td>
                                <td class="num-col">{{ $recap['sakit'] }}</td>
                                <td class="num-col">{{ $recap['izin'] }}</td>
                                <td class="num-col">{{ $recap['darurat'] }}</td>
                                <td class="num-col">{{ $recap['alpha'] }}</td>
                                <td class="num-col">
                                    <span class="badge {{ $recap['persen'] >= 75 ? 'badge-ok' : ($recap['persen'] >= 50 ? 'badge-warn' : 'badge-danger') }}">
                                        {{ $recap['persen'] }}%
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $recap['sumber'] === 'manual' ? 'badge-warn' : ($recap['sumber'] === 'otomatis' ? 'badge-ok' : 'badge-muted') }}">
                                        {{ ucfirst($recap['sumber']) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <button type="button" class="btn btn-secondary btn-small"
                                                data-student-id="{{ $student->id }}"
                                                data-student-name="{{ $student->nama }}"
                                                data-date="{{ $violationDate }}"
                                                onclick="openAttendanceViolation(this.dataset.studentId, this.dataset.studentName, this.dataset.date)"
                                                @disabled($violationTypes->isEmpty())>Pelanggaran</button>

                                        @can('admin')
                                            <button type="button" class="btn btn-secondary btn-small"
                                                    onclick="document.getElementById('recap-{{ $student->id }}').showModal()">
                                                Ubah Rekap
                                            </button>
                                            <button type="button" class="ui-icon-btn action-popover-trigger"
                                                    popovertarget="monthly-row-actions-{{ $student->id }}"
                                                    aria-label="Aksi lainnya untuk {{ $student->nama }}"
                                                    title="Aksi lainnya">
                                                <img src="{{ url('assets/icons/ellipsis-vertical.svg') }}" alt="">
                                            </button>
                                            <div id="monthly-row-actions-{{ $student->id }}" popover class="action-popover-menu">
                                                <form class="inline-form" method="POST" action="{{ $recap['sumber'] === 'manual' ? route('academic.attendances.monthly.restore') : route('academic.attendances.monthly.snapshot') }}">
                                                    @csrf
                                                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                    <input type="hidden" name="bulan" value="{{ $month->format('Y-m') }}">
                                                    <button class="action-popover-item" type="submit">{{ $recap['sumber'] === 'manual' ? 'Kembalikan Otomatis' : 'Jadikan Manual' }}</button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="muted">Hanya baca</span>
                                        @endcan
                                    </div>

                                    @can('admin')
                                        <dialog id="recap-{{ $student->id }}" class="ui-dialog">
                                            <form method="POST" action="{{ route('academic.attendances.monthly.save') }}">
                                                @csrf
                                                <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                <input type="hidden" name="bulan" value="{{ $month->format('Y-m') }}">
                                                <div class="ui-dialog-head">
                                                    <div>
                                                        <h2>Ubah Rekap Manual</h2>
                                                        <p>{{ $student->nama }} · {{ $month->locale('id')->translatedFormat('F Y') }}</p>
                                                    </div>
                                                    <button type="button" class="ui-modal-close" aria-label="Tutup"
                                                            onclick="this.closest('dialog').close()">&times;</button>
                                                </div>
                                                <div class="ui-dialog-body">
                                                    <p class="helper-text">
                                                        {{ $recap['hari_kerja'] }} hari kerja · {{ $recap['hari_libur'] }} hari libur · {{ $recap['baris_harian'] }} baris presensi harian.
                                                    </p>
                                                    <div class="form-grid compact-grid">
                                                        <div class="field">
                                                            <label>Total hari</label>
                                                            <input type="number" name="total_hari" min="0" max="31" value="{{ $recap['total_hari'] }}" required>
                                                        </div>
                                                        <div class="field">
                                                            <label>Hadir</label>
                                                            <input type="number" name="hadir" min="0" max="31" value="{{ $recap['hadir'] }}" required>
                                                        </div>
                                                        <div class="field">
                                                            <label>Sakit</label>
                                                            <input type="number" name="sakit" min="0" max="31" value="{{ $recap['sakit'] }}" required>
                                                        </div>
                                                        <div class="field">
                                                            <label>Izin</label>
                                                            <input type="number" name="izin" min="0" max="31" value="{{ $recap['izin'] }}" required>
                                                        </div>
                                                        <div class="field">
                                                            <label>Darurat</label>
                                                            <input type="number" name="darurat" min="0" max="31" value="{{ $recap['darurat'] }}" required>
                                                        </div>
                                                        <div class="field">
                                                            <label>Alpha</label>
                                                            <input type="number" name="alpha" min="0" max="31" value="{{ $recap['alpha'] }}" required>
                                                        </div>
                                                        <div class="field field-wide">
                                                            <label>Catatan</label>
                                                            <input type="text" name="catatan" maxlength="384" value="{{ $recap['catatan'] ?? '' }}">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="ui-dialog-foot">
                                                    <button type="button" class="btn btn-secondary" onclick="this.closest('dialog').close()">Batal</button>
                                                    <button class="btn" type="submit">Simpan Manual</button>
                                                </div>
                                            </form>
                                        </dialog>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('academic.partials.pagination', ['paginator' => $students])
        @endif
    </section>

    @include('academic.partials.violation-dialog')

    @can('admin')
        @php($bulkFilters = ['bulan' => $month->format('Y-m'), 'kelas_id' => $kelasId, 'tab' => $tab, 'q' => $keyword])
        @foreach([
            ['id' => 'bulk-manual', 'route' => 'academic.attendances.monthly.bulk-manual', 'label' => 'Jadikan semua manual', 'note' => 'Rekap otomatis pada filter ini akan dibekukan sebagai nilai manual yang bisa disunting.'],
            ['id' => 'bulk-auto', 'route' => 'academic.attendances.monthly.bulk-auto', 'label' => 'Jadikan semua otomatis', 'note' => 'Baris manual pada filter ini akan dihapus, sehingga rekap kembali dihitung dari presensi harian.'],
        ] as $bulk)
            <dialog id="{{ $bulk['id'] }}" class="ui-dialog">
                <form method="POST" action="{{ route($bulk['route']) }}">
                    @csrf
                    @foreach($bulkFilters as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <div class="ui-dialog-head">
                        <div>
                            <h2>{{ $bulk['label'] }}</h2>
                            <p>{{ $students->total() }} siswa · {{ $month->locale('id')->translatedFormat('F Y') }}</p>
                        </div>
                        <button type="button" class="ui-modal-close" aria-label="Tutup"
                                onclick="this.closest('dialog').close()">&times;</button>
                    </div>
                    <div class="ui-dialog-body">
                        <p class="helper-text">{{ $bulk['note'] }}</p>
                    </div>
                    <div class="ui-dialog-foot">
                        <button type="button" class="btn btn-secondary" onclick="this.closest('dialog').close()">Batal</button>
                        <button class="btn" type="submit">{{ $bulk['label'] }}</button>
                    </div>
                </form>
            </dialog>
        @endforeach
    @endcan
</x-academic>
