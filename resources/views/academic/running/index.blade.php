<x-academic title="Tes Fisik Lari">
    <div class="page-head">
        <div>
            <h1>Tes Fisik Lari</h1>
            <p>Catat empat sesi lari setiap bulan. Kecepatan dihitung otomatis dari jarak dan waktu.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('academic.reports.class', ['bulan' => $month->format('Y-m'), 'kelas_id' => $kelasId]) }}">Rekap Kelas</a>
        </div>
    </div>

    <section class="panel running-intro">
        <div class="running-intro-copy">
            <span class="running-intro-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M3 12h3l2.5-6 3.5 12 3-8 2 4h4" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <div>
                <h2>Penilaian Fisik Lari Siswa Aktif LPK (4 Kali Sebulan)</h2>
                <p>Pencatatan berkala setiap minggu dengan kolom: kecepatan (km/jam), waktu (menit), dan jarak tempuh (km).</p>
            </div>
        </div>
        <div class="running-intro-target">
            <span class="running-target-label">Target Fisik</span>
            <span class="badge badge-ok">≥ 10 km/jam (Kecepatan Prima)</span>
        </div>
    </section>

    <form class="filter-bar" method="GET" action="{{ route('academic.running.index') }}">
        <div class="field">
            <label for="q">Cari siswa</label>
            <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Nama atau NIS">
        </div>
        <div class="field">
            <label for="bulan">Bulan penilaian</label>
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

    @include('academic.partials.attendance-status-tabs', ['tab' => $tab, 'routeName' => 'academic.running.index'])

    <section class="panel">
        <div class="panel-head">
            <h2>Sesi {{ $month->locale('id')->translatedFormat('F Y') }}</h2>
            <span class="muted">{{ $students->count() }} siswa · {{ $sessions->count() }} sesi tercatat</span>
        </div>

        @if($students->isEmpty())
            <p class="empty">Tidak ada siswa aktif pada pilihan kelas ini.</p>
        @else
            <div class="table-scroll">
                <table class="data-table running-table">
                    <thead>
                        <tr>
                            <th>Siswa &amp; Kelas</th>
                            <th>Kelamin</th>
                            @for($week = 1; $week <= 4; $week++)
                                <th class="num-col">Minggu {{ $week }}<br><span class="th-sub">Km / Waktu / Kecepatan</span></th>
                            @endfor
                            <th class="num-col">Rata-rata Kecepatan</th>
                            <th class="actions-col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php($byWeek = $sessions->where('student_id', $student->id)->keyBy('minggu'))
                            @php($speeds = $byWeek->pluck('kecepatan_kmh')->map(fn ($speed) => (float) $speed))
                            @php($averageSpeed = $speeds->isEmpty() ? null : $speeds->avg())
                            <tr>
                                <td>
                                    <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                    <br><span class="muted nis">{{ $student->nis }}</span>
                                    <br><span class="muted">{{ $student->namaKelas() }}</span>
                                </td>
                                <td>{{ $student->jenis_kelamin?->label() ?? '—' }}</td>
                                @for($week = 1; $week <= 4; $week++)
                                    @php($session = $byWeek[$week] ?? null)
                                    <td class="num-col running-cell">
                                        @if($session)
                                            <strong>{{ number_format((float) $session->kecepatan_kmh, 2, ',', '.') }} km/jam</strong>
                                            <span>{{ number_format((float) $session->jarak_km, 2, ',', '.') }} km · {{ number_format((float) $session->waktu_menit, 2, ',', '.') }} mnt</span>
                                            <span>{{ $session->tanggal?->format('d/m/Y') }}</span>
                                        @else
                                            <span class="muted">—</span>
                                        @endif
                                    </td>
                                @endfor
                                <td class="num-col">
                                    @if($averageSpeed === null)
                                        <span class="muted">—</span>
                                    @else
                                        <span class="badge {{ $averageSpeed >= 10 ? 'badge-ok' : 'badge-danger' }}">
                                            {{ number_format($averageSpeed, 2, ',', '.') }} km/jam
                                        </span>
                                    @endif
                                </td>
                                <td class="actions-col">
                                    <button type="button" class="btn btn-secondary btn-small"
                                            onclick="document.getElementById('running-{{ $student->id }}').showModal()">Input / Ubah</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="helper-text">Kosongkan seluruh kolom pada satu minggu untuk menghapus sesi minggu tersebut.</p>
        @endif
    </section>

    @foreach($students as $student)
        @php($byWeek = $sessions->where('student_id', $student->id)->keyBy('minggu'))
        <dialog id="running-{{ $student->id }}" class="ui-dialog running-dialog">
            <form method="POST" action="{{ route('academic.running.weeks') }}">
                @csrf
                <input type="hidden" name="student_id" value="{{ $student->id }}">
                <input type="hidden" name="bulan" value="{{ $month->format('Y-m') }}">
                <div class="ui-dialog-head">
                    <div>
                        <h2>Input Penilaian Fisik Lari · {{ $month->locale('id')->translatedFormat('F Y') }}</h2>
                        <p>{{ $student->nama }} · <span class="nis">{{ $student->nis }}</span> · {{ $student->namaKelas() }}</p>
                    </div>
                    <button type="button" class="ui-modal-close" aria-label="Tutup"
                            onclick="this.closest('dialog').close()">&times;</button>
                </div>
                <div class="ui-dialog-body">
                    @for($week = 1; $week <= 4; $week++)
                        @php($session = $byWeek[$week] ?? null)
                        <section class="running-session">
                            <div class="running-session-head">
                                <span class="running-week-number">{{ $week }}</span>
                                Tes Lari Minggu ke-{{ $week }}
                                <span class="running-session-speed">
                                    Kecepatan: <strong class="running-speed-text">{{ $session ? number_format((float) $session->kecepatan_kmh, 2, ',', '.') : '—' }}</strong> km/jam
                                </span>
                            </div>
                            <div class="form-grid compact-grid">
                                <div class="field">
                                    <label>Jarak (km)</label>
                                    <input type="number" name="weeks[{{ $week }}][jarak_km]" min="0.01" step="0.01"
                                           value="{{ $session?->jarak_km }}" placeholder="3.00" oninput="syncRunningSpeed(this)">
                                </div>
                                <div class="field">
                                    <label>Waktu (menit)</label>
                                    <input type="number" name="weeks[{{ $week }}][waktu_menit]" min="0.01" step="0.01"
                                           value="{{ $session?->waktu_menit }}" placeholder="20.00" oninput="syncRunningSpeed(this)">
                                </div>
                                <div class="field">
                                    <label>Kecepatan (km/jam)</label>
                                    <input class="running-speed" type="text" value="{{ $session ? number_format((float) $session->kecepatan_kmh, 2, ',', '.') : '' }}" readonly>
                                </div>
                                <div class="field">
                                    <label>Tanggal tes</label>
                                    <input type="date" name="weeks[{{ $week }}][tanggal]"
                                           value="{{ $session?->tanggal?->toDateString() ?? ($month->isSameMonth(now()) ? now()->toDateString() : $month->copy()->endOfMonth()->toDateString()) }}">
                                </div>
                                <div class="field field-wide">
                                    <label>Catatan kondisi fisik / stamina latihan (opsional)</label>
                                    <input type="text" name="weeks[{{ $week }}][catatan]" maxlength="2000" value="{{ $session?->catatan }}">
                                </div>
                            </div>
                        </section>
                    @endfor
                </div>
                <div class="ui-dialog-foot">
                    <button type="button" class="btn btn-secondary" onclick="this.closest('dialog').close()">Batal</button>
                    <button class="btn" type="submit">Simpan Catatan Tes Fisik</button>
                </div>
            </form>
        </dialog>
    @endforeach

    @once
        <script>
            function syncRunningSpeed(input) {
                const section = input.closest('.running-session');
                if (!section) {
                    return;
                }

                const distance = parseFloat(section.querySelector('[name$="[jarak_km]"]')?.value || '0');
                const minutes = parseFloat(section.querySelector('[name$="[waktu_menit]"]')?.value || '0');
                const speed = distance > 0 && minutes > 0 ? distance / (minutes / 60) : null;
                const display = speed === null ? '' : speed.toFixed(2).replace('.', ',');

                section.querySelector('.running-speed').value = display;
                section.querySelector('.running-speed-text').textContent = display || '—';
            }
        </script>
    @endonce
</x-academic>
