<x-base title="Status Job Siswa" body-class="academic-app" no-main>
    <x-slot:head>
        @vite(['resources/css/academic-ui.css'])
    </x-slot:head>

    @include('users.dashboard.partials.panel-nav')

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel Jobplacement</span>
                <h1>Status &amp; Tanggal Lolos Job</h1>
                <p>Hanya status dan tanggal lolos job siswa yang dapat diubah di panel ini.</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ url('dashboard') }}">Kembali</a>
            </div>
        </div>

        <form class="filter-bar" method="GET" action="{{ route('dashboard.jobplacement.index') }}">
            <div class="field">
                <label for="q">Cari siswa</label>
                <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Nama atau NIS">
            </div>
            <div class="field">
                <label for="status">Status job</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach($statuses as $option)
                        <option value="{{ $option->value }}" @selected($status === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="actions">
                <button class="btn" type="submit">Terapkan</button>
                <a class="btn btn-secondary" href="{{ route('dashboard.jobplacement.index') }}">Reset</a>
            </div>
        </form>

        <section class="panel">
            <div class="panel-head">
                <h2>Daftar Siswa</h2>
                <span class="badge">{{ $students->total() }} siswa</span>
            </div>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>Kelas / Cabang</th>
                            <th>Status job</th>
                            <th>Tanggal lolos job</th>
                            <th class="actions-col">Simpan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $student)
                            @php($jobStatus = $student->job?->status?->value ?? 'Belum Ikut')
                            <tr>
                                <td>
                                    <strong>{{ $student->nama }}</strong>
                                    <br><small class="nis">{{ $student->nis }}</small>
                                    @if($student->user)
                                        <br><small class="muted">{{ $student->user->email }}</small>
                                    @endif
                                </td>
                                <td>
                                    {{ $student->schoolClass?->nama ?? '—' }}
                                    <br><small class="muted">{{ $student->branch?->nama ?? '—' }}</small>
                                </td>
                                <td colspan="3">
                                    <form method="POST" action="{{ route('dashboard.jobplacement.update', $student) }}" class="filter-bar" style="margin:0;padding:0;background:none;border:0">
                                        @csrf
                                        <div class="field">
                                            <select name="status" aria-label="Status job {{ $student->nama }}" required>
                                                @foreach($statuses as $option)
                                                    <option value="{{ $option->value }}" @selected($jobStatus === $option->value)>{{ $option->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <input type="date" name="tanggal_lulus_job" aria-label="Tanggal lolos job {{ $student->nama }}" value="{{ old('tanggal_lulus_job', $student->tanggal_lulus_job?->toDateString()) }}">
                                        </div>
                                        <div class="actions">
                                            <button class="btn btn-small" type="submit">Simpan</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Tidak ada siswa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $students->links('academic.partials.pagination') }}
        </section>
    </div>
</x-base>
