<x-academic title="Akademik">
    <div x-data="academicCharts(@js($drilldownStudents))">
    <div class="interactive-banner" role="status">
        <strong>Grafik Interaktif Aktif</strong>
        <span>Klik batang, kartu statistik, atau kategori untuk membuka daftar siswa dan kelas.</span>
        <span class="interactive-total">Total: {{ number_format($totalStudents, 0, ',', '.') }} siswa terdaftar</span>
    </div>

    <div class="stat-grid">
        <button type="button" class="stat-card stat-card-click" @click="openDrill({title: 'Keseluruhan Siswa', label: 'Semua siswa', value: {{ $totalStudents }}, total: {{ $totalStudents }}, students: directory})">
            <span class="stat-label">Keseluruhan Siswa</span>
            <strong class="stat-value">{{ number_format($totalStudents, 0, ',', '.') }}</strong>
        </button>
        <button type="button" class="stat-card stat-card-click" @click="openDrill({title: 'Siswa Aktif', label: 'Status Aktif', value: {{ $activeStudents }}, total: {{ $totalStudents }}, students: directory.filter(student => student.status === 'Aktif')})">
            <span class="stat-label">Siswa Aktif</span>
            <strong class="stat-value">{{ number_format($activeStudents, 0, ',', '.') }}</strong>
        </button>
        <button type="button" class="stat-card stat-card-click" @click="openDrill({title: 'Lolos Job Jepang', label: 'Siswa lolos job', value: {{ $jobLolos }}, total: {{ $totalStudents }}, students: directory.filter(student => student.status === 'Lolos Job' || student.jobStatus === 'Lolos Job')})">
            <span class="stat-label">Lolos Job Jepang</span>
            <strong class="stat-value">{{ number_format($jobLolos, 0, ',', '.') }}</strong>
        </button>
        <button type="button" class="stat-card stat-card-click" @click="openDrill({title: 'Lolos JFT A2', label: 'Nilai JFT 200–250', value: {{ $jftA2Count }}, total: {{ $totalStudents }}, students: directory.filter(student => student.jft >= 200)})">
            <span class="stat-label">Lolos JFT A2</span>
            <strong class="stat-value">{{ number_format($jftA2Count, 0, ',', '.') }}</strong>
        </button>
    </div>

    <div class="chart-grid">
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
                                @click="openDrill({title: 'Pendaftaran Siswa Baru', label: @js($row['full']), value: {{ $row['value'] }}, total: {{ $registrationTrend['total'] }}, students: directory.filter(student => student.regYm === @js($row['ym']))})"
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

        <section class="panel chart-wide" x-data="{ jobView: 'pekerjaan' }">
            <div class="panel-head">
                <div><h2>Grafik Siswa Lolos Job</h2><p class="helper-text">{{ number_format($lolosJobBreakdown['total'], 0, ',', '.') }} siswa lolos job.</p></div>
                <div class="chart-tabs" role="tablist">
                    <button type="button" class="chart-tab" :class="{ 'is-active': jobView === 'pekerjaan' }" @click="jobView = 'pekerjaan'">Jenis Pekerjaan</button>
                    <button type="button" class="chart-tab" :class="{ 'is-active': jobView === 'kelamin' }" @click="jobView = 'kelamin'">Jenis Kelamin</button>
                    <button type="button" class="chart-tab" :class="{ 'is-active': jobView === 'so' }" @click="jobView = 'so'">Lembaga SO</button>
                </div>
            </div>
            @foreach(['pekerjaan' => 'Jenis Pekerjaan', 'kelamin' => 'Jenis Kelamin', 'so' => 'Lembaga SO'] as $key => $label)
                <div x-show="jobView === '{{ $key }}'" x-cloak class="chart-scroll">
                    @foreach($lolosJobBreakdown[$key] as $item => $value)
                        @php
                            $percent = $lolosJobBreakdown['total'] ? round($value / $lolosJobBreakdown['total'] * 100) : 0;
                            $filter = match ($key) {
                                'kelamin' => "student.gender === '.$item.'",
                                'so' => "(student.so ?? 'Tanpa SO') === '.$item.'",
                                default => "(student.job ?? 'Belum diisi') === '.$item.'",
                            };
                        @endphp
                        <button type="button" class="bar-row bar-row-click" @click="openDrill({title: 'Siswa Lolos Job', label: @js($label.': '.$item), value: {{ $value }}, total: {{ $lolosJobBreakdown['total'] }}, students: directory.filter(student => {{ $filter }})})">
                            <span class="bar-label">{{ $item }}</span><span class="bar-track"><span class="bar-fill bar-ok" style="width: {{ max(4, $percent) }}%"></span></span><span class="bar-value">{{ $value }} <span class="muted">({{ $percent }}%)</span></span>
                        </button>
                    @endforeach
                </div>
            @endforeach
        </section>

        @php
            $jftTotal = array_sum($jftDistribution);
        @endphp
        <section class="panel chart-wide">
            <div class="panel-head"><h2>Grafik Distribusi &amp; Kelulusan Ujian JFT-Basic A2</h2></div>
            @php
                $max = max(array_values($jftDistribution) ?: [1]);
            @endphp
            <div class="jft-cards">
                @foreach(['Bawah A1' => '0–144', 'A1' => '145–174', 'A2.1' => '175–199', 'A2' => '200–250'] as $label => $range)
                    <button type="button" class="jft-card jft-{{ str_replace(['.', ' '], '-', strtolower($label)) }}" @click="openDrill({title: 'Kategori JFT', label: @js($label.' ('.$range.')'), value: {{ $jftDistribution[$label] ?? 0 }}, total: {{ $jftTotal }}, students: directory.filter(student => student.jftLevel === @js($label))})">
                        <strong>{{ $jftDistribution[$label] ?? 0 }}</strong><span>{{ $label }}</span><small>{{ $range }}</small>
                    </button>
                @endforeach
            </div>
            <p class="helper-text">{{ $jftCount }} siswa memiliki data JFT.</p>
        </section>

        @php
            $statusTotal = array_sum($statusDistribution);
        @endphp
        <section class="panel chart-wide">
            <div class="panel-head"><h2>Status Siswa</h2></div>
            @php
                $max = max(array_values($statusDistribution) ?: [1]);
            @endphp
            @foreach($statusDistribution as $label => $value)
                @php
                    $statusHref = in_array($label, ['Aktif', 'Non Aktif', 'Keluar', 'Lolos Job'], true) ? route('academic.students.index', ['status' => $label]) : null;
                @endphp
                <button type="button" class="bar-row bar-row-click"
                        @click="openDrill({title: 'Status Siswa', label: @js($label), value: {{ $value }}, total: {{ $statusTotal }}, students: directory.filter(student => student.status === @js($label)), href: @js($statusHref)})">
                    <span class="bar-label">{{ $label }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $value }}</span>
                </button>
            @endforeach
            <span class="chart-hint">Klik batang untuk rincian</span>
        </section>

        @php
            $classTotal = array_sum($classDistribution);
        @endphp
        <section class="panel chart-wide">
            <div class="panel-head"><h2>Grafik Keseluruhan Siswa per Kelas</h2></div>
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
                        @click="openDrill({title: 'Grafik Keseluruhan Siswa per Kelas', label: @js($label), value: {{ $value }}, total: {{ $classTotal }}, students: directory.filter(student => student.kelas === @js($label)), href: @js($classHref)})">
                    <span class="bar-label">{{ $label }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ $max > 0 ? round($value / $max * 100) : 0 }}%"></span></span>
                    <span class="bar-value">{{ $value }}</span>
                </button>
            @empty
                <p class="ui-empty">Belum ada data.</p>
            @endforelse
            <span class="chart-hint">Klik batang untuk rincian</span>
        </section>

        <div class="ui-modal" x-show="open" x-cloak @keydown.escape.window="close()" @click.self="close()">
            <div class="ui-modal-panel" role="dialog" aria-modal="true" :aria-label="drill?.title || 'Rincian grafik'">
                <div class="ui-modal-head">
                    <div>
                        <h3 x-text="drill?.title || 'Rincian grafik'"></h3>
                        <p x-text="drill?.label"></p>
                        <template x-if="drill?.students">
                            <span class="ui-modal-count" x-text="drill.students.length + ' siswa'"></span>
                        </template>
                    </div>
                    <button class="ui-modal-close" type="button" @click="close()" aria-label="Tutup">&times;</button>
                </div>
                <div class="ui-modal-body">
                    <template x-if="drill?.students">
                        <div class="drilldown-students">
                            <template x-for="student in drill.students" :key="student.id">
                                <article class="drilldown-student">
                                    <div class="drilldown-init" x-text="student.nama.split(' ').map(word => word[0]).slice(0, 2).join('')"></div>
                                    <strong x-text="student.nama"></strong>
                                    <span><span class="nis" x-text="student.nis"></span><span x-text="' · ' + student.kelas"></span></span>
                                    <span x-text="student.gender + ' · ' + student.status"></span>
                                    <span x-text="'Rata-rata ujian: ' + (student.rata2 ?? '—')"></span>
                                    <span x-text="'JFT: ' + (student.jft ?? '0') + ' (' + student.jftLabel + ')'"></span>
                                    <span x-text="'Job / SO: ' + (student.job ?? '—') + ' (' + (student.so ?? '—') + ')'"></span>
                                    <span x-text="'WA: ' + (student.wa ?? '—') + ' · ' + (student.sekolah ?? '—')"></span>
                                    <a class="ui-btn ui-btn-primary" :href="'/academic/reports/student/' + student.id">Buka Detail / Rapor</a>
                                </article>
                            </template>
                        </div>
                    </template>
                    <template x-if="!drill?.students">
                        <div>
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
                    </template>
                </div>
            </div>
        </div>
    </div>
    </div>

    <script>
        function academicCharts(students) {
            return {
                directory: students,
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
