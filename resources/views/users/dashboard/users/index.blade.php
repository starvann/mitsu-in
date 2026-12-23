<x-base title="Kelola User" body-class="academic-app" no-main>
    <x-slot:head>
        @vite(['resources/css/academic-ui.css'])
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
                @can('superadmin')
                    <a class="btn" href="{{ route('dashboard.users.create') }}">Tambah Akun</a>
                @endcan
                <a class="btn btn-secondary" href="{{ url('dashboard') }}">Kembali</a>
            </div>
        </div>

        <div class="tab-bar">
            @foreach($tabs as $code => $label)
                <a class="tab {{ $tab === $code && ! $archived ? 'active' : '' }}"
                   href="{{ route('dashboard.users', ['tab' => $code]) }}">
                    {{ $label }} <span class="tab-count">{{ $counts[$code] ?? 0 }}</span>
                </a>
            @endforeach
            @if($tab === 'stdn')
                <a class="tab {{ $archived ? 'active' : '' }}"
                   href="{{ route('dashboard.users', ['tab' => 'stdn', 'archived' => 1]) }}">
                    Arsip
                </a>
            @endif
        </div>

        <form class="filter-bar" method="GET" action="{{ route('dashboard.users') }}">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if($archived)
                <input type="hidden" name="archived" value="1">
            @endif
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
            @if($tab === 'stdn')
                <div class="field">
                    <label for="branch_id">Cabang</label>
                    <select id="branch_id" name="branch_id">
                        <option value="">Semua cabang</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>{{ $branch->nama }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="actions">
                <button class="btn" type="submit">Terapkan</button>
                <a class="btn btn-secondary" href="{{ route('dashboard.users', ['tab' => $tab]) }}">Reset</a>
            </div>
        </form>

        <section class="panel">
            <div class="panel-head">
                <h2>Data {{ $tabs[$tab] }}{{ $archived ? ' (Arsip)' : '' }}</h2>
                <span class="badge">{{ $users->total() }} akun</span>
            </div>

            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Email</th>
                            <th>Cabang</th>
                            <th class="center-col">Status</th>
                            <th>Tanggal daftar</th>
                            <th class="actions-col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            @php($photo = $user->photo_url)
                            <tr>
                                <td>
                                    <div class="user-cell">
                                        <img src="{{ $photo }}" alt="">
                                        <span>
                                            <strong>{{ $user->nama }}</strong>
                                            <small>{{ $user->roleLabel() }}</small>
                                        </span>
                                    </div>
                                </td>
                                <td class="nowrap">{{ $user->email }}</td>
                                <td class="nowrap">{{ $user->userDetail?->branch?->nama ?? '—' }}</td>
                                <td class="center-col nowrap">
                                    <span class="badge {{ $user->status === 'accepted' ? 'badge-ok' : 'badge-warn' }}">
                                        {{ $user->status === 'accepted' ? 'Terdaftar' : 'Proses daftar ulang' }}
                                    </span>
                                </td>
                                <td class="nowrap">{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td>
                                <td class="actions-col nowrap">
                                    <a class="btn btn-secondary btn-small" href="{{ url('dashboard/view-user/'.$user->id) }}">Detail</a>
                                    <a class="btn btn-secondary btn-small" href="{{ url('dashboard/edit-user/'.$user->id) }}">Edit</a>
                                    @if($user->role === 'stdn' && $user->studentProfile && in_array(auth()->user()->role, ['superadmin', 'admin_marketing'], true))
                                        <a class="btn btn-secondary btn-small" href="{{ route('dashboard.marketing.documents', $user->studentProfile) }}">Dokumen</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">Tidak ada user yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $users->links('academic.partials.pagination') }}
        </section>
    </div>
</x-base>
