<x-base title="Pembayaran Siswa" body-class="academic-app" no-main>
    <x-slot:head>
        @vite(['resources/css/academic-ui.css'])
    </x-slot:head>

    @include('users.dashboard.partials.panel-nav')

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel Finance</span>
                <h1>Pembayaran Siswa</h1>
                <p>Kelola pembayaran lanjutan, pelunasan tahap 2, dan indikator fee referrer.</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ url('dashboard') }}">Kembali</a>
            </div>
        </div>

        @if($errors->any())
            <div class="flash error">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="panel">
            <div class="panel-head">
                <h2>Pengaturan Nominal Pembayaran</h2>
                <span class="badge">Global</span>
            </div>
            <form method="POST" action="{{ route('dashboard.finance.settings.update') }}" class="form-grid compact-grid">
                @csrf
                <div class="field">
                    <label for="package_total">Total paket pendaftaran (Rp)</label>
                    <input id="package_total" type="number" name="package_total" min="1" step="1" value="{{ old('package_total', $settings['package_total']) }}" required>
                </div>
                <div class="field">
                    <label for="registration_fee">Pembayaran awal (Rp)</label>
                    <input id="registration_fee" type="number" name="registration_fee" min="1" step="1" value="{{ old('registration_fee', $settings['registration_fee']) }}" required>
                </div>
                <div class="field field-actions">
                    <button class="btn" type="submit">Simpan Pengaturan</button>
                </div>
            </form>
            <p class="helper-text">Perubahan berlaku untuk siswa baru dan siswa yang belum lunas. Siswa yang sudah lunas tetap lunas dan tidak ditagih selisih.</p>
        </section>

        <div class="tab-bar">
            <a class="tab {{ ! $archived ? 'active' : '' }}" href="{{ route('dashboard.finance.index') }}">
                Aktif <span class="tab-count">{{ $activeCount }}</span>
            </a>
            <a class="tab {{ $archived ? 'active' : '' }}" href="{{ route('dashboard.finance.index', ['arsip' => 1]) }}">
                Arsip <span class="tab-count">{{ $archivedCount }}</span>
            </a>
        </div>

        <form class="filter-bar" method="GET" action="{{ route('dashboard.finance.index') }}">
            @if($archived)
                <input type="hidden" name="arsip" value="1">
            @endif
            <div class="field">
                <label for="q">Cari siswa</label>
                <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Nama atau email">
            </div>
            <div class="field">
                <label for="referrer">Referrer</label>
                <select id="referrer" name="referrer">
                    <option value="">Semua siswa</option>
                    <option value="with" @selected($referrerFilter === 'with')>Dengan referrer</option>
                    <option value="without" @selected($referrerFilter === 'without')>Tanpa referrer</option>
                </select>
            </div>
            <div class="actions">
                <button class="btn" type="submit">Terapkan</button>
                <a class="btn btn-secondary" href="{{ route('dashboard.finance.index', $archived ? ['arsip' => 1] : []) }}">Reset</a>
            </div>
        </form>

        <section class="panel">
            <div class="panel-head">
                <h2>Daftar Siswa {{ $archived ? '(Arsip)' : 'Aktif' }}</h2>
                <span class="badge">{{ $students->total() }} siswa</span>
            </div>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>Paket Pendaftaran</th>
                            <th>Pelunasan Tahap 2</th>
                            <th class="center-col">Lolos Job</th>
                            <th class="center-col">Arsip</th>
                            <th class="actions-col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $student)
                            @php($summary = $summaries[$student->id])
                            <tr>
                                <td>
                                    <div class="user-cell">
                                        <img src="{{ $student->photo_url }}" alt="">
                                        <span>
                                            <strong>{{ $student->nama }}</strong>
                                            <small>{{ $student->email }}</small>
                                        </span>
                                    </div>
                                </td>
                                <td class="nowrap">
                                    <strong>Rp{{ number_format($summary['package_paid'], 0, ',', '.') }}</strong>
                                    <small class="muted">/ Rp{{ number_format($summary['package_total'], 0, ',', '.') }}</small>
                                    <br>
                                    <span class="badge {{ $summary['package_complete'] ? 'badge-ok' : 'badge-warn' }}">
                                        {{ $summary['package_complete'] ? 'Lunas' : 'Sisa Rp'.number_format($summary['package_remaining'], 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="nowrap">
                                    @if($summary['pelunasan_target'] > 0)
                                        <strong>Rp{{ number_format($summary['pelunasan_paid'], 0, ',', '.') }}</strong>
                                        <small class="muted">/ Rp{{ number_format($summary['pelunasan_target'], 0, ',', '.') }}</small>
                                        <br>
                                        <span class="badge {{ $summary['pelunasan_complete'] ? 'badge-ok' : 'badge-warn' }}">
                                            {{ $summary['pelunasan_complete'] ? 'Lunas' : 'Belum lunas' }}
                                        </span>
                                    @else
                                        <span class="muted">Belum ditentukan</span>
                                    @endif
                                </td>
                                <td class="center-col">
                                    <span class="badge {{ $summary['job_passed'] ? 'badge-ok' : 'badge-warn' }}">
                                        {{ $summary['job_passed'] ? 'Lolos' : 'Belum' }}
                                    </span>
                                </td>
                                <td class="center-col">
                                    <span class="badge {{ $student->archived_at ? 'badge-ok' : 'badge-warn' }}">
                                        {{ $student->archived_at ? 'Terarsip' : 'Aktif' }}
                                    </span>
                                </td>
                                <td class="actions-col nowrap">
                                    <a class="btn btn-secondary btn-small" href="{{ route('dashboard.finance.show', $student) }}">Kelola</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">Tidak ada siswa yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $students->links('academic.partials.pagination') }}
        </section>
    </div>
</x-base>
