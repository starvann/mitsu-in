<x-base title="Dashboard Referral" body-class="academic-app" no-main>
    <x-slot:head>
        @vite(['resources/css/academic-ui.css'])
    </x-slot:head>

    <nav class="academic-nav" aria-label="Navigasi panel">
        <div class="academic-nav-inner">
            <a class="academic-brand" href="{{ url('dashboard') }}">
                <span class="brand-mark" aria-hidden="true">
                    @if(! empty($branding['logo_url']))
                        <img src="{{ $branding['logo_url'] }}" alt="">
                    @else
                        光
                    @endif
                </span>
                <span>{{ $branding['app_name'] }} <small>Panel Referral</small></span>
            </a>
            <div class="academic-links">
                <a class="academic-back" href="{{ url('dashboard/edit-user/'.$user->id) }}">Edit Profil</a>
                <a class="academic-back" href="{{ url('dashboard/change-pass/'.$user->id) }}">Ganti Password</a>
                <a class="academic-back" href="{{ url('logout') }}">Logout</a>
            </div>
        </div>
    </nav>

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel Referral</span>
                <h1>Halo, {{ $user->nama }}</h1>
                <p>Bagikan kode referralmu dan pantau pendaftar yang bergabung.</p>
            </div>
        </div>

        <section class="panel">
            <div class="panel-head">
                <h2>Kode Referral</h2>
                <button class="btn btn-secondary btn-small" type="button"
                        onclick="navigator.clipboard.writeText('{{ $user->kode_ref_saya }}'); this.textContent='Tersalin!'">
                    Salin kode
                </button>
            </div>
            <div class="ref-code">{{ $user->kode_ref_saya }}</div>
        </section>

        <div class="tab-bar">
            <a class="tab {{ ! $archived ? 'active' : '' }}" href="{{ url('dashboard') }}">
                Aktif <span class="tab-count">{{ $activeCount }}</span>
            </a>
            <a class="tab {{ $archived ? 'active' : '' }}" href="{{ url('dashboard?arsip=1') }}">
                Arsip <span class="tab-count">{{ $archivedCount }}</span>
            </a>
        </div>

        <div class="ref-dashboard-grid">
            <section class="panel ref-table-card">
                <div class="panel-head">
                    <h2>{{ $archived ? 'Pendaftar terarsip' : 'Pendaftar dari referral' }}</h2>
                    <span class="badge">{{ $refUsers->count() }} siswa {{ $archived ? 'terarsip' : 'aktif' }}</span>
                </div>

                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Tanggal masuk</th>
                                <th class="center-col">Status tahap 1</th>
                                <th class="center-col">Status tahap 2</th>
                                <th class="center-col">Indikator pencairan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($refUsers as $row)
                                @php($ref = $row['student'])
                                <tr>
                                    <td>
                                        <div class="ref-cell">
                                            <img src="{{ $ref->photo_url }}" alt="">
                                            <strong>{{ $ref->nama }}</strong>
                                        </div>
                                    </td>
                                    <td class="nowrap">{{ $row['joined_at']?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="center-col">
                                        <span class="badge {{ $row['stage_1_paid'] ? 'badge-ok' : 'badge-warn' }}">
                                            {{ $row['stage_1_paid'] ? 'Sudah dibayar' : 'Belum dibayar' }}
                                        </span>
                                    </td>
                                    <td class="center-col">
                                        <span class="badge {{ $row['stage_2_paid'] ? 'badge-ok' : 'badge-warn' }}">
                                            {{ $row['stage_2_paid'] ? 'Sudah dibayar' : 'Belum dibayar' }}
                                        </span>
                                    </td>
                                    <td class="center-col">
                                        <span class="badge {{ $row['pencairan'] === 'Selesai' ? 'badge-ok' : ($row['pencairan'] === 'Bisa dicairkan' ? 'badge-warn' : '') }}">
                                            {{ $row['pencairan'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="empty">
                                        {{ $archived ? 'Belum ada siswa terarsip dari referralmu.' : 'Belum ada siswa aktif yang memakai kode referralmu.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel ref-summary-card">
                <div class="panel-head">
                    <h2>Ringkasan</h2>
                </div>
                <div class="ref-summary-list">
                    <div class="ref-summary-item">
                        <span>Jumlah pengguna kode referral</span>
                        <strong>{{ $summary['referrals'] }}</strong>
                    </div>
                    <div class="ref-summary-item">
                        <span>Sudah membayar</span>
                        <strong>{{ $summary['paid'] }}</strong>
                    </div>
                    <div class="ref-summary-item">
                        <span>Belum membayar</span>
                        <strong>{{ $summary['unpaid'] }}</strong>
                    </div>
                </div>
                <p class="helper-text">Sudah membayar berarti paket Rp{{ number_format($packageTotal, 0, ',', '.') }} dan pelunasan tahap 2 sudah lunas. Siswa terarsip tidak dihitung.</p>
            </section>
        </div>
    </div>
</x-base>
