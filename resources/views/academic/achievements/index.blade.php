<x-academic title="Capaian JFT & Job">
    <div class="page-head">
        <div>
            <h1>Capaian JFT & Job</h1>
            <p>JFT: 0–250 poin. Kategori A2 bila ≥ 200, A2.1 bila ≥ 175, A1 bila ≥ 145. Status job dan status siswa tidak saling mengubah otomatis.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('academic.reports.class', ['kelas_id' => $kelasId]) }}">Rekap Kelas</a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('academic.achievements.index') }}">
        <div class="field">
            <label for="kelas_id">Kelas</label>
            <select id="kelas_id" name="kelas_id" onchange="this.form.submit()">
                <option value="all" @selected($kelasId === 'all')>Semua kelas</option>
                <option value="none" @selected($kelasId === 'none')>Tanpa kelas</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) $class->id === $kelasId)>{{ $class->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="actions">
            <button class="btn btn-secondary" type="submit">Terapkan</button>
        </div>
    </form>

    <section class="panel">
        <div class="panel-head">
            <h2>Data Capaian</h2>
            <span class="muted">{{ $students->count() }} siswa</span>
        </div>

        @if($students->isEmpty())
            <p class="empty">Tidak ada siswa aktif pada pilihan kelas ini.</p>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>JFT</th>
                            <th>Job</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php($jftCategory = $jftService->category($student->jft?->poin))
                            @php($jobStatus = $student->job?->status?->value ?? 'Belum Ikut')
                            @php($inconsistent = ($jobStatus === 'Lolos Job' && $student->status?->value !== 'Lolos Job')
                                || ($student->status?->value === 'Lolos Job' && $jobStatus !== 'Lolos Job'))
                            <tr>
                                <td>
                                    <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                    <br><span class="muted nis">{{ $student->nis }}</span>
                                </td>
                                <td>
                                    @if($student->jft)
                                        <strong>{{ $student->jft->poin }}</strong>
                                        @if($jftCategory)
                                            <br><span class="badge {{ $jftCategory['class'] }}">{{ $jftCategory['label'] }}</span>
                                        @endif
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $jobStatus === 'Lolos Job' ? 'badge-ok' : ($jobStatus === 'Gagal / Re-interview' ? 'badge-danger' : 'badge-warn') }}">
                                        {{ $jobStatus }}
                                    </span>
                                    @if($student->job?->nama_perusahaan)
                                        <br><span class="muted">{{ $student->job->nama_perusahaan }}</span>
                                    @endif
                                    @if($inconsistent)
                                        <br><span class="issue-warning">Status job dan status siswa tidak konsisten.</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <details class="row-editor">
                                            <summary>Atur JFT</summary>
                                            <div>
                                                <form method="POST" action="{{ route('academic.achievements.jft') }}">
                                                    @csrf
                                                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                    <div class="form-grid compact-grid">
                                                        <div class="field">
                                                            <label>Poin JFT</label>
                                                            <input type="number" name="poin" min="0" max="250" value="{{ $student->jft?->poin ?? 0 }}" required>
                                                        </div>
                                                        <div class="field">
                                                            <label>Tanggal ujian</label>
                                                            <input type="date" name="tanggal_ujian" value="{{ $student->jft?->tanggal_ujian?->toDateString() }}">
                                                        </div>
                                                        <div class="field field-wide">
                                                            <label>Nomor registrasi</label>
                                                            <input type="text" name="nomor_registrasi" maxlength="80" value="{{ $student->jft?->nomor_registrasi }}">
                                                        </div>
                                                    </div>
                                                    <div class="form-actions">
                                                        <button class="btn btn-small" type="submit">Simpan JFT</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </details>

                                        <details class="row-editor">
                                            <summary>Atur Job</summary>
                                            <div>
                                                <form method="POST" action="{{ route('academic.achievements.job') }}">
                                                    @csrf
                                                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                    <div class="form-grid compact-grid">
                                                        <div class="field">
                                                            <label>Status job</label>
                                                            <select name="status" required>
                                                                @foreach($jobStatuses as $status)
                                                                    <option value="{{ $status->value }}" @selected($jobStatus === $status->value)>{{ $status->label() }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="field">
                                                            <label>SO</label>
                                                            <input type="text" name="so" maxlength="120" value="{{ $student->job?->so }}">
                                                        </div>
                                                        <div class="field">
                                                            <label>Jenis pekerjaan</label>
                                                            <input type="text" name="jenis_pekerjaan" maxlength="120" value="{{ $student->job?->jenis_pekerjaan }}">
                                                        </div>
                                                        <div class="field">
                                                            <label>Penempatan</label>
                                                            <input type="text" name="penempatan" maxlength="120" value="{{ $student->job?->penempatan }}">
                                                        </div>
                                                        <div class="field">
                                                            <label>Nama perusahaan</label>
                                                            <input type="text" name="nama_perusahaan" maxlength="160" value="{{ $student->job?->nama_perusahaan }}">
                                                        </div>
                                                        <div class="field">
                                                            <label>Tanggal interview</label>
                                                            <input type="date" name="tanggal_interview" value="{{ $student->job?->tanggal_interview?->toDateString() }}">
                                                        </div>
                                                    </div>
                                                    <div class="form-actions">
                                                        <button class="btn btn-small" type="submit">Simpan Job</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </details>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-academic>
