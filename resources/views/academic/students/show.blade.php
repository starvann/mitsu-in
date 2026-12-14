<x-academic :title="'Siswa — '.$student->nama">
    <div class="page-head">
        <div>
            <h1>{{ $student->nama }}</h1>
            <p><span class="nis">{{ $student->nis }}</span> · {{ $student->namaKelas() }}</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('academic.students.index') }}">Daftar Siswa</a>
            <a class="btn" href="{{ route('academic.reports.student', $student) }}">Buka Rapor</a>
            @can('admin')
                <a class="btn btn-secondary" href="{{ route('academic.students.edit', $student) }}">Edit Siswa</a>
            @endcan
        </div>
    </div>

    <div class="section-split">
        <section class="panel">
            <div class="panel-head">
                <h2>Ringkasan akademik</h2>
                <span class="muted">{{ $summary['month']->locale('id')->translatedFormat('F Y') }}</span>
            </div>
            <dl class="identity-grid">
                <div><dt>Kehadiran</dt><dd>{{ $summary['attendance']['persen'] ?? 0 }}%</dd></div>
                <div><dt>Poin disiplin</dt><dd>{{ $summary['discipline']['points'] }}</dd></div>
                <div><dt>Status disiplin</dt><dd>{{ $summary['discipline']['level']['label'] }}</dd></div>
                <div><dt>JFT</dt><dd>{{ $summary['jft']['poin'] ?? '—' }} {{ $summary['jft']['category']['label'] ?? '' }}</dd></div>
                <div><dt>Ujikom</dt><dd>{{ collect($summary['ujikom'])->pluck('value')->filter()->avg() ? number_format(collect($summary['ujikom'])->pluck('value')->filter()->avg(), 2, ',', '.') : '—' }}</dd></div>
                <div><dt>Lari</dt><dd>{{ $summary['running']->count() }} sesi</dd></div>
            </dl>
            @if($summary['warnings'])
                <ul class="flash warning">
                    @foreach($summary['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach
                </ul>
            @endif
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Identitas</h2>
                <span class="badge {{ $student->status?->value === 'Aktif' ? 'badge-ok' : 'badge-muted' }}">{{ $student->status?->label() }}</span>
            </div>

            <dl class="identity-grid">
                <div><dt>NIS</dt><dd class="nis">{{ $student->nis }}</dd></div>
                <div><dt>Nama</dt><dd>{{ $student->nama }}</dd></div>
                <div><dt>Jenis kelamin</dt><dd>{{ $student->jenis_kelamin?->label() ?? '—' }}</dd></div>
                <div><dt>Kelas</dt><dd>{{ $student->namaKelas() }}</dd></div>
                <div><dt>Tempat, tanggal lahir</dt><dd>{{ $student->ttl ?: '—' }}</dd></div>
                <div><dt>No HP</dt><dd>{{ $student->no_hp ?: '—' }}</dd></div>
                <div><dt>Sekolah asal</dt><dd>{{ $student->sekolah_asal ?: '—' }}</dd></div>
                <div><dt>Status keberadaan</dt><dd>{{ $student->status_keberadaan?->label() ?? '—' }}</dd></div>
                <div><dt>Tanggal masuk LPK</dt><dd>{{ $student->tanggal_masuk?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>Tanggal lulus job</dt><dd>{{ $student->tanggal_lulus_job?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>Kelompok impor</dt><dd>{{ $student->kelompok_impor ?: '—' }}</dd></div>
                <div><dt>LPK / Angkatan / No urut</dt><dd>{{ trim(($student->kode_lpk ?? '—').' / '.($student->angkatan ?? '—').' / '.($student->no_urut ?? '—')) }}</dd></div>
                <div class="field-wide"><dt>Alamat</dt><dd>{{ $student->alamat ?: '—' }}</dd></div>
                <div class="field-wide"><dt>Catatan</dt><dd>{{ $student->catatan ?: '—' }}</dd></div>
            </dl>
        </section>

        <div>
            <section class="panel">
                <div class="panel-head">
                    <h2>Akun login</h2>
                </div>

                @if($student->user)
                    <p>
                        <strong>{{ $student->user->nama }}</strong><br>
                        <span class="muted">{{ $student->user->email }}</span>
                    </p>
                    @can('admin')
                        <form method="POST" action="{{ route('academic.students.unlink', $student) }}"
                              onsubmit="return confirm('Lepas tautan akun ini dari siswa?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger btn-small" type="submit">Lepas Tautan</button>
                        </form>
                    @endcan
                @else
                    <p class="muted">Belum tertaut ke akun siswa.</p>
                    @can('admin')
                        <form method="POST" action="{{ route('academic.students.link', $student) }}">
                            @csrf
                            <div class="field">
                                <label for="user_id">Pilih akun siswa</label>
                                <select id="user_id" name="user_id" required data-searchable>
                                    <option value="">—</option>
                                    @foreach($availableAccounts as $account)
                                        <option value="{{ $account->id }}">{{ $account->nama }} — {{ $account->email }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-actions">
                                <button class="btn btn-small" type="submit">Tautkan</button>
                            </div>
                        </form>
                        <p class="helper-text">Hanya akun berperan siswa yang sudah diterima dan belum tertaut.</p>
                    @endcan
                @endif
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>Dokumen</h2>
                </div>
                <dl class="identity-grid">
                    <div><dt>Pas foto</dt><dd>@if($student->dok_pas_foto)<a href="{{ $student->dok_pas_foto }}" target="_blank" rel="noopener">Buka</a>@else — @endif</dd></div>
                    <div><dt>KTP</dt><dd>@if($student->dok_ktp)<a href="{{ $student->dok_ktp }}" target="_blank" rel="noopener">Buka</a>@else — @endif</dd></div>
                    <div><dt>Akta</dt><dd>@if($student->dok_akta)<a href="{{ $student->dok_akta }}" target="_blank" rel="noopener">Buka</a>@else — @endif</dd></div>
                    <div><dt>Ijazah</dt><dd>@if($student->dok_ijazah)<a href="{{ $student->dok_ijazah }}" target="_blank" rel="noopener">Buka</a>@else — @endif</dd></div>
                    <div><dt>Surat izin ortu</dt><dd>@if($student->dok_surat_izin_ortu)<a href="{{ $student->dok_surat_izin_ortu }}" target="_blank" rel="noopener">Buka</a>@else — @endif</dd></div>
                    <div><dt>MCU 1</dt><dd>@if($student->dok_mcu1)<a href="{{ $student->dok_mcu1 }}" target="_blank" rel="noopener">Buka</a>@else — @endif</dd></div>
                </dl>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>Job & JFT</h2>
                </div>
                <dl class="identity-grid">
                    <div><dt>Status job</dt><dd>{{ $student->job?->status?->label() ?? 'Belum Ikut' }}</dd></div>
                    <div><dt>Jenis pekerjaan</dt><dd>{{ $student->job?->jenis_pekerjaan ?: '—' }}</dd></div>
                    <div><dt>SO</dt><dd>{{ $student->job?->so ?: '—' }}</dd></div>
                    <div><dt>Penempatan</dt><dd>{{ $student->job?->penempatan ?: '—' }}</dd></div>
                    <div><dt>Poin JFT</dt><dd>{{ $student->jft?->poin ?? 0 }}</dd></div>
                </dl>
                <p class="helper-text">Kelola capaian pada menu JFT &amp; Job. Rapor lengkap tersedia melalui tombol Buka Rapor.</p>
            </section>
        </div>
    </div>
</x-academic>
