<x-academic title="Akademik">
    <div class="page-head">
        <div>
            <h1>Akademik</h1>
            <p>Ringkasan data akademik Mitsu-in.</p>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('academic.assessments.index') }}">Input Nilai</a>
            @can('admin')
                <a class="btn btn-secondary" href="{{ route('academic.students.import.form') }}">Impor Siswa</a>
                <a class="btn btn-secondary" href="{{ route('academic.students.create') }}">Tambah Siswa</a>
            @endcan
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-label">Total Siswa</span>
            <strong class="stat-value">{{ number_format($totalStudents, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Siswa Aktif</span>
            <strong class="stat-value">{{ number_format($activeStudents, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Kelas</span>
            <strong class="stat-value">{{ number_format($totalClasses, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Akun Tertaut</span>
            <strong class="stat-value">{{ number_format($linkedAccounts, 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Periode Berjalan</span>
            <strong class="stat-value">{{ number_format($openPeriods, 0, ',', '.') }}</strong>
        </div>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Siswa terbaru</h2>
            <a href="{{ route('academic.students.index') }}">Lihat semua</a>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentStudents as $student)
                        <tr>
                            <td>{{ $student->nis }}</td>
                            <td><a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a></td>
                            <td>{{ $student->namaKelas() }}</td>
                            <td><span class="badge badge-{{ $student->status?->value === 'Aktif' ? 'ok' : 'muted' }}">{{ $student->status?->label() }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">Belum ada data siswa. Mulai dari impor backup atau tambah manual.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-academic>
