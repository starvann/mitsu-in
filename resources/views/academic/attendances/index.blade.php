<x-academic title="Kehadiran Harian">
    <div class="page-head">
        <div>
            <h1>Kehadiran Harian</h1>
            <p>Catat presensi siswa per tanggal. Pemindaian QR juga menulis ke daftar ini.</p>
        </div>
        <div class="actions">
            <a href="{{ route('academic.violations.index') }}#master-pelanggaran">Kelola jenis pelanggaran</a>
            <a class="btn btn-secondary" href="{{ route('academic.attendances.monthly', ['bulan' => $date->format('Y-m'), 'kelas_id' => $kelasId]) }}">Rekap Bulanan</a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('academic.attendances.index') }}">
        <div class="field">
            <label for="q">Cari siswa</label>
            <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Nama atau NIS">
        </div>
        <div class="field">
            <label for="tanggal">Tanggal</label>
            <input id="tanggal" type="date" name="tanggal" value="{{ $date->toDateString() }}">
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

    @include('academic.partials.attendance-status-tabs', ['tab' => $tab, 'routeName' => 'academic.attendances.index'])

    <section class="panel">
        <div class="panel-head">
            <h2>{{ $date->locale('id')->translatedFormat('l, j F Y') }}</h2>
            <span class="muted">{{ $students->count() }} siswa</span>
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
                            <th>Status</th>
                            <th>Catatan</th>
                            <th>Sumber</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php($record = $attendances[$student->id] ?? null)
                            <tr>
                                <td>
                                    <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                    <br><span class="muted nis">{{ $student->nis }}</span>
                                </td>
                                <td>
                                    <select name="status" form="attendance-{{ $student->id }}" required>
                                        <option value="">—</option>
                                        @foreach($statuses as $status)
                                            <option value="{{ $status->value }}" @selected($record?->status?->value === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="catatan" form="attendance-{{ $student->id }}"
                                           value="{{ $record?->catatan }}" maxlength="384" placeholder="Opsional">
                                </td>
                                <td>
                                    @if($record)
                                        <span class="badge {{ match($record->sumber?->value) { 'qr' => 'badge-ok', 'pengajuan' => 'badge-warn', 'manual' => 'badge-danger', default => 'badge-muted' } }}">
                                            {{ $record->sumber?->label() }}
                                        </span>
                                    @else
                                        <span class="muted">Belum dicatat</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <form id="attendance-{{ $student->id }}" class="inline-form" method="POST" action="{{ route('academic.attendances.upsert') }}">
                                            @csrf
                                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                                            <input type="hidden" name="tanggal" value="{{ $date->toDateString() }}">
                                        </form>
                                        <button class="btn btn-small" type="submit" form="attendance-{{ $student->id }}">Simpan</button>
                                        <button type="button" class="btn btn-secondary btn-small"
                                                data-student-id="{{ $student->id }}"
                                                data-student-name="{{ $student->nama }}"
                                                data-date="{{ $date->toDateString() }}"
                                                onclick="openAttendanceViolation(this.dataset.studentId, this.dataset.studentName, this.dataset.date)"
                                                @disabled($violationTypes->isEmpty())>Pelanggaran</button>
                                        @if($record)
                                            @can('admin')
                                                <form class="inline-form" method="POST" action="{{ route('academic.attendances.destroy', $record) }}"
                                                      onsubmit="return confirm('Hapus catatan presensi ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @include('academic.partials.violation-dialog')
</x-academic>
