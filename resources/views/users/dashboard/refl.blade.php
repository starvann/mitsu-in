<x-base title="Dashboard Referral" body-class="academic-app" no-main>
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/academic.css') }}">
        <link rel="stylesheet" href="{{ url('assets/css/ui.css') }}">
        <style>
            .ref-code {
                font-family: var(--font-display);
                font-size: 26px;
                font-weight: 700;
                letter-spacing: .08em;
                color: var(--navy-900);
                word-break: break-all;
            }
            .ref-cell {
                display: flex;
                align-items: center;
                gap: 10px;
                min-width: 0;
            }
            .ref-cell img {
                width: 34px;
                height: 34px;
                border-radius: 10px;
                object-fit: cover;
                flex: 0 0 auto;
            }
        </style>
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

        <section class="panel">
            <div class="panel-head">
                <h2>Pendaftar dari referral</h2>
                <span class="badge">{{ $refUsers->count() }} orang</span>
            </div>

            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th class="center-col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($refUsers as $ref)
                            <tr>
                                <td>
                                    <div class="ref-cell">
                                        @php($photo = str_starts_with($ref->gambar_profil ?? '', 'assets/') ? $ref->gambar_profil : 'assets/profiles/'.($ref->gambar_profil ?: 'default.webp'))
                                        <img src="{{ url($photo) }}" alt="">
                                        <strong>{{ $ref->nama }}</strong>
                                    </div>
                                </td>
                                <td class="center-col">
                                    <span class="badge {{ $ref->status === 'accepted' ? 'badge-ok' : 'badge-warn' }}">
                                        {{ $ref->status === 'accepted' ? 'Terdaftar' : 'Proses daftar ulang' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="empty">Belum ada yang memakai kode referralmu.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-base>
</content>
</invoke>
