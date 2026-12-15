<x-academic title="Hari Libur">
    <div class="page-head">
        <div>
            <h1>Hari Libur</h1>
            <p>Hari libur nasional dan cuti bersama dipakai saat menghitung hari kerja, persen kehadiran, dan auto-alpha.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.dashboard') }}">Kembali ke Dashboard</a>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Data {{ $year }}</h2>
            <form method="POST" action="{{ route('academic.settings.holidays.sync') }}">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <button class="btn" type="submit">Sinkron sekarang</button>
            </form>
        </div>

        <div class="form-actions" style="justify-content:flex-start;gap:8px;padding-top:0;border-top:0;margin-top:0">
            @foreach($years as $option)
                <a class="btn btn-secondary btn-small" href="{{ route('academic.settings.holidays', ['year' => $option]) }}">{{ $option }}</a>
            @endforeach
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama</th>
                        <th>Jenis</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($holidays as $holiday)
                        <tr>
                            <td>{{ $holiday->date->locale('id')->translatedFormat('l, d F Y') }}</td>
                            <td>{{ $holiday->name }}</td>
                            <td>
                                <span class="badge {{ $holiday->type->value === 'holiday' ? 'badge-ok' : 'badge-warn' }}">
                                    {{ $holiday->type->label() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">Belum ada data hari libur untuk {{ $year }}. Klik "Sinkron sekarang".</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="helper-text">
            Sumber: tanggalmerah.upset.dev. Sinkronisasi otomatis berjalan setiap awal bulan untuk tahun berjalan dan tahun depan.
            @if($lastFetchedAt)
                Terakhir diambil {{ $lastFetchedAt->locale('id')->translatedFormat('d F Y H:i') }}.
            @else
                Belum pernah disinkronkan.
            @endif
        </p>
    </section>
</x-academic>
