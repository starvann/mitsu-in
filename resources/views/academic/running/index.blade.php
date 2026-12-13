<x-academic title="Tes Fisik Lari">
    <div class="page-head">
        <div>
            <h1>Tes Fisik Lari</h1>
            <p>Kecepatan dihitung otomatis dari jarak dan waktu. Target tampilan ≥ 10 km/jam, tidak memblokir penyimpanan.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('academic.reports.class', ['bulan' => $month->format('Y-m'), 'kelas_id' => $kelasId]) }}">Rekap Kelas</a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('academic.running.index') }}">
        <div class="field">
            <label for="bulan">Bulan</label>
            <input id="bulan" type="month" name="bulan" value="{{ $month->format('Y-m') }}">
        </div>
        <div class="field">
            <label for="kelas_id">Kelas</label>
            <select id="kelas_id" name="kelas_id">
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

    <div class="section-split">
        <section class="panel">
            <div class="panel-head">
                <h2>Catat Sesi Lari</h2>
            </div>
            @if($students->isEmpty())
                <p class="muted">Belum ada siswa aktif pada pilihan kelas ini.</p>
            @else
                <form method="POST" action="{{ route('academic.running.store') }}">
                    @csrf
                    @include('academic.running.fields', ['session' => null])
                    <div class="form-actions">
                        <button class="btn" type="submit">Simpan Sesi</button>
                    </div>
                </form>
            @endif
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Sesi {{ $month->locale('id')->translatedFormat('F Y') }}</h2>
                <span class="muted">{{ $sessions->count() }} sesi</span>
            </div>

            @if($sessions->isEmpty())
                <p class="muted">Belum ada sesi lari pada bulan ini.</p>
            @else
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Siswa</th>
                                <th>Minggu</th>
                                <th class="num-col">Jarak</th>
                                <th class="num-col">Waktu</th>
                                <th class="num-col">Kecepatan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sessions as $session)
                                @php($speed = (float) $session->kecepatan_kmh)
                                <tr>
                                    <td>
                                        <a href="{{ route('academic.students.show', $session->student) }}">{{ $session->student?->nama }}</a>
                                        <br><span class="muted">{{ $session->tanggal?->format('d/m/Y') }}</span>
                                    </td>
                                    <td>Minggu {{ $session->minggu }}</td>
                                    <td class="num-col">{{ number_format((float) $session->jarak_km, 2, ',', '.') }} km</td>
                                    <td class="num-col">{{ number_format((float) $session->waktu_menit, 2, ',', '.') }} mnt</td>
                                    <td class="num-col">
                                        <span class="badge {{ $speed >= 10 ? 'badge-ok' : 'badge-danger' }}">
                                            {{ number_format($speed, 2, ',', '.') }} km/jam
                                        </span>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <details class="row-editor">
                                                <summary>Ubah</summary>
                                                <div>
                                                    <form method="POST" action="{{ route('academic.running.update', $session) }}">
                                                        @csrf
                                                        @method('PUT')
                                                        @include('academic.running.fields', ['session' => $session])
                                                        <div class="form-actions">
                                                            <button class="btn btn-small" type="submit">Simpan Perubahan</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </details>

                                            <form class="inline-form" method="POST" action="{{ route('academic.running.destroy', $session) }}"
                                                  onsubmit="return confirm('Hapus sesi lari ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-academic>
