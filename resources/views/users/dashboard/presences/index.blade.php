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
                <form method="GET" action="{{ url('dashboard/presences/'.$user->id) }}" class="inline-form">
                    <label for="tahun">Tahun</label>
                    <select id="tahun" name="year" onchange="this.form.submit()">
                        @foreach($years as $option)
                            <option value="{{ $option }}" @selected($option === $year)>{{ $option }}</option>
                        @endforeach
                    </select>
                </form>
                <a class="btn btn-secondary" href="{{ url('dashboard/view-user/'.$user->id) }}">Kembali</a>
            </div>
        </div>

        <div class="presence-calendars">
            @foreach(range(1, 12) as $month)
                @php($first = \Carbon\Carbon::createFromDate($year, $month, 1))
                @php($offset = $first->dayOfWeekIso - 1)
                <div class="presence-month-card">
                    <div class="presence-month">
                        <h2>{{ $first->locale('id')->translatedFormat('F Y') }}</h2>
                        <div class="presence-grid-head">
                            @foreach(['S', 'S', 'R', 'K', 'J', 'S', 'M'] as $day)
                                <span>{{ $day }}</span>
                            @endforeach
                        </div>
                        <div class="presence-grid">
                            @for($i = 0; $i < $offset; $i++)
                                <span class="presence-cell is-blank" aria-hidden="true"></span>
                            @endfor

                            @for($day = 1; $day <= $first->daysInMonth; $day++)
                                @php($presence = $byMonth[$month][$day] ?? null)
                                @if($presence)
                                    @php($cat = $presence->status === 'hadir' ? 'is-hadir' : ($presence->status === 'alpha' ? 'is-alpha' : 'is-other'))
                                    <button type="button" class="presence-cell is-present {{ $cat }}"
                                            onclick="document.getElementById('presence-{{ $presence->id }}').showModal()"
                                            title="{{ ucfirst($presence->status) }} · {{ $presence->created_at->locale('id')->translatedFormat('d F Y H:i') }}">
                                        {{ $day }}
                                    </button>
                                @else
                                    <span class="presence-cell is-empty">{{ $day }}</span>
                                @endif
                            @endfor
                        </div>
                    </div>

                    @foreach($byMonth[$month] ?? [] as $presence)
                        <dialog id="presence-{{ $presence->id }}" class="ui-dialog">
                            <div class="ui-dialog-head">
                                <div>
                                    <h2>{{ ucfirst($presence->status) }}</h2>
                                    <p>{{ $presence->created_at->locale('id')->translatedFormat('l, d F Y · H:i') }}</p>
                                </div>
                                <button type="button" class="ui-modal-close" aria-label="Tutup"
                                        onclick="this.closest('dialog').close()">&times;</button>
                            </div>
                            <div class="ui-dialog-body">
                                <div class="profile-facts">
                                    <div class="profile-fact">
                                        <span>Status</span>
                                        <strong>{{ ucfirst($presence->status) }}</strong>
                                    </div>
                                    <div class="profile-fact">
                                        <span>Waktu &amp; tanggal</span>
                                        <strong>{{ $presence->created_at->locale('id')->translatedFormat('H:i:s · d F Y') }}</strong>
                                    </div>
                                    @if($presence->alasan)
                                        <div class="profile-fact">
                                            <span>Alasan</span>
                                            <strong>{{ $presence->alasan }}</strong>
                                        </div>
                                    @endif
                                </div>

                                @if($presence->doc_xtra)
                                    <img class="payment-proof-img" src="{{ $presence->doc_url }}" alt="Dokumen tambahan">
                                @endif
                            </div>
                            <div class="ui-dialog-foot">
                                <button type="button" class="btn btn-secondary" onclick="this.closest('dialog').close()">Tutup</button>
                            </div>
                        </dialog>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</x-base>
