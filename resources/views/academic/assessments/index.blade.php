<x-academic title="Penilaian">
    <x-slot:head>
        <style>
            .grade-cell { display: flex; align-items: center; gap: 4px; justify-content: flex-end; }
            .grade-cell .grade-input { width: 64px; text-align: right; }
            .cell-history { border: 0; background: transparent; color: var(--muted, #777); cursor: pointer; font-size: 12px; padding: 2px; opacity: .35; }
            .grade-cell:hover .cell-history, .cell-history:focus { opacity: 1; }
            .grade-row-inactive td { background: #f2f3f5; color: #8a8f98; }
            .grade-row-inactive a { color: #8a8f98; }
            .grade-table[data-mode="single"] [data-col-key] { display: none; }
            .grade-table[data-mode="single"] [data-col-key].is-active-col { display: table-cell; }
            .single-column-toggle { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; }
            .exam-head-label { display: block; }
            .filter-missing { font-size: 11px; font-weight: 500; }
            .grade-history-modal[hidden] { display: none; }
            .grade-history-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 20px; }
            .grade-history-backdrop { position: absolute; inset: 0; background: rgba(15, 23, 42, .45); }
            .grade-history-panel { position: relative; background: #fff; border-radius: 14px; width: min(560px, 100%); max-height: 80vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 20px 60px rgba(0, 0, 0, .25); }
            .grade-history-head { display: flex; justify-content: space-between; align-items: flex-start; padding: 16px 20px; border-bottom: 1px solid #e5e7eb; }
            .grade-history-head h3 { margin: 0; }
            .grade-history-body { padding: 16px 20px; overflow: auto; }
            .grade-history-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 10px; }
            .grade-history-list li { border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px 12px; font-size: 13px; }
            .assessment-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
            details.row-editor.assessment-import-details { position: relative; margin: 0; padding: 0; }
            details.row-editor.assessment-import-details > summary { margin: 0; }
            details.row-editor.assessment-import-details > div { position: absolute; top: calc(100% + 6px); right: 0; z-index: 20; margin: 0; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px; box-shadow: 0 12px 32px rgba(0,0,0,.12); min-width: 280px; }
            .ujikom-averages { display: flex; flex-direction: column; gap: 2px; font-size: 12px; }
        </style>
        <script src="{{ url('assets/js/academic-assessment.js') }}" defer></script>
    </x-slot:head>

    <div class="page-head">
        <div>
            <h1>Penilaian</h1>
            <p>Pilih kelas resmi, lalu isi nilai mentah per kategori. Nilai disimpan otomatis saat keluar dari kolom.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('academic.exam-types.index') }}">Jenis Ujian</a>
            <a class="btn btn-secondary" href="{{ route('academic.classes.index') }}">Kelas</a>
        </div>
    </div>

    <form class="filter-bar assessment-filter" method="GET" action="{{ route('academic.assessments.index') }}">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="hidden" name="blok" value="{{ $block }}">
        <div class="field">
            <label for="kelas_id">Kelas</label>
            <select id="kelas_id" name="kelas_id" onchange="this.form.submit()" data-searchable>
                @forelse($classes as $option)
                    <option value="{{ $option->id }}" @selected((string) $option->id === (string) $kelasId)>
                        {{ $option->nama }} ({{ $option->students_count }} aktif){{ $option->status?->value === 'selesai' ? ' · Selesai' : '' }}
                    </option>
                @empty
                    <option value="">Belum ada kelas</option>
                @endforelse
            </select>
        </div>
        <div class="field">
            <label for="q">Cari siswa</label>
            <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Nama atau NIS">
        </div>
        <div class="actions">
            <button class="btn btn-secondary" type="submit">Terapkan</button>
        </div>
    </form>

    @if(! $class)
        <section class="panel">
            <div class="panel-head">
                <h2>Belum ada kelas resmi</h2>
            </div>
            <p class="muted">Buat kelas terlebih dahulu agar penilaian per kelas dapat digunakan.</p>
            @can('admin')
                <a class="btn" href="{{ route('academic.classes.index') }}">Kelola Kelas</a>
            @endcan
        </section>
    @else
        <div class="tab-bar">
            @foreach($tabs as $item)
                @php
                    $labels = ['ringkasan' => 'Ringkasan', 'shiken' => 'Shiken', 'ujikom' => 'Ujikom', 'kotoba' => 'Kotoba', 'kanji' => 'Kanji'];
                @endphp
                <a class="tab {{ $tab === $item ? 'active' : '' }}"
                   href="{{ route('academic.assessments.index', array_filter(['kelas_id' => $class->id, 'tab' => $item, 'q' => $keyword], fn ($v) => $v !== '')) }}">
                    {{ $labels[$item] ?? ucfirst($item) }}
                </a>
            @endforeach
        </div>

        <div class="assessment-toolbar">
            <div>
                <strong>{{ $class->nama }}</strong>
                <span class="badge {{ $classSelesai ? 'badge-danger' : 'badge-ok' }}">
                    {{ $classSelesai ? 'Selesai' : 'Aktif' }}
                </span>
                <span class="muted">{{ $students->count() }} siswa aktif</span>
                @if($inactiveStudents->isNotEmpty())
                    <span class="muted">· {{ $inactiveStudents->count() }} siswa nonaktif ditandai abu-abu</span>
                @endif
            </div>
            @if($tab !== 'ringkasan')
                <div class="row-actions">
                    <a class="btn btn-secondary btn-small" href="{{ route('academic.assessments.export', ['kelas_id' => $class->id, 'tab' => $tab]) }}">Ekspor XLSX</a>
                    <a class="btn btn-secondary btn-small" href="{{ route('academic.assessments.import.template', ['kelas_id' => $class->id, 'tab' => $tab]) }}">Template XLSX</a>
                    <details class="row-editor assessment-import-details">
                        <summary class="btn btn-secondary btn-small">Impor XLSX/CSV</summary>
                        <div>
                            <form method="POST" action="{{ route('academic.assessments.import.preview') }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="kelas_id" value="{{ $class->id }}">
                                <input type="hidden" name="tab" value="{{ $tab }}">
                                <div class="field">
                                    <label for="import-file">Berkas nilai (XLSX atau CSV)</label>
                                    <input id="import-file" name="file" type="file" accept=".xlsx,.csv" required>
                                </div>
                                <div class="form-actions">
                                    <button class="btn btn-small" type="submit">Pratinjau Impor</button>
                                </div>
                            </form>
                        </div>
                    </details>
                </div>
            @endif
        </div>

        @if($classSelesai)
            <div class="flash {{ $canEdit ? 'warning' : 'error' }}">
                @if($canEdit)
                    Kelas ini berstatus Selesai. Sebagai Admin Anda tetap dapat mengubah nilai dengan konfirmasi eksplisit; setiap perubahan dicatat pada log.
                @else
                    Kelas ini berstatus Selesai. Nilai hanya dapat dibaca.
                @endif
            </div>
        @endif

        @if($errors->any())
            <div class="flash error">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($tab === 'ringkasan')
            <div class="stat-grid">
                @foreach(($overview['categories'] ?? []) as $key => $category)
                    <a class="stat-card stat-card-click" href="{{ route('academic.assessments.index', ['kelas_id' => $class->id, 'tab' => $key]) }}">
                        <span class="stat-label">{{ $category['label'] }} · {{ $category['config'] }}</span>
                        <strong class="stat-value">{{ $category['percent'] !== null ? number_format($category['percent'], 1, ',', '.').'%' : '—' }}</strong>
                        <span class="muted">
                            {{ number_format($category['filled'], 0, ',', '.') }} / {{ number_format($category['total'], 0, ',', '.') }} terisi
                            · rata-rata {{ $category['average'] !== null ? number_format($category['average'], 2, ',', '.') : '—' }}
                        </span>
                    </a>
                @endforeach
            </div>

            <section class="panel">
                <div class="panel-head">
                    <h2>Ringkasan kelas</h2>
                    <span class="muted">{{ $overview['active_students'] ?? 0 }} siswa aktif</span>
                </div>
                @if(empty($overview['incomplete']))
                    <p class="empty">Semua nilai siswa aktif sudah lengkap.</p>
                @else
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>NIS</th>
                                    <th>Nama</th>
                                    <th>Nilai belum lengkap</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($overview['incomplete'] as $row)
                                    <tr>
                                        <td class="nis">{{ $row['nis'] }}</td>
                                        <td><a href="{{ route('academic.students.show', $row['id']) }}">{{ $row['nama'] }}</a></td>
                                        <td>{{ implode(', ', $row['missing']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @elseif(in_array($tab, ['shiken', 'ujikom']))
            @php
                $isUjikom = $tab === 'ujikom';
                $activeTypes = $isUjikom ? $examTypes : $examTypes->where('aktif', true)->values();
            @endphp

            <section class="panel grade-panel"
                     data-grade-table
                     data-can-edit="{{ $canEdit ? '1' : '0' }}"
                     data-class-selesai="{{ $classSelesai ? '1' : '0' }}"
                     data-history-url="{{ Gate::allows('admin') ? route('academic.assessments.history') : '' }}">
                <div class="panel-head">
                    <h2>Nilai {{ $isUjikom ? 'Ujikom' : 'Shiken' }}</h2>
                    <div class="students-panel-tools">
                        <span class="muted">
                            Rata-rata kelas: <strong>{{ $classAverage !== null ? number_format($classAverage, 2, ',', '.') : '—' }}</strong>
                        </span>
                        @if(count($activeTypes) > 0)
                            <label class="one-column-toggle">
                                Mode satu kolom
                                <select class="single-column-select">
                                    <option value="">Semua kolom</option>
                                    @foreach($activeTypes as $type)
                                        @if($isUjikom)
                                            @for($attempt = 0; $attempt <= (int) $type->max_remedial; $attempt++)
                                                <option value="{{ $type->id }}-{{ $attempt }}">{{ $type->displayLabel() }} — {{ ['Awal', 'Remedial 1', 'Remedial 2'][$attempt] ?? 'Percobaan '.$attempt }}</option>
                                            @endfor
                                        @else
                                            <option value="{{ $type->id }}-0">{{ $type->displayLabel() }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </label>
                        @endif
                    </div>
                </div>

                @if($activeTypes->isEmpty())
                    <p class="empty">
                        @if($isUjikom)
                            Konfigurasi Ujikom belum tersedia untuk kelas ini.
                        @else
                            Belum ada Shiken aktif. Tambahkan melalui menu <a href="{{ route('academic.exam-types.index') }}">Jenis Ujian</a>.
                        @endif
                    </p>
                @elseif($students->isEmpty())
                    <p class="empty">Tidak ada siswa aktif pada pilihan ini.</p>
                @else
                    <div class="table-scroll grade-scroll">
                        <table class="data-table grade-table" data-mode="all">
                            <thead>
                                <tr>
                                    <th class="sticky-col">Siswa</th>
                                    @foreach($activeTypes as $type)
                                        @if($isUjikom)
                                            @for($attempt = 0; $attempt <= (int) $type->max_remedial; $attempt++)
                                                @php
                                                    $attemptLabel = ['Awal', 'Remedial 1', 'Remedial 2'][$attempt] ?? 'Percobaan '.$attempt;
                                                @endphp
                                                <th class="num-col exam-col" data-col-key="{{ $type->id }}-{{ $attempt }}">
                                                    <span class="exam-head-label">{{ $type->displayLabel() }}</span>
                                                    <small>{{ $type->rangeLabel() ? $type->rangeLabel().' · ' : '' }}{{ $attemptLabel }}</small>
                                                    <br>
                                                    <a class="filter-missing" href="{{ route('academic.assessments.index', ['kelas_id' => $class->id, 'tab' => $tab, 'q' => $keyword, 'belum' => 'ujikom:'.$type->id.':'.$attempt]) }}">Belum diisi</a>
                                                    <br>
                                                    <small class="muted">Rata-rata: {{ isset($classColumnAverages[$type->id][$attempt]) && $classColumnAverages[$type->id][$attempt] !== null ? number_format($classColumnAverages[$type->id][$attempt], 2, ',', '.') : '—' }}</small>
                                                </th>
                                            @endfor
                                        @else
                                            <th class="num-col exam-col" data-col-key="{{ $type->id }}-0">
                                                <span class="exam-head-label">{{ $type->displayLabel() }}</span>
                                                <small>{{ $type->rangeLabel() ?: 'Tanpa rentang bab' }}</small>
                                                <br>
                                                <a class="filter-missing" href="{{ route('academic.assessments.index', ['kelas_id' => $class->id, 'tab' => $tab, 'q' => $keyword, 'belum' => 'shiken:'.$type->id]) }}">Belum diisi</a>
                                                <br>
                                                <small class="muted">Rata-rata: {{ isset($classColumnAverages[$type->id]) && $classColumnAverages[$type->id] !== null ? number_format($classColumnAverages[$type->id], 2, ',', '.') : '—' }}</small>
                                            </th>
                                        @endif
                                    @endforeach
                                    <th class="num-col avg-col">{{ $isUjikom ? 'Rata-rata Ujikom' : 'Rata-rata' }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($students as $rowIndex => $student)
                                    @php $isEmptyRowClass = ''; @endphp
                                    <tr data-student-row="{{ $student->id }}">
                                        <td class="sticky-col">
                                            <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                            <br><span class="muted nis">{{ $student->nis }}</span>
                                        </td>
                                        @foreach($activeTypes as $type)
                                            @if($isUjikom)
                                                @for($attempt = 0; $attempt <= (int) $type->max_remedial; $attempt++)
                                                    @php
                                                        $value = $attempts[$student->id][$type->id][$attempt] ?? null;
                                                        $prerequisiteMet = $attempt === 0
                                                            || isset($attempts[$student->id][$type->id][$attempt - 1]);
                                                        $editable = $canEdit && $prerequisiteMet;
                                                    @endphp
                                                    <td class="num-col exam-col" data-col-key="{{ $type->id }}-{{ $attempt }}">
                                                        <div class="grade-cell">
                                                            <input class="grade-input {{ $value === null ? 'is-empty' : '' }}"
                                                                   type="text" inputmode="decimal" autocomplete="off"
                                                                   value="{{ $value !== null ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') : '' }}"
                                                                   data-last="{{ $value !== null ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') : '' }}"
                                                                   data-kind="exam"
                                                                   data-url="{{ route('academic.assessments.exam-score.upsert') }}"
                                                                   data-student-id="{{ $student->id }}"
                                                                   data-exam-type-id="{{ $type->id }}"
                                                                   data-attempt="{{ $attempt }}"
                                                                   data-col-key="{{ $type->id }}-{{ $attempt }}"
                                                                   data-row="{{ $rowIndex }}"
                                                                   data-col="{{ $type->id }}-{{ $attempt }}"
                                                                   data-requires-attempt="{{ $attempt > 0 ? ($type->id.'-'.($attempt - 1)) : '' }}"
                                                                   data-avg-target="avg-ujikom-{{ $student->id }}-{{ $type->id }}"
                                                                   data-history='{{ json_encode(['student_id' => $student->id, 'jenis' => 'exam', 'exam_type_id' => $type->id, 'percobaan' => $attempt]) }}'
                                                                   @disabled(! $editable)
                                                                   title="{{ ! $prerequisiteMet ? 'Isi percobaan sebelumnya terlebih dahulu.' : '' }}">
                                                            @if(Gate::allows('admin'))
                                                                <button type="button" class="cell-history" title="Riwayat perubahan" data-history-open='{{ json_encode(['student_id' => $student->id, 'jenis' => 'exam', 'exam_type_id' => $type->id, 'percobaan' => $attempt]) }}' >↺</button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                @endfor
                                            @else
                                                @php $value = $values[$student->id][$type->id] ?? null; @endphp
                                                <td class="num-col exam-col" data-col-key="{{ $type->id }}-0">
                                                    <div class="grade-cell">
                                                        <input class="grade-input {{ $value === null ? 'is-empty' : '' }}"
                                                               type="text" inputmode="decimal" autocomplete="off"
                                                               value="{{ $value !== null ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') : '' }}"
                                                               data-last="{{ $value !== null ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') : '' }}"
                                                               data-kind="exam"
                                                               data-url="{{ route('academic.assessments.exam-score.upsert') }}"
                                                               data-student-id="{{ $student->id }}"
                                                               data-exam-type-id="{{ $type->id }}"
                                                               data-attempt="0"
                                                               data-col-key="{{ $type->id }}-0"
                                                               data-avg-target="avg-shiken-{{ $student->id }}"
                                                               data-row="{{ $rowIndex }}"
                                                               data-col="{{ $type->id }}-0"
                                                               @disabled(! $canEdit)
                                                               data-history='{{ json_encode(['student_id' => $student->id, 'jenis' => 'exam', 'exam_type_id' => $type->id, 'percobaan' => 0]) }}'>
                                                        @if(Gate::allows('admin'))
                                                            <button type="button" class="cell-history" title="Riwayat perubahan" data-history-open='{{ json_encode(['student_id' => $student->id, 'jenis' => 'exam', 'exam_type_id' => $type->id, 'percobaan' => 0]) }}' >↺</button>
                                                        @endif
                                                    </div>
                                                </td>
                                            @endif
                                        @endforeach
                                        <td class="num-col avg-col">
                                            @if($isUjikom)
                                                <div class="ujikom-averages">
                                                    @foreach($activeTypes as $type)
                                                        <span class="muted">{{ $type->displayLabel() }}:</span>
                                                        <strong id="avg-ujikom-{{ $student->id }}-{{ $type->id }}">
                                                            {{ isset($studentAverages[$student->id][$type->id]) && $studentAverages[$student->id][$type->id] !== null ? number_format($studentAverages[$student->id][$type->id], 2, ',', '.') : '—' }}
                                                        </strong>
                                                    @endforeach
                                                </div>
                                            @else
                                                <strong id="avg-shiken-{{ $student->id }}">
                                                    {{ isset($studentAverages[$student->id]) && $studentAverages[$student->id] !== null ? number_format($studentAverages[$student->id], 2, ',', '.') : '—' }}
                                                </strong>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                @foreach($inactiveStudents as $student)
                                    <tr class="grade-row-inactive">
                                        <td class="sticky-col">
                                            <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                            <br><span class="muted nis">{{ $student->nis }} · {{ $student->status?->label() }}</span>
                                        </td>
                                        <td class="num-col" colspan="{{ $activeTypes->sum(fn ($type) => $isUjikom ? ((int) $type->max_remedial + 1) : 1) + 1 }}">
                                            <span class="muted">Siswa nonaktif — nilai hanya riwayat dan tidak dapat diubah.</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @include('academic.assessments._history-modal')
            </section>
        @else
            @php $category = $tab; @endphp
            <section class="panel grade-panel"
                     data-grade-table
                     data-can-edit="{{ $canEdit ? '1' : '0' }}"
                     data-class-selesai="{{ $classSelesai ? '1' : '0' }}"
                     data-history-url="{{ Gate::allows('admin') ? route('academic.assessments.history') : '' }}">
                <div class="panel-head">
                    <h2>Nilai {{ ucfirst($category) }}</h2>
                    <div class="students-panel-tools">
                        <span class="muted">
                            Rata-rata kelas: <strong>{{ $classAverage !== null ? number_format($classAverage, 2, ',', '.') : '—' }}</strong>
                        </span>
                    </div>
                </div>

                <div class="tab-bar block-tabs">
                    @foreach($blocks as $item)
                        <a class="tab {{ (int) $block === (int) $item ? 'active' : '' }}"
                           href="{{ route('academic.assessments.index', ['kelas_id' => $class->id, 'tab' => $category, 'blok' => $item, 'q' => $keyword]) }}">
                            Bab {{ ($item - 1) * 10 + 1 }}–{{ $item * 10 }}
                        </a>
                    @endforeach
                </div>

                <div class="assessment-legend">
                    <span class="muted">Menampilkan blok 10 bab (bukan 50 kolom sekaligus). Gunakan Tab, Enter, atau panah untuk berpindah sel; tempel dari Excel untuk mengisi banyak sel.</span>
                </div>

                @if($students->isEmpty())
                    <p class="empty">Tidak ada siswa aktif pada pilihan ini.</p>
                @else
                    @php $startBab = ($block - 1) * 10 + 1; @endphp
                    <div class="table-scroll grade-scroll">
                        <table class="data-table grade-table" data-mode="all">
                            <thead>
                                <tr>
                                    <th class="sticky-col">Siswa</th>
                                    @for($bab = $startBab; $bab <= $startBab + 9; $bab++)
                                        <th class="num-col bab-col" data-col-key="bab-{{ $bab }}">
                                            Bab {{ $bab }}
                                            <br>
                                            <a class="filter-missing" href="{{ route('academic.assessments.index', ['kelas_id' => $class->id, 'tab' => $category, 'blok' => $block, 'q' => $keyword, 'belum' => 'bab:'.$bab]) }}">Belum diisi</a>
                                            <br>
                                            <small class="muted">Rata-rata: {{ isset($classColumnAverages[$bab]) && $classColumnAverages[$bab] !== null ? number_format($classColumnAverages[$bab], 2, ',', '.') : '—' }}</small>
                                        </th>
                                    @endfor
                                    <th class="num-col avg-col">Rata-rata</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($students as $rowIndex => $student)
                                    <tr data-student-row="{{ $student->id }}">
                                        <td class="sticky-col">
                                            <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                            <br><span class="muted nis">{{ $student->nis }}</span>
                                        </td>
                                        @for($bab = $startBab; $bab <= $startBab + 9; $bab++)
                                            @php $value = $chapterValues[$student->id][$bab] ?? null; @endphp
                                            <td class="num-col bab-col" data-col-key="bab-{{ $bab }}">
                                                <div class="grade-cell">
                                                    <input class="grade-input {{ $value === null ? 'is-empty' : '' }}"
                                                           type="text" inputmode="decimal" autocomplete="off"
                                                           value="{{ $value !== null ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') : '' }}"
                                                           data-last="{{ $value !== null ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') : '' }}"
                                                           data-kind="chapter"
                                                           data-url="{{ route('academic.assessments.chapter-score.upsert') }}"
                                                           data-student-id="{{ $student->id }}"
                                                           data-kategori="{{ $category }}"
                                                           data-bab="{{ $bab }}"
                                                           data-col-key="bab-{{ $bab }}"
                                                           data-row="{{ $rowIndex }}"
                                                           data-col="bab-{{ $bab }}"
                                                           data-avg-target="avg-chapter-{{ $student->id }}-{{ $category }}"
                                                           @disabled(! $canEdit)
                                                           data-history='{{ json_encode(['student_id' => $student->id, 'jenis' => 'chapter', 'kategori' => $category, 'bab' => $bab]) }}'>
                                                    @if(Gate::allows('admin'))
                                                        <button type="button" class="cell-history" title="Riwayat perubahan" data-history-open='{{ json_encode(['student_id' => $student->id, 'jenis' => 'chapter', 'kategori' => $category, 'bab' => $bab]) }}' >↺</button>
                                                    @endif
                                                </div>
                                            </td>
                                        @endfor
                                        <td class="num-col avg-col">
                                            <strong id="avg-chapter-{{ $student->id }}-{{ $category }}">
                                                {{ isset($studentAverages[$student->id]) && $studentAverages[$student->id] !== null ? number_format($studentAverages[$student->id], 2, ',', '.') : '—' }}
                                            </strong>
                                        </td>
                                    </tr>
                                @endforeach
                                @foreach($inactiveStudents as $student)
                                    <tr class="grade-row-inactive">
                                        <td class="sticky-col">
                                            <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                            <br><span class="muted nis">{{ $student->nis }} · {{ $student->status?->label() }}</span>
                                        </td>
                                        <td class="num-col" colspan="11">
                                            <span class="muted">Siswa nonaktif — nilai hanya riwayat dan tidak dapat diubah.</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @include('academic.assessments._history-modal')
            </section>
        @endif
    @endif

    @if(Gate::allows('admin'))
        <p class="helper-text">
            Pengaturan batas atas nilai, ambang, dan rumus dapat diubah di
            <a href="{{ route('academic.settings.index') }}">Pengaturan</a>.
        </p>
    @endif
</x-academic>
