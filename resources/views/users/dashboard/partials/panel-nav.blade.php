<nav class="academic-nav" aria-label="Navigasi panel">
    <div class="academic-nav-inner">
        <a class="academic-brand" href="{{ url('dashboard') }}">
            <span class="brand-mark" aria-hidden="true">
                @if(! empty($branding['logo_url']))
                    <img src="{{ $branding['logo_url'] }}" alt="">
                @else
                    光
                @endif
            </span>
            <span>{{ $branding['app_name'] }} <small>{{ auth()->user()->roleLabel() }}</small></span>
        </a>

        @php($navRole = auth()->user()->role)
        <div class="academic-links">
            @if(in_array($navRole, ['superadmin', 'admin_marketing'], true))
                <a href="{{ url('dashboard/users') }}" class="{{ request()->is('dashboard/users') || request()->is('dashboard/students') || request()->is('dashboard/referrals') || request()->is('dashboard/admins') ? 'active' : '' }}">Kelola User</a>
            @endif
            @if(in_array($navRole, ['superadmin', 'admin_akademik'], true))
                <a href="{{ url('academic') }}" class="{{ request()->is('academic*') ? 'active' : '' }}">Akademik</a>
            @endif
            @if(in_array($navRole, ['superadmin', 'admin_finance'], true))
                <a href="{{ route('dashboard.finance.index') }}" class="{{ request()->is('dashboard/finance*') ? 'active' : '' }}">Pembayaran</a>
            @endif
            @if(in_array($navRole, ['superadmin', 'admin_jobplacement'], true))
                <a href="{{ route('dashboard.jobplacement.index') }}" class="{{ request()->is('dashboard/jobplacement*') ? 'active' : '' }}">Status Job</a>
            @endif
            @if($navRole === 'sensei')
                <a href="{{ url('academic') }}" class="{{ request()->is('academic') ? 'active' : '' }}">Dashboard Akademik</a>
                <a href="{{ url('academic/students') }}" class="{{ request()->is('academic/students*') ? 'active' : '' }}">Data Siswa</a>
                <a href="{{ url('academic/classes') }}" class="{{ request()->is('academic/classes*') ? 'active' : '' }}">Kelas</a>
            @endif

            <a class="academic-back" href="{{ url('dashboard/edit-user/'.auth()->id()) }}">Edit Profil</a>
            <a class="academic-back" href="{{ url('dashboard/change-pass/'.auth()->id()) }}">Ganti Password</a>
            <a class="academic-back" href="{{ url('logout') }}">Logout</a>
        </div>
    </div>
</nav>
