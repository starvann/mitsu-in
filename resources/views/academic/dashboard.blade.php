<x-academic title="Akademik">
    <div class="page-head">
        <div>
            <span class="eyebrow">Ringkasan</span>
            <h1>Dashboard Akademik</h1>
            <p>KPI dan grafik dihitung langsung dari database saat halaman dibuka. Klik batang grafik untuk melihat rincian.</p>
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
            <a class="btn btn-secondary" href="{{ route('academic.dashboard') }}">Reset</a>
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

    <div class="chart-grid" x-data="academicCharts()">
        @php
            $maxRegistration = max(1, max(array_column($registrationTrend['months'], 'value') ?: [1]));
        @endphp
        <section class="panel chart-wide">
            <div class="panel-head">
                <div>
                    <h2>Grafik Pendaftaran Siswa Baru per Bulan &amp; per Tahun</h2>
                    <p class="helper-text">Jumlah siswa baru per bulan dan akumulasi per tahun.</p>
                </div>
                <div class="chart-year-switch" aria-label="Pilih tahun pendaftaran">
                    @foreach($registrationTrend['years'] as $year => $count)
                        <a href="{{ route('academic.dashboard', array_filter(['kelas_id' => $kelasId, 'bulan' => $year.'-01'], fn ($value) => $value !== '')) }}"
                           class="{{ $year === $registrationTrend['year'] ? 'is-active' : '' }}"
                           aria-current="{{ $year === $registrationTrend['year'] ? 'true' : 'false' }}"
                           title="{{ $count }} siswa terdaftar pada {{ $year }}">
                            {{ $year }}
                            <span class="chart-year-count">{{ $count }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="registration-chart">
                @foreach($registrationTrend['months'] as $row)
                    <button type="button"
                            class="registration-col {{ $row['value'] === 0 ? 'is-empty' : '' }}"
                            @disabled($row['value'] === 0)
                            title="{{ $row['full'] }}: {{ $row['value'] }} siswa"
                            @if($row['value'] > 0)
                                @click="openDrill({title: 'Pendaftaran Siswa Baru', label: @js($row['full']), value: {{ $row['value'] }}, total: {{ $registrationTrend['total'] }}, href: null, note: 'Jumlah siswa dengan tanggal masuk pada bulan ini.'})"
                            @endif>
                        <span class="registration-value">{{ $row['value'] }}</span>
                        <span class="registration-track">
                            <span class="registration-fill" style="height: {{ max(4, (int) round($row['value'] / $maxRegistration * 100)) }}%"></span>
                        </span>
                        <span class="registration-label">{{ $row['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="chart-foot">
                <span>Total {{ number_format($registrationTrend['total'], 0, ',', '.') }} siswa pada {{ $registrationTrend['year'] }}</span>
                <span>Klik batang untuk rincian</span>
            </div>
        </section>

        @php
            $classTotal = array_sum($classDistribution);
        @endphp
        <section class="panel">
            <div class="panel-head"><h2>Distribusi per Kelas</h2></div>
            @php
                $max = max(array_values($classDistribution) ?: [1]);
            @endphp
            @forelse($classDistribution as $label => $value)
                @php
                    $class = $classes->firstWhere('nama', $label);
                    $classHref = match (true) {
                        $label === 'Belum Ada Kelas' => route('academic.students.index', ['kelas_id' => 'none']),
                        $class !== null => route('academic.students.index', ['kelas_id' => $class->id]),
                        default => null,
                    };
                @endphp
                <button type="button" class="bar-row bar-row-click"
                        @click="openDrill({title: 'Distribusi per Kelas', label: @js($label), value: {{ $value }}, total: {{ $classTotal }}, href: @js($classHref), note: 'Klik tombol di bawah untuk membuka daftar siswa pada kelas ini.'})">
                    <span class="bar-label">{{ $label }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $value }}</span>
                </button>
            @empty
                <p class="ui-empty">Belum ada data.</p>
            @endforelse
            <span class="chart-hint">Klik batang untuk rincian</span>
        </section>

        @php
            $statusTotal = array_sum($statusDistribution);
        @endphp
        <section class="panel">
            <div class="panel-head"><h2>Status Siswa</h2></div>
            @php
                $max = max(array_values($statusDistribution) ?: [1]);
            @endphp
            @foreach($statusDistribution as $label => $value)
                @php
                    $statusHref = in_array($label, ['Aktif', 'Non Aktif', 'Keluar', 'Lolos Job'], true) ? route('academic.students.index', ['status' => $label]) : null;
                @endphp
                <button type="button" class="bar-row bar-row-click"
                        @click="openDrill({title: 'Status Siswa', label: @js($label), value: {{ $value }}, total: {{ $statusTotal }}, href: @js($statusHref), note: 'Rincian status siswa pada lingkup filter saat ini.'})">
                    <span class="bar-label">{{ $label }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $value }}</span>
                </button>
            @endforeach
            <span class="chart-hint">Klik batang untuk rincian</span>
        </section>

        @php
            $jftTotal = array_sum($jftDistribution);
        @endphp
        <section class="panel">
            <div class="panel-head"><h2>Kategori JFT</h2></div>
            @php
                $max = max(array_values($jftDistribution) ?: [1]);
            @endphp
            @foreach($jftDistribution as $label => $value)
                <button type="button" class="bar-row bar-row-click"
                        @click="openDrill({title: 'Kategori JFT', label: @js($label), value: {{ $value }}, total: {{ $jftTotal }}, href: @js(route('academic.achievements.index')), note: 'Kelola capaian JFT dan job pada halaman JFT & Job.'})">
                    <span class="bar-label">{{ $label }}</span>
                    <span class="bar-track"><span class="bar-fill {{ $label === 'A2' ? 'bar-ok' : '' }}" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $value }}</span>
                </button>
            @endforeach
            <p class="helper-text">{{ $jftCount }} siswa memiliki data JFT.</p>
        </section>

        @php
            $jobTotal = array_sum($jobDistribution);
        @endphp
        <section class="panel">
            <div class="panel-head"><h2>Funnel Status Job</h2></div>
            @php
                $max = max(array_values($jobDistribution) ?: [1]);
            @endphp
            @foreach($jobDistribution as $label => $value)
                <button type="button" class="bar-row bar-row-click"
                        @click="openDrill({title: 'Funnel Status Job', label: @js($label), value: {{ $value }}, total: {{ $jobTotal }}, href: @js(route('academic.achievements.index')), note: 'Kelola status job siswa pada halaman JFT & Job.'})">
                    <span class="bar-label">{{ $label }}</span>
                    <span class="bar-track"><span class="bar-fill {{ $label === 'Lolos Job' ? 'bar-ok' : '' }}" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $value }}</span>
                </button>
            @endforeach
            <span class="chart-hint">Klik batang untuk rincian</span>
        </section>

        <section class="panel chart-wide" x-data="{ jobView: 'pekerjaan' }">
            <div class="panel-head">
                <div>
                    <h2>Grafik Siswa Lolos Job</h2>
                    <p class="helper-text">{{ number_format($lolosJobBreakdown['total'], 0, ',', '.') }} siswa lolos job.</p>
                </div>
                <div class="chart-tabs" role="tablist" aria-label="Kelompok grafik lolos job">
                    <button type="button" class="chart-tab" :class="{ 'is-active': jobView === 'pekerjaan' }" @click="jobView = 'pekerjaan'" :aria-selected="jobView === 'pekerjaan'">Jenis Pekerjaan</button>
                    <button type="button" class="chart-tab" :class="{ 'is-active': jobView === 'kelamin' }" @click="jobView = 'kelamin'" :aria-selected="jobView === 'kelamin'">Jenis Kelamin</button>
                    <button type="button" class="chart-tab" :class="{ 'is-active': jobView === 'so' }" @click="jobView = 'so'" :aria-selected="jobView === 'so'">Lembaga SO</button>
                </div>
            </div>

            @if($lolosJobBreakdown['total'] === 0)
                <p class="ui-empty">Belum ada siswa berstatus Lolos Job.</p>
            @else
                @foreach(['pekerjaan' => 'Jenis Pekerjaan', 'kelamin' => 'Jenis Kelamin', 'so' => 'Lembaga SO'] as $key => $label)
                    <div x-show="jobView === '{{ $key }}'" x-cloak class="chart-scroll">
                        @foreach($lolosJobBreakdown[$key] as $item => $value)
                            @php
                                $percent = $lolosJobBreakdown['total'] > 0 ? (int) round($value / $lolosJobBreakdown['total'] * 100) : 0;
                            @endphp
                            <button type="button" class="bar-row bar-row-click"
                                    @click="openDrill({title: 'Siswa Lolos Job', label: @js($label.': '.$item), value: {{ $value }}, total: {{ $lolosJobBreakdown['total'] }}, href: null, note: 'Rincian siswa lolos job berdasarkan {{ strtolower($label) }}.'})">
                                <span class="bar-label">{{ $item }}</span>
                                <span class="bar-track"><span class="bar-fill bar-ok" style="width: {{ max(4, $percent) }}%"></span></span>
                                <span class="bar-value">{{ $value }} <span class="muted">({{ $percent }}%)</span></span>
                            </button>
                        @endforeach
                    </div>
                @endforeach
            @endif
            <span class="chart-hint">Klik batang untuk rincian</span>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Tren Kehadiran 6 Bulan</h2></div>
            @php
                $max = max(array_map(fn ($row) => $row['value'] ?? 0, $attendanceTrend) ?: [1]);
            @endphp
            @foreach($attendanceTrend as $row)
                @php
                    $trendValue = $row['value'] ?? 0;
                @endphp
                <button type="button" class="bar-row bar-row-click"
                        @click="openDrill({title: 'Tren Kehadiran', label: @js($row['label']), value: {{ $trendValue }}, total: 100, href: null, note: 'Persentase kehadiran dihitung dari rekap kehadiran pada bulan tersebut.'})">
                    <span class="bar-label">{{ $row['label'] }}</span>
                    <span class="bar-track"><span class="bar-fill {{ $trendValue >= 75 ? 'bar-ok' : '' }}" style="width: {{ $max > 0 ? round($trendValue / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $row['value'] !== null ? $row['value'].'%' : '—' }}</span>
                </button>
            @endforeach
            <span class="chart-hint">Klik batang untuk rincian</span>
        </section>

        @php
            $violationTotal = array_sum(array_column($topViolations, 'value'));
        @endphp
        <section class="panel">
            <div class="panel-head"><h2>5 Pelanggaran Terbanyak</h2></div>
            @php
                $max = max(array_map(fn ($row) => $row['value'], $topViolations) ?: [1]);
            @endphp
            @forelse($topViolations as $row)
                <button type="button" class="bar-row bar-row-click"
                        @click="openDrill({title: 'Pelanggaran Terbanyak', label: @js($row['label']), value: {{ $row['value'] }}, total: {{ $violationTotal }}, href: @js(route('academic.violations.index', ['q' => $row['label']])), note: 'Nilai adalah total poin pelanggaran yang dihitung. Klik tombol untuk membuka catatan terkait.'})">
                    <span class="bar-label">{{ $row['label'] }}</span>
                    <span class="bar-track"><span class="bar-fill bar-danger" style="width: {{ $max > 0 ? round($row['value'] / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $row['value'] }}</span>
                </button>
            @empty
                <p class="ui-empty">Belum ada pelanggaran.</p>
            @endforelse
            <span class="chart-hint">Klik batang untuk rincian</span>
        </section>

        <div class="ui-modal" x-show="open" x-cloak @keydown.escape.window="close()" @click.self="close()">
            <div class="ui-modal-panel" role="dialog" aria-modal="true" :aria-label="drill?.title || 'Rincian grafik'">
                <div class="ui-modal-head">
                    <div>
                        <h3 x-text="drill?.title || 'Rincian grafik'"></h3>
                        <p x-text="drill?.label"></p>
                    </div>
                    <button class="ui-modal-close" type="button" @click="close()" aria-label="Tutup">&times;</button>
                </div>
                <div class="ui-modal-body">
                    <div class="ui-modal-stat">
                        <div><span>Nilai</span><strong x-text="drill?.value ?? '—'"></strong></div>
                        <div><span>Total</span><strong x-text="drill?.total ?? '—'"></strong></div>
                        <div><span>Proporsi</span><strong x-text="percent + '%'"></strong></div>
                    </div>
                    <div class="bar-track" style="height:16px"><span class="bar-fill" :style="'width:' + percent + '%'"></span></div>
                    <p class="ui-helper" style="margin-top:14px" x-text="drill?.note"></p>
                    <template x-if="drill?.href">
                        <a class="ui-btn ui-btn-primary" style="margin-top:16px" :href="drill.href">Buka daftar terkait</a>
                    </template>
                </div>
            </div>
        </div>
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

    <script>
        function academicCharts() {
            return {
                open: false,
                drill: null,
                openDrill(payload) {
                    this.drill = payload;
                    this.open = true;
                    document.body.style.overflow = 'hidden';
                },
                close() {
                    this.open = false;
                    document.body.style.overflow = '';
                },
                get percent() {
                    if (!this.drill || !this.drill.total) {
                        return 0;
                    }
                    return Math.round((this.drill.value / this.drill.total) * 100);
                },
            };
        }
    </script>
</x-academic>
