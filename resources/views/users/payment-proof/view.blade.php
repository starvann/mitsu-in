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

        @if($errors->any())
            <div class="flash error">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="payment-detail-grid">
            <section class="panel">
                <div class="panel-head">
                    <h2>Status Akun &amp; Pembayaran Awal</h2>
                    <span class="badge {{ $user->status === 'accepted' ? 'badge-ok' : 'badge-warn' }}">
                        {{ $user->status === 'accepted' ? 'Terdaftar' : 'Proses daftar ulang' }}
                    </span>
                </div>

                <div class="profile-facts payment-facts">
                    <div class="profile-fact">
                        <span>Nominal pendaftaran awal</span>
                        <strong>Rp{{ number_format($registrationFee, 0, ',', '.') }}</strong>
                    </div>
                    <div class="profile-fact">
                        <span>Paket terbayar</span>
                        <strong>Rp{{ number_format($summary['package_paid'] ?? 0, 0, ',', '.') }} / Rp{{ number_format($summary['package_total'] ?? $packageTotal, 0, ',', '.') }}</strong>
                    </div>
                    <div class="profile-fact">
                        <span>Status verifikasi</span>
                        <strong>
                            @if($student?->payments->contains('type', 'pendaftaran'))
                                <span class="badge badge-ok">Sudah diverifikasi</span>
                            @else
                                <span class="badge badge-warn">Belum diverifikasi</span>
                            @endif
                        </strong>
                    </div>
                    <div class="profile-fact">
                        <span>Email</span>
                        <strong>{{ $user->email }}</strong>
                    </div>
                </div>

                @can('marketing')
                    @if($student && $user->role === 'stdn')
                        <form action="{{ route('dashboard.marketing.verify-payment', $student) }}" method="post" class="payment-action">
                            @csrf
                            <p class="helper-text">Verifikasi pembayaran awal Rp{{ number_format($registrationFee, 0, ',', '.') }} (termasuk paket Rp{{ number_format($summary['package_total'] ?? $packageTotal, 0, ',', '.') }}). Setelah diverifikasi, status siswa otomatis menjadi terdaftar.</p>
                            <button class="btn" type="submit">Verifikasi Pembayaran Awal (Rp{{ number_format($registrationFee, 0, ',', '.') }})</button>
                        </form>
                    @endif
                @endcan
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>Bukti Pembayaran</h2>
                </div>
                @if($user->paymentProof)
                    <div class="payment-proof-frame">
                        <img class="payment-proof-img" src="{{ $user->paymentProof->file_url }}" alt="Bukti pembayaran">
                    </div>
                @else
                    <p class="payment-empty">Belum mengirimkan bukti pembayaran.</p>
                @endif
            </section>
        </div>
    </div>
</x-base>
