<div class="tab-bar attendance-tabs">
    <a class="tab {{ $tab === 'aktif' ? 'active' : '' }}"
       href="{{ route($routeName, array_merge(request()->query(), ['tab' => 'aktif'])) }}">Siswa Aktif</a>
    <a class="tab {{ $tab === 'nonaktif' ? 'active' : '' }}"
       href="{{ route($routeName, array_merge(request()->query(), ['tab' => 'nonaktif'])) }}">Siswa Nonaktif / Lolos Job</a>
</div>
