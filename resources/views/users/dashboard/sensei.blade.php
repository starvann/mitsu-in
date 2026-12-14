<x-base title="Dashboard Sensei" body-class="academic-app" no-main>
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/ui.css') }}">
    </x-slot:head>

    @include('users.dashboard.partials.panel-nav')

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel Sensei</span>
                <h1>Halo, {{ auth()->user()->nama }}</h1>
                <p>Kelola data akademik siswa: nilai, kehadiran, kedisiplinan, dan capaian.</p>
            </div>
            <div class="actions">
                <a class="btn" href="{{ url('academic') }}">Dashboard Akademik</a>
            </div>
        </div>

        <div class="home-grid">
            <a class="home-tile" href="{{ url('academic/students') }}">
                <span class="home-tile-icon" aria-hidden="true">人</span>
                <span><strong>Data Siswa</strong><small>Profil dan kelas siswa</small></span>
            </a>
            <a class="home-tile" href="{{ url('academic/assessments') }}">
                <span class="home-tile-icon" aria-hidden="true">点</span>
                <span><strong>Penilaian</strong><small>Input nilai bab dan ujian</small></span>
            </a>
            <a class="home-tile" href="{{ url('academic/attendances') }}">
                <span class="home-tile-icon" aria-hidden="true">出</span>
                <span><strong>Kehadiran</strong><small>Presensi harian dan rekap</small></span>
            </a>
            <a class="home-tile" href="{{ url('academic/violations') }}">
                <span class="home-tile-icon" aria-hidden="true">規</span>
                <span><strong>Kedisiplinan</strong><small>Catatan pelanggaran</small></span>
            </a>
            <a class="home-tile" href="{{ url('academic/running') }}">
                <span class="home-tile-icon" aria-hidden="true">走</span>
                <span><strong>Tes Lari</strong><small>Sesi dan catatan waktu</small></span>
            </a>
            <a class="home-tile" href="{{ url('academic/achievements') }}">
                <span class="home-tile-icon" aria-hidden="true">成</span>
                <span><strong>JFT &amp; Job</strong><small>Capaian dan status job</small></span>
            </a>
        </div>

        <section class="panel" style="margin-top:22px">
            <div class="panel-head"><h2>Akses cepat</h2></div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ url('academic/classes') }}">Kelas</a>
                <a class="btn btn-secondary" href="{{ url('academic/reports/class') }}">Rapor Kelas</a>
                <a class="btn btn-secondary" href="{{ url('dashboard/change-pass/'.auth()->id()) }}">Ganti Password</a>
            </div>
        </section>
    </div>
</x-base>
