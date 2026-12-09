<nav class="academic-nav" aria-label="Navigasi panel">
    <div class="academic-nav-inner">
        <a class="academic-brand" href="{{ url('dashboard') }}">
            <span class="brand-mark" aria-hidden="true">光</span>
            <span>Mitsu-in <small>{{ auth()->user()->role === 'admn' ? 'Panel Admin' : 'Panel Sensei' }}</small></span>
        </a>

        <div class="academic-links">
            @if(auth()->user()->role === 'admn')
                <a href="{{ url('dashboard/students') }}" class="{{ request()->is('dashboard/students') ? 'active' : '' }}">Data Siswa</a>
                <a href="{{ url('dashboard/referrals') }}" class="{{ request()->is('dashboard/referrals') ? 'active' : '' }}">Referral</a>
                <a href="{{ url('dashboard/admins') }}" class="{{ request()->is('dashboard/admins') ? 'active' : '' }}">Admin</a>
                <a href="{{ url('dashboard/groups') }}" class="{{ request()->is('dashboard/groups*') ? 'active' : '' }}">Grup</a>
                <a href="{{ url('dashboard/manage-exam') }}" class="{{ request()->is('dashboard/*exam*') ? 'active' : '' }}">Ujian</a>
                <a href="{{ url('academic') }}" class="{{ request()->is('academic*') ? 'active' : '' }}">Akademik</a>
            @else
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
