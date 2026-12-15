<x-academic title="Pengaturan Presensi">
    <div class="page-head">
        <div>
            <h1>Pengaturan Presensi</h1>
            <p>Atur auto-alpha dan hari libur. Keduanya dipakai saat menghitung hari kerja, persen kehadiran, dan rekap bulanan.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.dashboard') }}">Kembali ke Dashboard</a>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Auto-alpha</h2>
            <span class="badge {{ $autoAlpha['enabled'] ? 'badge-ok' : 'badge-muted' }}">
                {{ $autoAlpha['enabled'] ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>

        <form method="POST" action="{{ route('academic.settings.attendance.update') }}">
            @csrf
            <label class="settings-check">
                <input type="checkbox" name="enabled" value="1" @checked($autoAlpha['enabled'])>
                <span>Tandai alpha otomatis siswa aktif yang belum punya catatan presensi</span>
            </label>

            <div class="form-grid compact-grid">
                <div class="field">
                    <label for="auto-alpha-time">Jam jalan</label>
                    <input id="auto-alpha-time" type="time" name="time" value="{{ $autoAlpha['time'] }}" required>
                </div>
                <div class="field">
                    <label>Hari</label>
                    <div class="day-checks">
                        @foreach([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'] as $value => $label)
                            <label>
                                <input type="checkbox" name="days[]" value="{{ $value }}" @checked(in_array($value, $autoAlpha['days'], true))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn" type="submit">Simpan Pengaturan</button>
            </div>
        </form>

        <form method="POST" action="{{ route('academic.settings.attendance.dry-run') }}" class="inline-form">
            @csrf
            <button class="btn btn-secondary btn-small" type="submit">Dry-run kemarin</button>
        </form>

        <p class="helper-text">
            Auto-alpha hanya memproses hari kerja yang sudah lewat (maksimal kemarin), melewati hari libur, dan tidak pernah menimpa catatan manual, pengajuan siswa, atau scan QR.
            @if($autoAlpha['last_run'])
                Terakhir jalan {{ \Carbon\Carbon::parse($autoAlpha['last_run'])->locale('id')->translatedFormat('d F Y') }}.
            @else
                Belum pernah dijalankan.
            @endif
        </p>
    </section>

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
