<x-base title="Dashboard" body-class="academic-app" no-main>
    <x-slot:head>
        @vite(['resources/css/dashboard-ui.css'])
        <script defer src="{{ url('assets/js/alpine.min.js') }}"></script>
    </x-slot:head>

    @include('users.dashboard.partials.panel-nav')

    @php($role = auth()->user()->role)
    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel Admin</span>
                <h1>Halo, {{ auth()->user()->nama }}</h1>
                <p>{{ auth()->user()->roleLabel() }} — kelola modul sesuai peran Anda.</p>
            </div>
            <div class="actions">
                @include('users.dashboard.partials.notifications')
                @if(in_array($role, ['superadmin', 'admin_akademik'], true))
                    <a class="btn" href="{{ url('academic') }}">Buka Akademik</a>
                @endif
            </div>
        </div>

        <div class="home-grid">
            @if(in_array($role, ['superadmin', 'admin_marketing'], true))
                <a class="home-tile" href="{{ url('dashboard/users?tab=stdn') }}">
                    <span class="home-tile-icon" aria-hidden="true">人</span>
                    <span><strong>Data Siswa</strong><small>Akun, profil, dokumen, verifikasi pembayaran awal</small></span>
                </a>
            @endif
            @if($role === 'superadmin')
                <a class="home-tile" href="{{ url('dashboard/users?tab=refl') }}">
                    <span class="home-tile-icon" aria-hidden="true">縁</span>
                    <span><strong>Data Referral</strong><small>Akun referrer perorangan &amp; sekolah</small></span>
                </a>
                <a class="home-tile" href="{{ url('dashboard/users?tab=superadmin') }}">
                    <span class="home-tile-icon" aria-hidden="true">管</span>
                    <span><strong>Data Admin</strong><small>Superadmin &amp; admin peran</small></span>
                </a>
                <a class="home-tile" href="{{ url('dashboard/users?tab=sensei') }}">
                    <span class="home-tile-icon" aria-hidden="true">先</span>
                    <span><strong>Data Sensei</strong><small>Akun pengajar</small></span>
                </a>
            @endif
            @if(in_array($role, ['superadmin', 'admin_finance'], true))
                <a class="home-tile" href="{{ route('dashboard.finance.index') }}">
                    <span class="home-tile-icon" aria-hidden="true">金</span>
                    <span><strong>Pembayaran Siswa</strong><small>Paket Rp{{ number_format($packageTotal, 0, ',', '.') }}, pelunasan tahap 2, fee referrer</small></span>
                </a>
            @endif
            @if(in_array($role, ['superadmin', 'admin_jobplacement'], true))
                <a class="home-tile" href="{{ route('dashboard.jobplacement.index') }}">
                    <span class="home-tile-icon" aria-hidden="true">職</span>
                    <span><strong>Status Job</strong><small>Status &amp; tanggal lolos job siswa</small></span>
                </a>
            @endif
            @if(in_array($role, ['superadmin', 'admin_akademik'], true))
                <a class="home-tile" href="{{ url('academic') }}">
                    <span class="home-tile-icon" aria-hidden="true">学</span>
                    <span><strong>Akademik</strong><small>Nilai, kehadiran, rapor</small></span>
                </a>
            @endif
        </div>

        <section class="panel mt-[22px]">
            <div class="panel-head"><h2>Akses cepat</h2></div>
            <div class="actions">
                @if(in_array($role, ['superadmin', 'admin_akademik'], true))
                    <a class="btn btn-secondary" href="{{ url('academic/students') }}">Data Siswa Akademik</a>
                    <a class="btn btn-secondary" href="{{ url('academic/attendances/monthly') }}">Rekap Kehadiran</a>
                    <a class="btn btn-secondary" href="{{ url('academic/reports/class') }}">Rapor Kelas</a>
                @endif
                @if(in_array($role, ['superadmin', 'admin_finance'], true))
                    <a class="btn btn-secondary" href="{{ route('dashboard.finance.index', ['arsip' => 1]) }}">Arsip Pembayaran</a>
                @endif
                @if(in_array($role, ['superadmin', 'admin_marketing'], true))
                    <a class="btn btn-secondary" href="{{ url('dashboard/users?tab=stdn&archived=1') }}">Arsip Siswa</a>
                @endif
                <a class="btn btn-secondary" href="{{ url('dashboard/change-pass/'.auth()->id()) }}">Ganti Password</a>
            </div>
        </section>
    </div>
</x-base>
