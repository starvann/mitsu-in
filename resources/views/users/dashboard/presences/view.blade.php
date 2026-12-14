<x-base title="Detail Presensi" body-class="academic-app" no-main>
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/ui.css') }}">
    </x-slot:head>

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Detail Presensi</span>
                <h1>{{ $presence->user->nama }}</h1>
                <p>{{ $presence->user->email }}</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ url('dashboard/presences/'.$presence->user->id) }}">Kembali</a>
            </div>
        </div>

        <section class="panel">
            <div class="panel-head">
                <h2>Catatan Presensi</h2>
                <span class="badge {{ $presence->status === 'hadir' ? 'badge-ok' : ($presence->status === 'alpha' ? 'badge-danger' : 'badge-warn') }}">
                    {{ ucfirst($presence->status) }}
                </span>
            </div>

            <div class="profile-facts">
                <div class="profile-fact">
                    <span>Waktu &amp; tanggal</span>
                    <strong>{{ $presence->created_at->translatedFormat('H:i:s · d F Y') }}</strong>
                </div>
                @if($presence->status !== 'hadir' and $presence->status !== 'alpha')
                    <div class="profile-fact">
                        <span>Alasan</span>
                        <strong>{{ $presence->alasan }}</strong>
                    </div>
                @endif
            </div>
        </section>

        @if($presence->status !== 'hadir' and $presence->status !== 'alpha' and $presence->doc_xtra)
            <section class="panel">
                <div class="panel-head">
                    <h2>Dokumen Tambahan</h2>
                </div>
                <img class="payment-proof-img" src="{{ url($presence->doc_xtra) }}" alt="Dokumen tambahan">
            </section>
        @endif
    </div>
</x-base>
</content>
</invoke>
