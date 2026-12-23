<x-academic title="Capaian JFT & Job">
    <div class="page-head">
        <div>
            <h1>Capaian JFT & Job</h1>
            <p>JFT: 0–250 poin. Kategori A2 bila ≥ 200, A2.1 bila ≥ 175, A1 bila ≥ 145. Status siswa otomatis menjadi Lolos Job bila status job Lolos Job.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('academic.reports.class', ['kelas_id' => $kelasId]) }}">Rekap Kelas</a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('academic.achievements.index') }}">
        <div class="field">
            <label for="q">Cari siswa</label>
            <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Nama atau NIS">
        </div>
        <div class="field">
            <label for="status">Status job</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                @foreach($jobStatuses as $option)
                    <option value="{{ $option->value }}" @selected($status === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="kelas_id">Kelas</label>
            <select id="kelas_id" name="kelas_id" onchange="this.form.submit()" data-searchable>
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
                <table class="data-table achievement-table">
                    <thead>
                        <tr>
                            <th>Siswa &amp; Kelas</th>
                            <th class="num-col">Skor JFT<br><span class="th-sub">0–250</span></th>
                            <th>Level JFT &amp; Warna</th>
                            <th>Status Job</th>
                            <th>SO (Sending Organization)</th>
                            <th>Jenis Pekerjaan</th>
                            <th>Penempatan (Prefektur)</th>
                            <th class="actions-col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php($jftCategory = $jftService->category($student->jft?->poin))
                            @php($points = $student->jft?->poin)
                            @php($color = $points === null ? '—' : ($points < 145 ? 'Warna Merah' : ($points >= 200 ? 'Warna Biru (Lolos)' : 'Warna Hitam')))
                            @php($jobStatus = $student->job?->status?->value ?? 'Belum Ikut')
                            @php($inconsistent = ($jobStatus === 'Lolos Job' && $student->status?->value !== 'Lolos Job')
                                || ($student->status?->value === 'Lolos Job' && $jobStatus !== 'Lolos Job'))
                            <tr>
                                <td>
                                    <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                    <br><span class="muted nis">{{ $student->nis }}</span>
                                    <br><span class="muted">Kelas {{ $student->namaKelas() }}</span>
                                </td>
                                <td class="num-col">
                                    @if($points !== null)
                                        <strong>{{ $points }}</strong>
                                        <span class="muted">/ 250</span>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($jftCategory)
                                        <span class="badge {{ $jftCategory['class'] }}">{{ $jftCategory['level'] }}</span>
                                        <br><span class="muted">{{ $color }}</span>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $jobStatus === 'Lolos Job' ? 'badge-ok' : ($jobStatus === 'Gagal / Re-interview' ? 'badge-danger' : 'badge-warn') }}">
                                        {{ $jobStatus }}
                                    </span>
                                    @if($inconsistent)
                                        <br><span class="issue-warning">Status job dan status siswa tidak konsisten.</span>
                                    @endif
                                </td>
                                <td>{{ $student->job?->so ?: '—' }}</td>
                                <td>
                                    <strong>{{ $student->job?->jenis_pekerjaan ?: '—' }}</strong>
                                    @if($student->job?->nama_perusahaan)
                                        <br><span class="muted">{{ $student->job->nama_perusahaan }}</span>
                                    @endif
                                </td>
                                <td>{{ $student->job?->penempatan ?: '—' }}</td>
                                <td class="actions-col">
                                    <button type="button" class="btn btn-secondary btn-small"
                                            onclick="document.getElementById('achievement-{{ $student->id }}').showModal()">Update</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @foreach($students as $student)
        @php($jobStatus = $student->job?->status?->value ?? 'Belum Ikut')
        <dialog id="achievement-{{ $student->id }}" class="ui-dialog achievement-dialog">
            <div class="ui-dialog-head">
                <div>
                    <h2>Update Pencapaian JFT &amp; Job</h2>
                    <p>{{ $student->nama }} · <span class="nis">{{ $student->nis }}</span> · {{ $student->namaKelas() }}</p>
                </div>
                <button type="button" class="ui-modal-close" aria-label="Tutup"
                        onclick="this.closest('dialog').close()">&times;</button>
            </div>
            <form method="POST" action="{{ route('academic.achievements.save') }}">
                @csrf
                <input type="hidden" name="student_id" value="{{ $student->id }}">
                <div class="ui-dialog-body">
                    <section class="achievement-section achievement-jft">
                        <div class="achievement-section-head">
                            <h3>Hasil Ujian JFT-Basic A2</h3>
                            <span class="muted">Skala 0–250 poin</span>
                        </div>
                        <div class="form-grid compact-grid">
                            <div class="field">
                                <label>Poin JFT (0–250)</label>
                                <input type="number" name="poin" min="0" max="250" value="{{ $student->jft?->poin ?? 0 }}" required>
                            </div>
                            <div class="field">
                                <label>Tanggal ujian</label>
                                <input type="date" name="tanggal_ujian" value="{{ $student->jft?->tanggal_ujian?->toDateString() }}">
                            </div>
                            <div class="field field-wide">
                                <label>Nomor sertifikat / registrasi JFT</label>
                                <input type="text" name="nomor_registrasi" maxlength="80" value="{{ $student->jft?->nomor_registrasi }}" placeholder="Contoh: JFT-2026-ID-0982">
                            </div>
                        </div>
                    </section>

                    @can('jobplacement')
                    <section class="achievement-section achievement-job">
                        <div class="achievement-section-head">
                            <h3>Data Job &amp; Penyaluran Kerja ke Jepang</h3>
                        </div>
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
                                <label>Lembaga SO</label>
                                <input type="text" name="so" maxlength="120" value="{{ $student->job?->so }}" placeholder="Contoh: PT Minori">
                            </div>
                            <div class="field">
                                <label>Jenis pekerjaan</label>
                                <input type="text" name="jenis_pekerjaan" maxlength="120" value="{{ $student->job?->jenis_pekerjaan }}" placeholder="Contoh: Kaigo / Caregiver">
                            </div>
                            <div class="field">
                                <label>Penempatan (Prefektur)</label>
                                <input type="text" name="penempatan" maxlength="120" value="{{ $student->job?->penempatan }}" placeholder="Contoh: Tokyo">
                            </div>
                            <div class="field">
                                <label>Nama perusahaan / kumiai</label>
                                <input type="text" name="nama_perusahaan" maxlength="160" value="{{ $student->job?->nama_perusahaan }}">
                            </div>
                            <div class="field">
                                <label>Tanggal interview</label>
                                <input type="date" name="tanggal_interview" value="{{ $student->job?->tanggal_interview?->toDateString() }}">
                            </div>
                        </div>
                    </section>
                    @endcan
                </div>
                <div class="ui-dialog-foot">
                    <button type="button" class="btn btn-secondary" onclick="this.closest('dialog').close()">Batal</button>
                    <button type="submit" class="btn">Simpan</button>
                </div>
            </form>
        </dialog>
    @endforeach
</x-academic>
