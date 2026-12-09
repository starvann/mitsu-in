<x-base title="Dashboard" body-class="academic-app" no-main>
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/ui.css') }}">
    </x-slot:head>

    @include('users.dashboard.partials.panel-nav')

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel Admin</span>
                <h1>Halo, {{ auth()->user()->nama }}</h1>
                <p>Kelola data siswa, referral, grup, ujian, dan modul akademik dari satu tempat.</p>
            </div>
            <div class="actions">
                <a class="btn" href="{{ url('academic') }}">Buka Akademik</a>
            </div>
        </div>

        <div class="home-grid">
            <a class="home-tile" href="{{ url('dashboard/students') }}">
                <span class="home-tile-icon" aria-hidden="true">人</span>
                <span><strong>Data Siswa</strong><small>Akun dan profil siswa</small></span>
            </a>
            <a class="home-tile" href="{{ url('dashboard/referrals') }}">
                <span class="home-tile-icon" aria-hidden="true">縁</span>
                <span><strong>Data Referral</strong><small>Pendaftar dari referral</small></span>
            </a>
            <a class="home-tile" href="{{ url('dashboard/admins') }}">
                <span class="home-tile-icon" aria-hidden="true">管</span>
                <span><strong>Data Admin</strong><small>Akun pengelola</small></span>
            </a>
            <a class="home-tile" href="{{ url('dashboard/groups') }}">
                <span class="home-tile-icon" aria-hidden="true">組</span>
                <span><strong>Kelola Grup</strong><small>Kelompok dan anggota</small></span>
            </a>
            <a class="home-tile" href="{{ url('dashboard/manage-exam') }}">
                <span class="home-tile-icon" aria-hidden="true">試</span>
                <span><strong>Kelola Ujian</strong><small>Ujian dan hasil</small></span>
            </a>
            <a class="home-tile" href="{{ url('academic') }}">
                <span class="home-tile-icon" aria-hidden="true">学</span>
                <span><strong>Akademik</strong><small>Nilai, kehadiran, rapor</small></span>
            </a>
        </div>

        <section class="panel" style="margin-top:22px">
            <div class="panel-head"><h2>Akses cepat</h2></div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ url('academic/students') }}">Data Siswa Akademik</a>
                <a class="btn btn-secondary" href="{{ url('academic/attendances/monthly') }}">Rekap Kehadiran</a>
                <a class="btn btn-secondary" href="{{ url('academic/reports/class') }}">Rapor Kelas</a>
                <a class="btn btn-secondary" href="{{ url('dashboard/change-pass/'.auth()->id()) }}">Ganti Password</a>
            </div>
        </section>
    </div>
</x-base>
