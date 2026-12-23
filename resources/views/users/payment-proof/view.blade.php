<x-base title="Bukti Pembayaran" body-class="academic-app" no-main>
    <x-slot:head>
        @vite(['resources/css/academic-ui.css'])
    </x-slot:head>

    @include('users.dashboard.partials.panel-nav')

    <div class="academic-wrap payment-page">
        <div class="page-head">
            <div>
                <span class="eyebrow">Bukti Pembayaran Pendaftaran Awal</span>
                <h1>{{ $student?->nama ?? $user->nama }}</h1>
                <p>{{ $user->email }}</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ url('dashboard/users?tab=stdn') }}">Kembali</a>
            </div>
        </div>

        <section class="panel">
            <div class="panel-head">
                <h2>Status Akun &amp; Pembayaran Awal</h2>
            </div>
            <div class="profile-facts">
                <div class="profile-fact">
                    <span>Status</span>
                    <strong>
                        <span class="badge {{ $user->status === 'accepted' ? 'badge-ok' : 'badge-warn' }}">
                            {{ $user->status === 'accepted' ? 'Terdaftar' : 'Proses daftar ulang' }}
                        </span>
                    </strong>
                </div>
                <div class="profile-fact">
                    <span>Nominal pendaftaran awal</span>
                    <strong>Rp{{ number_format($summary['package_paid'] > 0 ? 500000 : 500000, 0, ',', '.') }}</strong>
                </div>
                <div class="profile-fact">
                    <span>Paket terbayar</span>
                    <strong>Rp{{ number_format($summary['package_paid'], 0, ',', '.') }} / Rp4.000.000</strong>
                </div>
                <div class="profile-fact">
                    <span>Status verifikasi</span>
                    <strong>
                        @if($user->payments->contains('type', 'pendaftaran'))
                            <span class="badge badge-ok">Sudah diverifikasi</span>
                        @else
                            <span class="badge badge-warn">Belum diverifikasi</span>
                        @endif
                    </strong>
                </div>
            </div>

            @can('marketing')
                @if($user->role === 'stdn')
                    <form action="{{ route('dashboard.marketing.verify-payment', $user) }}" method="post" style="margin-top:16px">
                        @csrf
                        <p class="helper-text">Verifikasi pembayaran awal Rp500.000 (termasuk paket Rp4.000.000). Setelah diverifikasi, status siswa otomatis menjadi terdaftar.</p>
                        <button class="btn" type="submit">Verifikasi Pembayaran Awal (Rp500.000)</button>
                    </form>
                @endif
            @endcan
        </section>

        <section class="panel" style="margin-top:22px">
            <div class="panel-head">
                <h2>Bukti Pembayaran</h2>
            </div>
            @if($user->paymentProof)
                <img class="payment-proof-img" src="{{ $user->paymentProof->file_url }}" alt="Bukti pembayaran">
            @else
                <p class="empty">Belum mengirimkan bukti pembayaran.</p>
            @endif
        </section>
    </div>
</x-base>
