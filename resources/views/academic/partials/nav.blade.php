<nav class="academic-nav" aria-label="Navigasi akademik">
    <div class="academic-nav-inner">
        <a class="academic-brand" href="{{ route('academic.dashboard') }}">
            <span class="brand-mark" aria-hidden="true">光</span>
            <span>Mitsu-in <small>Akademik</small></span>
        </a>
        <div class="academic-links">
            <a href="{{ route('academic.dashboard') }}" class="{{ request()->routeIs('academic.dashboard') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('academic.assessments.index') }}" class="{{ request()->routeIs('academic.assessments.*') ? 'active' : '' }}">Penilaian</a>
            <a href="{{ route('academic.attendances.index') }}" class="{{ request()->routeIs('academic.attendances.*') ? 'active' : '' }}">Kehadiran</a>
            <a href="{{ route('academic.violations.index') }}" class="{{ request()->routeIs('academic.violations.*') ? 'active' : '' }}">Pelanggaran</a>
            <a href="{{ route('academic.running.index') }}" class="{{ request()->routeIs('academic.running.*') ? 'active' : '' }}">Lari</a>
            <a href="{{ route('academic.achievements.index') }}" class="{{ request()->routeIs('academic.achievements.*') ? 'active' : '' }}">JFT &amp; Job</a>
            <a href="{{ route('academic.reports.class') }}" class="{{ request()->routeIs('academic.reports.*') ? 'active' : '' }}">Rapor</a>
            <a href="{{ route('academic.classes.index') }}" class="{{ request()->routeIs('academic.classes.*') ? 'active' : '' }}">Kelas</a>
            <a href="{{ route('academic.students.index') }}" class="{{ request()->routeIs('academic.students.index') || request()->routeIs('academic.students.show') ? 'active' : '' }}">Siswa</a>
            <a href="{{ route('academic.exam-types.index') }}" class="{{ request()->routeIs('academic.exam-types.*') ? 'active' : '' }}">Jenis Ujian</a>
            <a href="{{ route('academic.periods.index') }}" class="{{ request()->routeIs('academic.periods.*') ? 'active' : '' }}">Periode</a>
            @can('admin')
                <a href="{{ route('academic.students.import.form') }}" class="{{ request()->routeIs('academic.students.import.*') ? 'active' : '' }}">Impor</a>
            @endcan
            <a class="academic-back" href="{{ url('dashboard') }}">Kembali</a>
        </div>
    </div>
</nav>
