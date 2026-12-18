<x-academic title="Kedisiplinan">
    <div class="page-head">
        <div>
            <h1>Kedisiplinan</h1>
            <p>Poin pelanggaran berstatus <strong>Dibatalkan</strong> tidak dihitung. Jenis dan poin baru mengikuti master; hanya admin yang dapat menghapus catatan pelanggaran.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('academic.reports.class', ['kelas_id' => $kelasId]) }}">Rekap Kelas</a>
        </div>
    </div>

    <section class="panel master-panel" id="master-pelanggaran">
        <div class="panel-head">
            <div>
                <h2>Master Poin Pelanggaran</h2>
                <p class="helper-text">Pilih jenis pelanggaran saat mencatat; poin otomatis mengikuti master. Catatan lama tetap memakai nama dan poin saat dicatat.</p>
            </div>
            <span class="badge {{ $activeViolationTypes->isEmpty() ? 'badge-warn' : 'badge-ok' }}">{{ $activeViolationTypes->count() }} jenis aktif</span>
        </div>

        @if($activeViolationTypes->isEmpty())
            <p class="helper-text">Belum ada jenis pelanggaran aktif. Admin perlu mengisi master terlebih dahulu sebelum pelanggaran baru dapat dicatat.</p>
        @endif

        @if(Gate::allows('admin'))
            <div class="master-editor master-editor-visible">
                <div class="master-editor-body">
                    <form class="form-grid compact-grid" method="POST" action="{{ route('academic.violations.types.store') }}">
                        @csrf
                        <div class="field">
                            <label for="master-nama">Nama pelanggaran</label>
                            <input id="master-nama" type="text" name="nama" maxlength="120" value="{{ old('nama') }}" placeholder="Contoh: Terlambat masuk kelas" required>
                        </div>
                        <div class="field">
                            <label for="master-poin">Poin</label>
                            <input id="master-poin" type="number" name="poin" min="0" max="1000" step="1" value="{{ old('poin') }}" placeholder="Mis. 5" required>
                        </div>
                        <div class="field field-actions">
                            <label>&nbsp;</label>
                            <button class="btn" type="submit">Tambah Jenis</button>
                        </div>
                    </form>

                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Jenis pelanggaran</th>
                                    <th class="num-col">Poin</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($violationTypes as $type)
                                    <tr>
                                        <td>{{ $type->nama }}</td>
                                        <td class="num-col">{{ $type->poin }}</td>
                                        <td>
                                            <span class="badge {{ $type->aktif ? 'badge-ok' : 'badge-muted' }}">{{ $type->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                        </td>
                                        <td>
                                            <div class="row-actions">
                                                <details class="row-editor">
                                                    <summary>Ubah</summary>
                                                    <div>
                                                        <form method="POST" action="{{ route('academic.violations.types.update', $type) }}">
                                                            @csrf
                                                            @method('PUT')
                                                            <div class="form-grid compact-grid">
                                                                <div class="field field-wide">
                                                                    <label>Nama pelanggaran</label>
                                                                    <input type="text" name="nama" maxlength="120" value="{{ $type->nama }}" required>
                                                                </div>
                                                                <div class="field">
                                                                    <label>Poin</label>
                                                                    <input type="number" name="poin" min="0" max="1000" step="1" value="{{ $type->poin }}" required>
                                                                </div>
                                                                <div class="field field-actions">
                                                                    <label>&nbsp;</label>
                                                                    <button class="btn btn-small" type="submit">Simpan Perubahan</button>
                                                                </div>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </details>

                                                <form class="inline-form" method="POST" action="{{ route('academic.violations.types.toggle', $type) }}"
                                                      onsubmit="return confirm('{{ $type->aktif ? 'Nonaktifkan' : 'Aktifkan' }} jenis pelanggaran ini? Catatan lama tidak berubah.')">
                                                    @csrf
                                                    <button class="btn btn-secondary btn-small" type="submit">{{ $type->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="empty" colspan="4">Belum ada jenis pelanggaran. Tambahkan satu di atas.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @else
            <p class="helper-text">Hubungi Admin jika jenis pelanggaran yang dibutuhkan belum tersedia.</p>
        @endif
    </section>

    <div class="section-split section-split-stack">
        <section class="panel">
            <div class="panel-head">
                <h2>Catat Pelanggaran</h2>
            </div>
            @if($students->isEmpty())
                <p class="muted">Belum ada siswa aktif pada pilihan kelas ini.</p>
            @else
                <form method="POST" action="{{ route('academic.violations.store') }}" enctype="multipart/form-data">
                    @csrf
                    @include('academic.violations.fields', ['violation' => null, 'activeViolationTypes' => $activeViolationTypes, 'violationTypes' => $violationTypes])
                    <div class="form-actions">
                        <button class="btn" type="submit" @disabled($activeViolationTypes->isEmpty())>Simpan Pelanggaran</button>
                    </div>
                </form>
            @endif
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Poin per Siswa</h2>
                <span class="muted">{{ $disciplineStudents->count() }} siswa berpoin</span>
            </div>

            @if($disciplineStudents->isEmpty())
                <p class="muted">Belum ada poin pelanggaran pada pilihan ini.</p>
            @else
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Siswa</th>
                                <th class="num-col">Poin</th>
                                <th>Tingkat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($disciplineStudents as $student)
                                @php($total = (int) ($totals[$student->id] ?? 0))
                                @php($level = $discipline->level($total))
                                <tr>
                                    <td>
                                        <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                        <br><span class="muted">{{ $student->namaKelas() }}</span>
                                    </td>
                                    <td class="num-col"><strong>{{ $total }}</strong></td>
                                    <td><span class="badge {{ $level['class'] }}">{{ $level['label'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <section class="panel violation-history-filter">
        @include('academic.partials.attendance-status-tabs', ['tab' => $tab, 'routeName' => 'academic.violations.index'])

    <form class="filter-bar" method="GET" action="{{ route('academic.violations.index') }}">
            <div class="field">
                <label for="q">Cari riwayat</label>
                <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Nama, NIS, atau pelanggaran">
            </div>
            <div class="field">
                <label for="kelas_id">Kelas</label>
                <select id="kelas_id" name="kelas_id" data-searchable>
                    <option value="">Semua kelas</option>
                    <option value="none" @selected($kelasId === 'none')>Tanpa kelas</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) $class->id === $kelasId)>{{ $class->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status tindakan</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach($statuses as $option)
                        <option value="{{ $option->value }}" @selected($status === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="actions"><button class="btn btn-secondary" type="submit">Terapkan</button></div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Riwayat Pelanggaran</h2>
            <span class="muted">{{ $violations->total() }} catatan</span>
        </div>

        @if($violations->isEmpty())
            <p class="empty">Belum ada pelanggaran yang cocok dengan filter.</p>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Siswa</th>
                            <th>Pelanggaran</th>
                            <th class="num-col">Poin</th>
                            <th>Tindakan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($violations as $violation)
                            <tr>
                                <td class="nowrap">{{ $violation->tanggal?->format('d/m/Y') }}</td>
                                <td>
                                    <a href="{{ route('academic.students.show', $violation->student) }}">{{ $violation->student?->nama }}</a>
                                    <br><span class="muted">{{ $violation->student?->namaKelas() }}</span>
                                </td>
                                <td>
                                    {{ $violation->jenis_pelanggaran }}
                                    @if(! empty($evidenceUrls[$violation->id]))
                                        <br><a href="{{ $evidenceUrls[$violation->id] }}" target="_blank" rel="noopener">Lihat bukti</a>
                                    @endif
                                </td>
                                <td class="num-col">{{ $violation->poin }}</td>
                                <td>{{ $violation->tindakan ?: '—' }}@if($violation->jangka_waktu)<br><span class="muted">{{ $violation->jangka_waktu }}</span>@endif</td>
                                <td>
                                    <span class="badge {{ $violation->status_tindakan?->value === 'Dibatalkan' ? 'badge-muted' : ($violation->status_tindakan?->value === 'Selesai' ? 'badge-ok' : 'badge-warn') }}">
                                        {{ $violation->status_tindakan?->label() }}
                                    </span>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <details class="row-editor">
                                            <summary>Ubah</summary>
                                            <div>
                                                <form method="POST" action="{{ route('academic.violations.update', $violation) }}" enctype="multipart/form-data">
                                                    @csrf
                                                    @method('PUT')
                                                    @include('academic.violations.fields', ['violation' => $violation, 'activeViolationTypes' => $activeViolationTypes, 'violationTypes' => $violationTypes])
                                                    <div class="form-actions">
                                                        <button class="btn btn-small" type="submit">Simpan Perubahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </details>

                                        @if(Gate::allows('admin'))
                                            <form class="inline-form" method="POST" action="{{ route('academic.violations.destroy', $violation) }}"
                                                  onsubmit="return confirm('Hapus pelanggaran ini? Total poin akan berubah.')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('academic.partials.pagination', ['paginator' => $violations])
        @endif
    </section>

    <script>
        (() => {
            document.querySelectorAll('.js-violation-type').forEach((type) => {
                const form = type.closest('form');
                const points = form?.querySelector('.js-violation-points');
                if (!points) return;

                const syncPoints = () => {
                    const selected = type.selectedOptions[0];
                    if (selected && selected.dataset.poin !== undefined && type.value !== '') {
                        points.value = selected.dataset.poin;
                    }
                };

                type.addEventListener('change', syncPoints);
                syncPoints();
            });
        })();
    </script>
</x-academic>
