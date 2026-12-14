<x-academic title="Rekap Kelas">
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/print.css') }}">
    </x-slot:head>

    <div class="page-head">
        <div>
            <h1>Rekap Kelas</h1>
            <p>Satu baris per siswa. Ekspor CSV memakai data yang sama dengan tabel ini.</p>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('academic.reports.class.export', ['kelas_id' => $kelasId, 'bulan' => $month->format('Y-m'), 'period_id' => $period?->id]) }}">Ekspor CSV</a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('academic.reports.class') }}">
        <div class="field">
            <label for="kelas_id">Kelas</label>
            <select id="kelas_id" name="kelas_id" onchange="this.form.submit()" data-searchable>
                <option value="all" @selected($kelasId === 'all')>Semua kelas</option>
                @foreach($classes as $option)
                    <option value="{{ $option->id }}" @selected($class?->id === $option->id)>{{ $option->nama }} ({{ $option->students_count }})</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="bulan">Bulan kehadiran</label>
            <input id="bulan" type="month" name="bulan" value="{{ $month->format('Y-m') }}">
        </div>
        <div class="field">
            <label for="period_id">Periode nilai</label>
            <select id="period_id" name="period_id" data-searchable>
                @foreach($periods as $option)
                    <option value="{{ $option->id }}" @selected($period?->id === $option->id)>{{ $option->label }}</option>
                @endforeach
            </select>
        </div>
        <div class="actions">
            <button class="btn btn-secondary" type="submit">Terapkan</button>
            <button class="btn btn-secondary" type="button" onclick="window.print()">Cetak</button>
        </div>
    </form>

    <section class="panel">
        <div class="panel-head">
            <h2>{{ $class?->nama ?? 'Semua kelas' }} · {{ $month->locale('id')->translatedFormat('F Y') }}</h2>
            <span class="muted">{{ count($rows) }} siswa</span>
        </div>

        @if(empty($rows))
            <p class="empty">Belum ada siswa pada pilihan ini.</p>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Status</th>
                            <th class="num-col">Ujikom</th>
                            <th class="num-col">Shiken</th>
                            <th class="num-col">Kanji</th>
                            <th class="num-col">Kotoba</th>
                            <th class="num-col">Kehadiran</th>
                            <th class="num-col">Poin</th>
                            <th>Disiplin</th>
                            <th class="num-col">JFT</th>
                            <th>Job</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                <td class="nis">{{ $row['nis'] }}</td>
                                <td>{{ $row['nama'] }}</td>
                                <td>{{ $row['status'] }}</td>
                                <td class="num-col">{{ $row['ujikom'] !== null ? number_format($row['ujikom'], 2, ',', '.') : '—' }}</td>
                                <td class="num-col">{{ $row['shiken'] !== null ? number_format($row['shiken'], 2, ',', '.') : '—' }}</td>
                                <td class="num-col">{{ $row['kanji'] !== null ? number_format($row['kanji'], 2, ',', '.') : '—' }}</td>
                                <td class="num-col">{{ $row['kotoba'] !== null ? number_format($row['kotoba'], 2, ',', '.') : '—' }}</td>
                                <td class="num-col">{{ $row['kehadiran'] !== null ? $row['kehadiran'].'%' : '—' }}</td>
                                <td class="num-col">{{ $row['poin'] }}</td>
                                <td>{{ $row['disiplin'] }}</td>
                                <td class="num-col">{{ $row['jft'] ?? '—' }}</td>
                                <td>{{ $row['job'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-academic>
