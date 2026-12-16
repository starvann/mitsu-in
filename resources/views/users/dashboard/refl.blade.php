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
                                        @php($photo = $ref->photo_url)
                                        <img src="{{ $photo }}" alt="">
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
