@php
    $tabs = [
        ['label' => 'Grafik & Analitik', 'route' => 'academic.dashboard', 'active' => request()->routeIs('academic.dashboard')],
        ['label' => 'Data Siswa & Kelas', 'route' => 'academic.students.index', 'active' => request()->routeIs('academic.students.*')],
        ['label' => 'Penilaian', 'route' => 'academic.assessments.index', 'active' => request()->routeIs('academic.assessments.*')],
        ['label' => 'Kedisiplinan & Presensi', 'route' => 'academic.attendances.monthly', 'active' => request()->routeIs('academic.attendances.*')],
        ['label' => 'Fisik Lari', 'route' => 'academic.running.index', 'active' => request()->routeIs('academic.running.*')],
        ['label' => 'Capaian JFT & JOB', 'route' => 'academic.achievements.index', 'active' => request()->routeIs('academic.achievements.*')],
    ];
    $more = [
        ['label' => 'Pelanggaran', 'route' => 'academic.violations.index', 'active' => request()->routeIs('academic.violations.*')],
        ['label' => 'Rapor', 'route' => 'academic.reports.class', 'active' => request()->routeIs('academic.reports.*')],
        ['label' => 'Kelas', 'route' => 'academic.classes.index', 'active' => request()->routeIs('academic.classes.*')],
        ['label' => 'Jenis Ujian', 'route' => 'academic.exam-types.index', 'active' => request()->routeIs('academic.exam-types.*')],
        ['label' => 'Periode', 'route' => 'academic.periods.index', 'active' => request()->routeIs('academic.periods.*')],
    ];
@endphp

<header class="academic-nav no-print">
    <div class="academic-nav-inner">
        <a class="academic-brand" href="{{ route('academic.dashboard') }}">
            <span class="brand-mark" aria-hidden="true">
                @if(! empty($branding['logo_url']))
                    <img src="{{ $branding['logo_url'] }}" alt="">
                @else
                    光
                @endif
            </span>
            <span class="academic-brand-text">
                <span class="academic-brand-name">{{ $branding['app_name'] }}</span>
                @if(! empty($branding['app_subname']))
                    <span class="academic-brand-sub">{{ $branding['app_subname'] }}</span>
                @endif
            </span>
            <span class="academic-role">{{ auth()->user()->roleLabel() }}</span>
        </a>

        <div class="academic-nav-actions">
            @can('admin')
                <a class="academic-cta" href="{{ route('academic.students.create') }}">Tambah Siswa</a>
            @endcan
            @can('superadmin')
                <button type="button" class="academic-icon-action" onclick="document.getElementById('branding-dialog').showModal()" aria-label="Edit branding" title="Edit branding"><img src="{{ url('assets/icons/key-round.svg') }}" alt=""></button>
            @endcan
            @can('admin')
                <a class="academic-icon-action" href="{{ route('academic.settings.backup.export') }}" aria-label="Ekspor backup Mitsu-in" title="Ekspor backup Mitsu-in"><img src="{{ url('assets/icons/download.svg') }}" alt=""></a>
            @endcan
            @can('superadmin')
                <a class="academic-icon-action" href="{{ route('academic.settings.index') }}" aria-label="Pengaturan" title="Pengaturan"><img src="{{ url('assets/icons/settings.svg') }}" alt=""></a>
            @endcan
            <a class="academic-back" href="{{ url('dashboard') }}">Kembali</a>
        </div>
    </div>

    <nav class="academic-tabs" aria-label="Navigasi akademik">
        <div class="academic-tabs-inner">
            @foreach($tabs as $tab)
                <a href="{{ route($tab['route']) }}" class="{{ $tab['active'] ? 'active' : '' }}">{{ $tab['label'] }}</a>
            @endforeach
            <details class="academic-more">
                <summary>Lainnya</summary>
                <div class="academic-more-menu">
                    @foreach($more as $item)
                        <a href="{{ route($item['route']) }}" class="{{ $item['active'] ? 'active' : '' }}">{{ $item['label'] }}</a>
                    @endforeach
                    @can('admin')
                        <a href="{{ route('academic.students.import.form') }}" class="{{ request()->routeIs('academic.students.import.*') ? 'active' : '' }}">Impor</a>
                        <a href="{{ route('academic.settings.backup') }}" class="{{ request()->routeIs('academic.settings.backup*') ? 'active' : '' }}">Backup</a>
                    @endcan
                    @can('superadmin')
                        <a href="{{ route('academic.settings.index') }}" class="{{ request()->routeIs('academic.settings.index') ? 'active' : '' }}">Pengaturan</a>
                    @endcan
                </div>
            </details>
        </div>
    </nav>
</header>

@can('superadmin')
    @include('academic.partials.branding-dialog')
@endcan
