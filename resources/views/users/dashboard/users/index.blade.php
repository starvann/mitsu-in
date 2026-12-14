<x-base title="Kelola User" body-class="academic-app" no-main>
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/academic.css') }}">
        <link rel="stylesheet" href="{{ url('assets/css/ui.css') }}">
        <style>
            .user-cell { display: flex; align-items: center; gap: 10px; min-width: 0; }
            .user-cell img { width: 34px; height: 34px; border-radius: 10px; object-fit: cover; flex: 0 0 auto; }
            .user-cell span { display: flex; flex-direction: column; min-width: 0; }
            .user-cell small { color: var(--muted); font-size: 11px; }
            .tab-count { margin-left: 6px; padding: 1px 7px; border-radius: 999px; background: rgba(63, 69, 116, .12); font-size: 11px; font-weight: 700; }
            .tab.active .tab-count { background: rgba(255, 255, 255, .22); color: #fff; }
        </style>
    </x-slot:head>

    @include('users.dashboard.partials.panel-nav')

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel Admin</span>
                <h1>Kelola User</h1>
                <p>Kelola akun siswa, referral, admin, dan sensei dari satu tempat.</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ url('dashboard') }}">Kembali</a>
            </div>
        </div>

        <div class="tab-bar">
            @foreach($tabs as $code => $label)
                <a class="tab {{ $tab === $code ? 'active' : '' }}"
                   href="{{ route('dashboard.users', ['tab' => $code]) }}">
                    {{ $label }} <span class="tab-count">{{ $counts[$code] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        <form class="filter-bar" method="GET" action="{{ route('dashboard.users') }}">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="field">
                <label for="q">Cari</label>
                <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Nama atau email">
            </div>
            <div class="field">
                <label for="status">Status akun</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="accepted" @selected($status === 'accepted')>Terdaftar</option>
                    <option value="pending" @selected($status === 'pending')>Proses daftar ulang</option>
                </select>
            </div>
            <div class="actions">
                <button class="btn" type="submit">Terapkan</button>
                <a class="btn btn-secondary" href="{{ route('dashboard.users', ['tab' => $tab]) }}">Reset</a>
            </div>
        </form>

        <section class="panel">
            <div class="panel-head">
                <h2>Data {{ $tabs[$tab] }}</h2>
                <span class="badge">{{ $users->total() }} akun</span>
            </div>

            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Email</th>
                            <th class="center-col">Status</th>
                            <th>Tanggal daftar</th>
                            <th class="actions-col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            @php($photo = str_starts_with($user->gambar_profil ?? '', 'assets/') ? $user->gambar_profil : 'assets/profiles/'.($user->gambar_profil ?: 'default.webp'))
                            <tr>
                                <td>
                                    <div class="user-cell">
                                        <img src="{{ url($photo) }}" alt="">
                                        <span>
                                            <strong>{{ $user->nama }}</strong>
                                            <small>{{ $user->role === 'admn' ? 'Admin' : ($user->role === 'refl' ? 'Referrer' : ($user->role === 'sensei' ? 'Sensei' : 'Siswa')) }}</small>
                                        </span>
                                    </div>
                                </td>
                                <td class="nowrap">{{ $user->email }}</td>
                                <td class="center-col nowrap">
                                    <span class="badge {{ $user->status === 'accepted' ? 'badge-ok' : 'badge-warn' }}">
                                        {{ $user->status === 'accepted' ? 'Terdaftar' : 'Proses daftar ulang' }}
                                    </span>
                                </td>
                                <td class="nowrap">{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td>
                                <td class="actions-col nowrap">
                                    <a class="btn btn-secondary btn-small" href="{{ url('dashboard/view-user/'.$user->id) }}">Detail</a>
                                    <a class="btn btn-secondary btn-small" href="{{ url('dashboard/edit-user/'.$user->id) }}">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty">Tidak ada user yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $users->links('academic.partials.pagination') }}
        </section>
    </div>
</x-base>
