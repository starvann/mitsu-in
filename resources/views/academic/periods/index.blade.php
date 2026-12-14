<x-academic title="Periode Penilaian">
    <div class="page-head">
        <div>
            <h1>Periode Penilaian</h1>
            <p>Nilai disimpan per periode. Kunci periode setelah penilaian selesai.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.assessments.index') }}">Buka Penilaian</a>
    </div>

    @can('admin')
        <section class="panel">
            <div class="panel-head">
                <h2>Tambah periode</h2>
            </div>
            <form method="POST" action="{{ route('academic.periods.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="label">Label periode</label>
                        <input id="label" name="label" type="text" value="{{ old('label') }}" placeholder="Semester 1 2026" required>
                    </div>
                    <div class="field">
                        <label for="urutan">Urutan</label>
                        <input id="urutan" name="urutan" type="number" min="0" value="{{ old('urutan', 0) }}">
                    </div>
                    <div class="field field-wide">
                        <label for="catatan">Catatan</label>
                        <input id="catatan" name="catatan" type="text" value="{{ old('catatan') }}" placeholder="Opsional">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Simpan Periode</button>
                </div>
            </form>
        </section>
    @endcan

    <section class="panel">
        <div class="panel-head">
            <h2>Daftar periode</h2>
            <span class="muted">{{ $periods->count() }} periode</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Label</th>
                        <th>Urutan</th>
                        <th>Status</th>
                        <th>Nilai</th>
                        <th>Dikunci</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($periods as $period)
                        @php($totalScores = $period->exam_scores_count + $period->chapter_scores_count)
                        <tr>
                            <td><strong>{{ $period->label }}</strong></td>
                            <td>{{ $period->urutan }}</td>
                            <td>
                                <span class="badge {{ $period->isLocked() ? 'badge-danger' : 'badge-ok' }}">
                                    {{ $period->status?->label() }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('academic.assessments.index', ['period_id' => $period->id]) }}">
                                    {{ number_format($totalScores, 0, ',', '.') }} nilai
                                </a>
                            </td>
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
                            <td>
                                <div class="row-actions">
                                    @can('admin')
                                        @if($period->isLocked())
                                            <form class="inline-form" method="POST" action="{{ route('academic.periods.unlock', $period) }}">
                                                @csrf
                                                <button class="btn btn-small" type="submit">Buka Kunci</button>
                                            </form>
                                        @else
                                            <form class="inline-form" method="POST" action="{{ route('academic.periods.lock', $period) }}"
                                                  onsubmit="return confirm('Kunci periode ini? Sensei tidak dapat mengubah nilai setelah dikunci.')">
                                                @csrf
                                                <button class="btn btn-small" type="submit">Kunci</button>
                                            </form>
                                        @endif
                                        <form class="inline-form" method="POST" action="{{ route('academic.periods.destroy', $period) }}"
                                              onsubmit="return confirm('Hapus periode {{ $period->label }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-danger btn-small" type="submit" @disabled($totalScores > 0)>Hapus</button>
                                        </form>
                                    @endcan
                                </div>

                                @can('admin')
                                    <details class="row-editor">
                                        <summary>Edit periode</summary>
                                        <div>
                                            <form method="POST" action="{{ route('academic.periods.update', $period) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="form-grid">
                                                    <div class="field">
                                                        <label>Label</label>
                                                        <input name="label" type="text" value="{{ $period->label }}" required>
                                                    </div>
                                                    <div class="field">
                                                        <label>Urutan</label>
                                                        <input name="urutan" type="number" min="0" value="{{ $period->urutan }}">
                                                    </div>
                                                    <div class="field field-wide">
                                                        <label>Catatan</label>
                                                        <input name="catatan" type="text" value="{{ $period->catatan }}">
                                                    </div>
                                                </div>
                                                <div class="form-actions">
                                                    <button class="btn btn-small" type="submit">Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </details>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">Belum ada periode. Buat periode penilaian terlebih dahulu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-academic>
