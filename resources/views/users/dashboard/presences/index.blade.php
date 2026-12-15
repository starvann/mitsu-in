<x-base title="Presensi Siswa" body-class="academic-app" no-main>
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/ui.css') }}">
    </x-slot:head>

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Presensi</span>
                <h1>{{ $user->nama }}</h1>
                <p>{{ $user->email }}</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ url('dashboard/view-user/'.$user->id) }}">Kembali</a>
            </div>
        </div>

        @forelse($presences as $month => $monthPresences)
            <section class="panel">
                <div class="presence-month">
                    <h2>{{ $month }}</h2>
                    <div class="presence-days">
                        @forelse($monthPresences as $presence)
                            <a class="presence-day {{ $presence->status === 'hadir' ? 'is-hadir' : ($presence->status === 'alpha' ? 'is-alpha' : 'is-other') }}"
                               href="{{ url('dashboard/view-presence/'.$presence->id) }}"
                               title="{{ ucfirst($presence->status) }} · {{ $presence->created_at->locale('id')->translatedFormat('d F Y') }}">
                                {{ $presence->created_at->day }}
                            </a>
                        @empty
                            <p class="empty">Kosong</p>
                        @endforelse
                    </div>
                </div>
            </section>
        @empty
            <section class="panel">
                <p class="empty">Belum ada data presensi.</p>
            </section>
        @endforelse

        {{ $presences->links('academic.partials.pagination') }}
    </div>
</x-base>
</content>
</invoke>
