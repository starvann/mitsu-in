<x-academic title="Akademik">
    <div class="page-head">
        <div>
            <h1>Dashboard Akademik</h1>
            <p>KPI dan grafik dihitung langsung dari database saat halaman dibuka.</p>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('academic.assessments.index') }}">Input Nilai</a>
            <a class="btn btn-secondary" href="{{ route('academic.reports.class') }}">Rekap Kelas</a>
            @can('admin')
                <a class="btn btn-secondary" href="{{ route('academic.students.import.form') }}">Impor Siswa</a>
            @endcan
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('academic.dashboard') }}">
        <div class="field">
            <label for="kelas_id">Kelas</label>
            <select id="kelas_id" name="kelas_id">
                <option value="">Semua kelas</option>
                <option value="none" @selected($kelasId === 'none')>Tanpa kelas</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) $class->id === $kelasId)>{{ $class->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="bulan">Bulan</label>
            <input id="bulan" type="month" name="bulan" value="{{ $month->format('Y-m') }}">
        </div>
        <div class="actions">
            <button class="btn btn-secondary" type="submit">Terapkan</button>
        </div>
    </form>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-label">Total Siswa</span>
            <strong class="stat-value">{{ number_format($totalStudents, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Siswa Aktif</span>
            <strong class="stat-value">{{ number_format($activeStudents, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Job Lolos</span>
            <strong class="stat-value">{{ number_format($jobLolos, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Kehadiran {{ $month->locale('id')->translatedFormat('M Y') }}</span>
            <strong class="stat-value">{{ $attendancePercent !== null ? $attendancePercent.'%' : '—' }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Total Poin Pelanggaran</span>
            <strong class="stat-value">{{ number_format($totalPoints, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">JFT ≥ 200</span>
            <strong class="stat-value">{{ $jftPercent !== null ? $jftPercent.'%' : '—' }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Kelas</span>
            <strong class="stat-value">{{ number_format($totalClasses, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Periode Berjalan</span>
            <strong class="stat-value">{{ number_format($openPeriods, 0, ',', '.') }}</strong>
        </div>
    </div>

    <div class="chart-grid">
        <section class="panel">
            <div class="panel-head"><h2>Distribusi per Kelas</h2></div>
            @php($max = max(array_values($classDistribution) ?: [1]))
            @forelse($classDistribution as $label => $value)
                <div class="bar-row">
                    <span class="bar-label">{{ $label }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $value }}</span>
                </div>
            @empty
                <p class="muted">Belum ada data.</p>
            @endforelse
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Status Siswa</h2></div>
            @php($max = max(array_values($statusDistribution) ?: [1]))
            @foreach($statusDistribution as $label => $value)
                <div class="bar-row">
                    <span class="bar-label">{{ $label }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $value }}</span>
                </div>
            @endforeach
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Kategori JFT</h2></div>
            @php($max = max(array_values($jftDistribution) ?: [1]))
            @foreach($jftDistribution as $label => $value)
                <div class="bar-row">
                    <span class="bar-label">{{ $label }}</span>
                    <span class="bar-track"><span class="bar-fill {{ $label === 'A2' ? 'bar-ok' : '' }}" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $value }}</span>
                </div>
            @endforeach
            <p class="helper-text">{{ $jftCount }} siswa memiliki data JFT.</p>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Funnel Status Job</h2></div>
            @php($max = max(array_values($jobDistribution) ?: [1]))
            @foreach($jobDistribution as $label => $value)
                <div class="bar-row">
                    <span class="bar-label">{{ $label }}</span>
                    <span class="bar-track"><span class="bar-fill {{ $label === 'Lolos Job' ? 'bar-ok' : '' }}" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $value }}</span>
                </div>
            @endforeach
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Tren Kehadiran 6 Bulan</h2></div>
            @php($max = max(array_map(fn ($row) => $row['value'] ?? 0, $attendanceTrend) ?: [1]))
            @foreach($attendanceTrend as $row)
                <div class="bar-row">
                    <span class="bar-label">{{ $row['label'] }}</span>
                    <span class="bar-track"><span class="bar-fill {{ ($row['value'] ?? 0) >= 75 ? 'bar-ok' : '' }}" style="width: {{ $max > 0 ? round(($row['value'] ?? 0) / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $row['value'] !== null ? $row['value'].'%' : '—' }}</span>
                </div>
            @endforeach
        </section>

        <section class="panel">
            <div class="panel-head"><h2>5 Pelanggaran Terbanyak</h2></div>
            @php($max = max(array_map(fn ($row) => $row['value'], $topViolations) ?: [1]))
            @forelse($topViolations as $row)
                <div class="bar-row">
                    <span class="bar-label">{{ $row['label'] }}</span>
                    <span class="bar-track"><span class="bar-fill bar-danger" style="width: {{ $max > 0 ? round($row['value'] / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $row['value'] }}</span>
                </div>
            @empty
                <p class="muted">Belum ada pelanggaran.</p>
            @endforelse
        </section>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Siswa terbaru</h2>
            <a href="{{ route('academic.students.index') }}">Lihat semua</a>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentStudents as $student)
                        <tr>
                            <td>{{ $student->nis }}</td>
                            <td><a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a></td>
                            <td>{{ $student->namaKelas() }}</td>
                            <td><span class="badge badge-{{ $student->status?->value === 'Aktif' ? 'ok' : 'muted' }}">{{ $student->status?->label() }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">Belum ada data siswa. Mulai dari impor backup atau tambah manual.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-academic>
