<x-academic title="Rekap Kehadiran Bulanan">
    <div class="page-head">
        <div>
            <h1>Rekap Kehadiran Bulanan</h1>
            <p>Rekap otomatis dihitung dari presensi harian. Rekap manual menimpa otomatis sampai dikembalikan.</p>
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
            <span class="muted">{{ $students->total() }} siswa</span>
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
                                            @if($recap['sumber'] !== 'manual')
                                                <form class="inline-form" method="POST" action="{{ route('academic.attendances.monthly.snapshot') }}">
                                                    @csrf
                                                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                    <input type="hidden" name="bulan" value="{{ $month->format('Y-m') }}">
                                                    <button class="btn btn-secondary btn-small" type="submit">Jadikan Manual</button>
                                                </form>
                                            @else
                                                <form class="inline-form" method="POST" action="{{ route('academic.attendances.monthly.restore') }}">
                                                    @csrf
                                                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                    <input type="hidden" name="bulan" value="{{ $month->format('Y-m') }}">
                                                    <button class="btn btn-secondary btn-small" type="submit">Kembalikan Otomatis</button>
                                                </form>
                                            @endif

                                            @if($recap['sumber'] === 'manual')
                                                <button type="button" class="btn btn-secondary btn-small"
                                                        onclick="document.getElementById('recap-{{ $student->id }}').showModal()">
                                                    Ubah Rekap
                                                </button>
                                            @endif
                                        @else
                                            <span class="muted">Hanya baca</span>
                                        @endcan
                                    </div>

                                    @can('admin')
                                        @if($recap['sumber'] === 'manual')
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
                                        @endif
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
</x-academic>
