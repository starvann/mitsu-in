<x-report :title="'Rapor — '.$data['student']->nama">
    <div class="report-sheet">
        <header class="report-header">
            <div>
                <span class="report-eyebrow">LPK Mitsu-in</span>
                <h1>Rapor Siswa</h1>
                <p>
                    Periode {{ $data['period']?->label ?? '—' }}
                    · Kehadiran {{ $data['month']->locale('id')->translatedFormat('F Y') }}
                </p>
            </div>
            <div class="report-meta">
                <span>Dicetak {{ now()->locale('id')->translatedFormat('j F Y') }}</span>
                @if($data['student']->status)
                    <span class="badge badge-ok">{{ $data['student']->status->label() }}</span>
                @endif
            </div>
        </header>

        <section class="report-section identity-grid">
            <div><dt>Nama</dt><dd>{{ $data['student']->nama }}</dd></div>
            <div><dt>NIS</dt><dd>{{ $data['student']->nis }}</dd></div>
            <div><dt>Kelas</dt><dd>{{ $data['student']->namaKelas() }}</dd></div>
            <div><dt>Jenis kelamin</dt><dd>{{ $data['student']->jenis_kelamin?->label() ?? '—' }}</dd></div>
            <div><dt>Status siswa</dt><dd>{{ $data['student']->status?->label() ?? '—' }}</dd></div>
            <div><dt>Tanggal masuk</dt><dd>{{ $data['student']->tanggal_masuk?->format('d/m/Y') ?? '—' }}</dd></div>
        </section>

        @if(! empty($data['warnings']))
            <div class="report-warning">
                @foreach($data['warnings'] as $warning)
                    <p>{{ $warning }}</p>
                @endforeach
            </div>
        @endif

        <div class="report-columns">
            <section class="report-section">
                <h2>Nilai Ujikom</h2>
                @if(empty($data['ujikom']))
                    <p class="report-empty">—</p>
                @else
                    <table class="report-table">
                        <thead>
                            <tr><th>Jenis</th><th class="num-col">Rata-rata</th><th>Huruf</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach($data['ujikom'] as $item)
                                <tr>
                                    <td>{{ $item['label'] }}</td>
                                    <td class="num-col">{{ $item['value'] !== null ? number_format($item['value'], 2, ',', '.') : '—' }}</td>
                                    <td>{{ $item['letter'] ?? '—' }}</td>
                                    <td>
                                        @if($item['value'] === null)
                                            —
                                        @else
                                            <span class="badge {{ $item['kompeten'] ? 'badge-ok' : 'badge-danger' }}">{{ $item['kompeten'] ? 'Kompeten' : 'Belum' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            <section class="report-section">
                <h2>Nilai Shiken</h2>
                @if(empty($data['shiken']))
                    <p class="report-empty">—</p>
                @else
                    <table class="report-table">
                        <thead>
                            <tr><th>Shiken</th><th class="num-col">Nilai</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach($data['shiken'] as $item)
                                <tr>
                                    <td>
                                        {{ $item['label'] }}
                                        @if($item['bab'])<br><span class="muted">{{ $item['bab'] }}</span>@endif
                                    </td>
                                    <td class="num-col">{{ $item['value'] !== null ? number_format($item['value'], 2, ',', '.') : '—' }}</td>
                                    <td>
                                        @if($item['value'] === null)
                                            —
                                        @else
                                            <span class="badge {{ $item['lolos'] ? 'badge-ok' : 'badge-danger' }}">{{ $item['lolos'] ? 'Lolos' : 'Belum' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>

        <section class="report-section">
            <h2>Nilai Kanji & Kotoba</h2>
            <table class="report-table">
                <thead>
                    <tr><th>Kategori</th><th class="num-col">Rata-rata</th><th>Huruf</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Kanji</td>
                        <td class="num-col">{{ $data['kanji']['value'] !== null ? number_format($data['kanji']['value'], 2, ',', '.') : '—' }}</td>
                        <td>{{ $data['kanji']['letter'] ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td>Kotoba</td>
                        <td class="num-col">{{ $data['kotoba']['value'] !== null ? number_format($data['kotoba']['value'], 2, ',', '.') : '—' }}</td>
                        <td>{{ $data['kotoba']['letter'] ?? '—' }}</td>
                    </tr>
                </tbody>
            </table>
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
                        <tr><th>Status</th><td><span class="badge {{ $data['job']?->status?->value === 'Lolos Job' ? 'badge-ok' : 'badge-warn' }}">{{ $data['job']?->status?->label() ?? 'Belum Ikut' }}</span></td></tr>
                        <tr><th>SO</th><td>{{ $data['job']?->so ?: '—' }}</td></tr>
                        <tr><th>Jenis pekerjaan</th><td>{{ $data['job']?->jenis_pekerjaan ?: '—' }}</td></tr>
                        <tr><th>Penempatan</th><td>{{ $data['job']?->penempatan ?: '—' }}</td></tr>
                        <tr><th>Perusahaan</th><td>{{ $data['job']?->nama_perusahaan ?: '—' }}</td></tr>
                        <tr><th>Tanggal interview</th><td>{{ $data['job']?->tanggal_interview?->format('d/m/Y') ?? '—' }}</td></tr>
                    </tbody>
                </table>
            </section>
        </div>

        <footer class="report-footer">
            <div>
                <span>Mengetahui,</span>
                <span class="signature-line">Admin / Sensei</span>
            </div>
            <div>
                <span>Dicetak pada {{ now()->format('d/m/Y H:i') }}</span>
                <span class="signature-line">LPK Mitsu-in</span>
            </div>
        </footer>
    </div>
</x-report>
