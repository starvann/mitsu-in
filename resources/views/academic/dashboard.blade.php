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

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-label">Kehadiran bulan ini</span>
            <strong class="stat-value">{{ $attendancePercent !== null ? $attendancePercent.'%' : '—' }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Total poin pelanggaran</span>
            <strong class="stat-value">{{ number_format($totalPoints, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Kelas resmi</span>
            <strong class="stat-value">{{ number_format($totalClasses, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Akun tertaut</span>
            <strong class="stat-value">{{ number_format($linkedAccounts, 0, ',', '.') }}</strong>
        </div>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Ringkasan penilaian per kelas</h2>
            <span class="muted">{{ $month->locale('id')->translatedFormat('F Y') }}</span>
        </div>
        @if(empty($assessmentSummaries))
            <p class="ui-empty">Belum ada kelas resmi.</p>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kelas</th>
                            <th>Status</th>
                            <th class="num-col">Siswa aktif</th>
                            <th>Shiken terisi</th>
                            <th>Ujikom terisi</th>
                            <th>Kotoba</th>
                            <th>Kanji</th>
                            <th class="num-col">Rata-rata Kotoba</th>
                            <th class="num-col">Rata-rata Kanji</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assessmentSummaries as $summary)
                            <tr>
                                <td><strong>{{ $summary['nama'] }}</strong></td>
                                <td><span class="badge {{ $summary['status_value'] === 'selesai' ? 'badge-danger' : 'badge-ok' }}">{{ $summary['status'] }}</span></td>
                                <td class="num-col">{{ $summary['active_students'] }}</td>
                                <td>{{ $summary['shiken_filled'] }} / {{ $summary['shiken_total'] }}</td>
                                <td>{{ $summary['ujikom_filled'] }} / {{ $summary['ujikom_total'] }}</td>
                                <td>{{ $summary['kotoba_filled'] }} / {{ $summary['kotoba_total'] }}</td>
                                <td>{{ $summary['kanji_filled'] }} / {{ $summary['kanji_total'] }}</td>
                                <td class="num-col">{{ $summary['kotoba_avg'] !== null ? number_format($summary['kotoba_avg'], 2, ',', '.') : '—' }}</td>
                                <td class="num-col">{{ $summary['kanji_avg'] !== null ? number_format($summary['kanji_avg'], 2, ',', '.') : '—' }}</td>
                                <td><a class="btn btn-secondary btn-small" href="{{ route('academic.assessments.index', ['kelas_id' => $summary['id']]) }}">Buka</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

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
                            @click="if ({{ $row['value'] > 0 ? 'true' : 'false' }}) openDrill({title: 'Pendaftaran Siswa Baru', label: @js($row['full']), value: {{ $row['value'] }}, total: {{ $registrationTrend['total'] }}, students: directory.filter(student => student.regYm === @js($row['ym']))})">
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
                            $json = \Illuminate\Support\Js::from($item)->toHtml();
                            $filter = match ($key) {
                                'kelamin' => "student.gender === $json",
                                'so' => "(student.so ?? 'Tanpa SO') === $json",
                                default => "(student.job ?? 'Belum diisi') === $json",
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
            <div class="jft-cards">
                @foreach(['Bawah A1' => '0 – 144', 'A1' => '145 – 174', 'A2.1' => '175 – 199', 'A2' => '200 – 250'] as $label => $range)
                    @php
                        $count = $jftDistribution[$label] ?? 0;
                    @endphp
                    <button type="button" class="jft-card jft-{{ str_replace(['.', ' '], '-', strtolower($label)) }}" @click="openDrill({title: 'Kategori JFT', label: @js($label.' ('.$range.')'), value: {{ $count }}, total: {{ $jftTotal }}, students: directory.filter(student => student.jftLevel === @js($label))})">
                        <div class="jft-card-head"><span>{{ $label === 'Bawah A1' ? 'Di Bawah A1' : ($label === 'A2' ? 'Level A2 (Lolos)' : 'Level '.$label) }}</span><small>{{ $range }} Poin</small></div>
                        <div class="jft-card-value"><strong>{{ $count }}</strong><span>Siswa</span></div>
                        <div class="jft-card-foot"><span>{{ $label === 'Bawah A1' ? 'Warna Merah' : ($label === 'A2' ? 'Warna Biru' : 'Warna Hitam') }}</span><span>Buka Siswa →</span></div>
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
                        <div>
                            <p class="ui-empty" x-show="drill.students.length === 0">Tidak ada siswa pada kategori ini.</p>
                            <div class="drilldown-students">
                                <template x-for="student in drill.students" :key="student.id">
                                    <article class="drilldown-student">
                                        <div class="drilldown-student-head">
                                            <div class="drilldown-init" x-text="student.nama.split(' ').map(word => word[0]).slice(0, 2).join('')"></div>
                                            <div class="drilldown-identity">
                                                <strong x-text="student.nama"></strong>
                                                <span class="drilldown-meta">
                                                    <span class="nis" x-text="student.nis"></span>
                                                    <span x-show="student.regLabel" x-text="student.regLabel"></span>
                                                    <span x-text="student.gender"></span>
                                                </span>
                                            </div>
                                            <span class="drilldown-status" :class="{ 'is-ok': student.status === 'Lolos Job' }" x-text="student.status"></span>
                                        </div>
                                        <div class="drilldown-details">
                                            <div class="drilldown-col">
                                                <span class="drilldown-row">
                                                    <svg class="drilldown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/><path d="M4 5.5v15"/></svg>
                                                    Rata2 Ujian: <strong x-text="student.rata2 ?? '—'"></strong>
                                                </span>
                                                <span class="drilldown-row">
                                                    <svg class="drilldown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                    Job / SO: <strong x-text="(student.job ?? '—') + ' (' + (student.so ?? '—') + ')'"></strong>
                                                </span>
                                                <span class="drilldown-row">
                                                    <svg class="drilldown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h3l2 5-2.5 1.5a12 12 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A15 15 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg>
                                                    WA: <strong x-text="student.wa ?? '—'"></strong>
                                                    <span class="drilldown-school" x-text="student.sekolah ?? '—'"></span>
                                                </span>
                                            </div>
                                            <div class="drilldown-col">
                                                <span class="drilldown-row">
                                                    <svg class="drilldown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-2.83 2.83-.06-.06a1.7 1.7 0 0 0-1.88-.34 1.7 1.7 0 0 0-1 1.55V21h-4v-.08a1.7 1.7 0 0 0-1-1.55 1.7 1.7 0 0 0-1.88.34l-.06.06-2.83-2.83.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-1.55-1H3v-4h.08a1.7 1.7 0 0 0 1.55-1 1.7 1.7 0 0 0-.34-1.88l-.06-.06 2.83-2.83.06.06A1.7 1.7 0 0 0 9 4.6a1.7 1.7 0 0 0 1-1.55V3h4v.08a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.88-.34l.06-.06 2.83 2.83-.06.06A1.7 1.7 0 0 0 19.4 9a1.7 1.7 0 0 0 1.55 1H21v4h-.08a1.7 1.7 0 0 0-1.55 1Z"/></svg>
                                                    JFT: <strong class="drilldown-jft" :class="student.jftClass" x-text="(student.jft ?? 0) + ' (' + student.jftLabel + ')'"></strong>
                                                </span>
                                            </div>
                                        </div>
                                        <a class="drilldown-link" :href="'/academic/reports/student/' + student.id">
                                            Buka Detail / Rapor
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 4h6v6"/><path d="M20 4 11 13"/><path d="M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
                                        </a>
                                    </article>
                                </template>
                            </div>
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
