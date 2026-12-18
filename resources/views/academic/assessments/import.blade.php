<x-academic title="Pratinjau Impor Nilai">
    <div class="page-head">
        <div>
            <h1>Pratinjau Impor Nilai</h1>
            <p>Kelas <strong>{{ $class->nama }}</strong> · tab <strong>{{ ucfirst($tab) }}</strong>. Periksa klasifikasi sebelum menerapkan.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.assessments.index', ['kelas_id' => $class->id, 'tab' => $tab]) }}">Kembali ke Penilaian</a>
    </div>

    <div class="stat-grid">
        <div class="stat-card"><span class="stat-label">Nilai baru</span><strong class="stat-value">{{ number_format($preview['counts']['baru'], 0, ',', '.') }}</strong></div>
        <div class="stat-card"><span class="stat-label">Sama (identik)</span><strong class="stat-value">{{ number_format($preview['counts']['identik'], 0, ',', '.') }}</strong></div>
        <div class="stat-card"><span class="stat-label">Berbeda</span><strong class="stat-value">{{ number_format($preview['counts']['berbeda'], 0, ',', '.') }}</strong></div>
        <div class="stat-card"><span class="stat-label">NIS tidak dikenal</span><strong class="stat-value">{{ number_format($preview['counts']['tidak_dikenal'], 0, ',', '.') }}</strong></div>
    </div>

    @if(! empty($preview['issues']))
        <div class="flash error">
            <strong>Catatan baris bermasalah (tidak diterapkan):</strong>
            <ul>
                @foreach(array_slice($preview['issues'], 0, 50) as $issue)
                    <li>Baris {{ $issue['baris'] }} · {{ $issue['nis'] }} {{ $issue['nama'] ? '('.$issue['nama'].')' : '' }}: {{ $issue['message'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel">
        <div class="panel-head">
            <h2>Daftar perubahan</h2>
            <span class="muted">{{ count($preview['rows']) }} siswa</span>
        </div>

        @if(empty($preview['rows']))
            <p class="empty">Tidak ada perubahan nilai pada berkas ini.</p>
        @else
            <div class="table-scroll" style="max-height:480px;overflow:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Baris</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Kolom</th>
                            <th class="num-col">Nilai lama</th>
                            <th class="num-col">Nilai baru</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($preview['rows'] as $row)
                            @foreach($row['changes'] as $change)
                                <tr>
                                    <td>{{ $row['baris'] }}</td>
                                    <td class="nis">{{ $row['nis'] }}</td>
                                    <td>{{ $row['nama'] }}</td>
                                    <td>{{ $change['label'] }}</td>
                                    <td class="num-col">{{ $change['nilai_lama'] !== null ? number_format($change['nilai_lama'], 2, ',', '.') : '—' }}</td>
                                    <td class="num-col">{{ number_format($change['nilai_baru'], 2, ',', '.') }}</td>
                                    <td>
                                        <span class="badge {{ $change['status'] === 'baru' ? 'badge-ok' : ($change['status'] === 'berbeda' ? 'badge-warn' : 'badge-muted') }}">
                                            {{ $change['status'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <form method="POST" action="{{ route('academic.assessments.import.store') }}" style="margin-top:18px;">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="form-grid">
                <div class="field">
                    <label class="check">
                        <input type="checkbox" name="overwrite" value="1">
                        Timpa nilai yang berbeda
                    </label>
                    <p class="helper-text">Bila tidak dicentang, hanya nilai baru yang diterapkan; nilai berbeda dilewati.</p>
                </div>
                @if($classSelesai)
                    <div class="field">
                        <label class="check">
                            <input type="checkbox" name="confirm_selesai" value="1">
                            Konfirmasi perubahan pada kelas berstatus Selesai
                        </label>
                        <p class="helper-text">Kelas ini Selesai; perubahan nilai hanya untuk Admin dan dicatat pada log.</p>
                    </div>
                @endif
            </div>
            <div class="form-actions">
                <button class="btn" type="submit" onclick="return confirm('Terapkan nilai dari pratinjau ini?')">Terapkan Impor</button>
                <a class="btn btn-secondary" href="{{ route('academic.assessments.index', ['kelas_id' => $class->id, 'tab' => $tab]) }}">Batal</a>
            </div>
        </form>
    </section>
</x-academic>
