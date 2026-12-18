<x-academic title="Arsip Periode Penilaian">
    <div class="page-head">
        <div>
            <h1>Arsip Periode Penilaian</h1>
            <p>Periode penilaian lama dibekukan sebagai arsip baca-saja. Penilaian aktif kini berbasis kelas resmi (status Aktif/Selesai).</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.assessments.index') }}">Buka Penilaian</a>
    </div>

    <div class="flash warning">
        Data periode dan nilai lama telah dimigrasikan ke struktur nilai per kelas. Daftar ini hanya untuk rujukan arsip dan tidak dapat diubah, dikunci, atau dihapus.
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Daftar arsip periode</h2>
            <span class="muted">{{ $periods->count() }} periode</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Label</th>
                        <th>Urutan</th>
                        <th>Status arsip</th>
                        <th class="num-col">Nilai ujian arsip</th>
                        <th class="num-col">Nilai bab arsip</th>
                        <th>Dikunci</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($periods as $period)
                        <tr>
                            <td><strong>{{ $period->label }}</strong></td>
                            <td>{{ $period->urutan }}</td>
                            <td>
                                <span class="badge badge-muted">{{ $period->isLocked() ? 'Terkunci' : 'Arsip' }}</span>
                            </td>
                            <td class="num-col">{{ number_format($period->archived_exam_scores_count, 0, ',', '.') }}</td>
                            <td class="num-col">{{ number_format($period->archived_chapter_scores_count, 0, ',', '.') }}</td>
                            <td>
                                @if($period->isLocked())
                                    {{ $period->locked_at?->format('d/m/Y H:i') ?? '—' }}
                                    @if($period->lockedBy)
                                        <br><span class="muted">{{ $period->lockedBy->nama }}</span>
                                    @endif
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>{{ $period->catatan ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">Tidak ada arsip periode lama.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-academic>
