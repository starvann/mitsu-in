<x-report :title="'Rapor — '.$data['student']->nama">
    <div class="report-sheet">
        <header class="report-header">
            <div>
                @if(! empty($branding['logo_url']))
                    <img class="report-logo" src="{{ $branding['logo_url'] }}" alt="">
                @endif
                <span class="report-eyebrow">{{ $branding['app_subname'] ?: $branding['app_name'] }}</span>
                <h1>Rapor Siswa</h1>
                <p>
                    Kelas {{ $data['student']->namaKelas() }}
                    · Kehadiran {{ $data['month']->locale('id')->translatedFormat('F Y') }}
                </p>
            </div>
            <div class="report-meta">
                @if($data['student']->status)
                    <span class="badge badge-ok report-status-badge">{{ $data['student']->status->label() }}</span>
                @endif
            </div>
        </header>

        <section class="report-section identity-grid">
            <div><dt>Nama</dt><dd>{{ $data['student']->nama }}</dd></div>
            <div><dt>NIS</dt><dd class="nis">{{ $data['student']->nis }}</dd></div>
            <div><dt>Kelas</dt><dd>{{ $data['student']->namaKelas() }}</dd></div>
            <div><dt>Jenis kelamin</dt><dd>{{ $data['student']->jenis_kelamin?->label() ?? '—' }}</dd></div>
            <div><dt>Status siswa</dt><dd>{{ $data['student']->status?->label() ?? '—' }}</dd></div>
            <div><dt>No HP</dt><dd class="nis">{{ $data['student']->no_hp ?: '—' }}</dd></div>
            <div><dt>Tempat, tanggal lahir</dt><dd>{{ $data['student']->ttl ?: '—' }}</dd></div>
            <div><dt>Sekolah asal</dt><dd>{{ $data['student']->sekolah_asal ?: '—' }}</dd></div>
            <div><dt>Tanggal masuk</dt><dd>{{ $data['student']->tanggal_masuk?->format('d/m/Y') ?? '—' }}</dd></div>
            <div class="identity-wide"><dt>Alamat domisili</dt><dd>{{ $data['student']->alamat ?: '—' }}</dd></div>
        </section>

        @if(! empty($data['warnings']))
            <div class="report-warning">
                @foreach($data['warnings'] as $warning)
                    <p>{{ $warning }}</p>
                @endforeach
            </div>
        @endif

        <section class="report-section">
            <h2>Nilai</h2>
            <div class="report-columns">
                <div>
                    <h3>Ujikom</h3>
                    @if(empty($data['ujikom']))
                        <p class="report-empty">—</p>
                    @else
                        <table class="report-table">
                            <thead>
                                <tr><th>Ujian</th><th>Percobaan</th><th class="num-col">Rata-rata</th></tr>
                            </thead>
                            <tbody>
                                @foreach($data['ujikom'] as $item)
                                    <tr>
                                        <td>{{ $item['label'] }}{{ $item['bab'] ? ' ('.$item['bab'].')' : '' }}</td>
                                        <td>
                                            @forelse($item['attempts'] as $attempt => $value)
                                                <span>{{ ['Awal', 'Remedial 1', 'Remedial 2'][$attempt] ?? 'Percobaan '.$attempt }}: {{ number_format($value, 2, ',', '.') }}</span>@if(! $loop->last)<br>@endif
                                            @empty
                                                —
                                            @endforelse
                                        </td>
                                        <td class="num-col">{{ $item['value'] !== null ? number_format($item['value'], 2, ',', '.') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <h3>Shiken</h3>
                    @if(empty($data['shiken']))
                        <p class="report-empty">—</p>
                    @else
                        <table class="report-table">
                            <thead>
                                <tr><th>Ujian</th><th class="num-col">Nilai</th></tr>
                            </thead>
                            <tbody>
                                @foreach($data['shiken'] as $item)
                                    <tr>
                                        <td>{{ $item['label'] }}{{ $item['bab'] ? ' ('.$item['bab'].')' : '' }}</td>
                                        <td class="num-col">{{ $item['value'] !== null ? number_format($item['value'], 2, ',', '.') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
                <div>
                    <h3>Kotoba &amp; Kanji</h3>
                    <table class="report-table">
                        <tbody>
                            <tr><th>Rata-rata Kotoba</th><td class="num-col">{{ $data['kotoba']['value'] !== null ? number_format($data['kotoba']['value'], 2, ',', '.') : '—' }}</td></tr>
                            <tr><th>Rata-rata Kanji</th><td class="num-col">{{ $data['kanji']['value'] !== null ? number_format($data['kanji']['value'], 2, ',', '.') : '—' }}</td></tr>
                        </tbody>
                    </table>
                    <p class="helper-text">Nilai ditampilkan sebagai nilai mentah tanpa label lulus/gagal.</p>
                </div>
            </div>
        </section>

        <div class="report-columns">
            <section class="report-section">
                <h2>Rekap Kehadiran</h2>
                <table class="report-table">
                    <tbody>
                        <tr><th>Total hari kerja</th><td class="num-col">{{ $data['attendance']['total_hari'] }}</td></tr>
                        <tr><th>Hadir</th><td class="num-col">{{ $data['attendance']['hadir'] }}</td></tr>
                        <tr><th>Sakit</th><td class="num-col">{{ $data['attendance']['sakit'] }}</td></tr>
                        <tr><th>Izin</th><td class="num-col">{{ $data['attendance']['izin'] }}</td></tr>
                        <tr><th>Darurat</th><td class="num-col">{{ $data['attendance']['darurat'] }}</td></tr>
                        <tr><th>Alpha</th><td class="num-col">{{ $data['attendance']['alpha'] }}</td></tr>
                        <tr><th>Persentase</th><td class="num-col"><strong>{{ $data['attendance']['persen'] }}%</strong> ({{ ucfirst($data['attendance']['sumber']) }})</td></tr>
                    </tbody>
                </table>
            </section>

            <section class="report-section">
                <h2>Kedisiplinan</h2>
                <table class="report-table">
                    <tbody>
                        <tr><th>Total poin</th><td class="num-col">{{ $data['discipline']['points'] }}</td></tr>
                        <tr><th>Tingkat</th><td><span class="badge {{ $data['discipline']['level']['class'] }}">{{ $data['discipline']['level']['label'] }}</span></td></tr>
                    </tbody>
                </table>
            </section>
        </div>

        <section class="report-section">
            <h2>Tes Fisik Lari</h2>
            @if($data['running']->isEmpty())
                <p class="report-empty">—</p>
            @else
                <table class="report-table">
                    <thead>
                        <tr><th>Minggu</th><th>Tanggal</th><th class="num-col">Jarak (km)</th><th class="num-col">Waktu (menit)</th><th class="num-col">Kecepatan (km/jam)</th><th>Target</th></tr>
                    </thead>
                    <tbody>
                        @foreach($data['running'] as $session)
                            @php($speed = (float) $session->kecepatan_kmh)
                            <tr>
                                <td>{{ $session->minggu }}</td>
                                <td>{{ $session->tanggal?->format('d/m/Y') }}</td>
                                <td class="num-col">{{ number_format((float) $session->jarak_km, 2, ',', '.') }}</td>
                                <td class="num-col">{{ number_format((float) $session->waktu_menit, 2, ',', '.') }}</td>
                                <td class="num-col">{{ number_format($speed, 2, ',', '.') }}</td>
                                <td><span class="badge {{ $speed >= 10 ? 'badge-ok' : 'badge-danger' }}">{{ $speed >= 10 ? 'Tercapai' : 'Belum' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <div class="report-columns">
            <section class="report-section">
                <h2>JFT</h2>
                <table class="report-table">
                    <tbody>
                        <tr><th>Poin</th><td class="num-col">{{ $data['jft']['poin'] ?? '—' }}</td></tr>
                        <tr><th>Kategori</th><td>
                            @if($data['jft']['category'])
                                <span class="badge {{ $data['jft']['category']['class'] }}">{{ $data['jft']['category']['label'] }}</span>
                            @else
                                —
                            @endif
                        </td></tr>
                        <tr><th>Tanggal ujian</th><td>{{ $data['jft']['tanggal_ujian']?->format('d/m/Y') ?? '—' }}</td></tr>
                        <tr><th>Nomor registrasi</th><td>{{ $data['jft']['nomor_registrasi'] ?: '—' }}</td></tr>
                    </tbody>
                </table>
            </section>

            <section class="report-section">
                <h2>Job</h2>
                <table class="report-table">
                    <tbody>
                        <tr><th>SO</th><td>{{ $data['job']?->so ?: '—' }}</td></tr>
                        <tr><th>Jenis pekerjaan</th><td>{{ $data['job']?->jenis_pekerjaan ?: '—' }}</td></tr>
                        <tr><th>Penempatan</th><td>{{ $data['job']?->penempatan ?: '—' }}</td></tr>
                        <tr><th>Perusahaan</th><td>{{ $data['job']?->nama_perusahaan ?: '—' }}</td></tr>
                        <tr><th>Tanggal interview</th><td>{{ $data['job']?->tanggal_interview?->format('d/m/Y') ?? '—' }}</td></tr>
                    </tbody>
                </table>
            </section>
        </div>

        <p class="report-print-date">Banyuputih, {{ now()->locale('id')->translatedFormat('j F Y') }}</p>

        <footer class="report-footer">
            <div>
                <span>Sensei Pengampu</span>
                <span class="signature-line">(................................)</span>
            </div>
            <div>
                <span>Bidang Kurikulum</span>
                <span class="signature-line">(................................)</span>
            </div>
            <div>
                <span>Mengetahui,<br><strong>Direktur LPK,</strong></span>
                <span class="signature-line">(................................)</span>
            </div>
        </footer>
    </div>
</x-report>
