<x-academic title="Penilaian">
    <x-slot:head>
        <script src="{{ url('assets/js/academic-assessment.js') }}" defer></script>
    </x-slot:head>

    <div class="page-head">
        <div>
            <h1>Penilaian</h1>
            <p>Nilai 0–100. Kolom tersimpan otomatis saat kehilangan fokus. Kosongkan kolom untuk menghapus nilai.</p>
        </div>
        <div class="actions">
            @can('admin')
                @if($period)
                    <form class="inline-form" method="POST"
                          action="{{ $period->isLocked() ? route('academic.periods.unlock', $period) : route('academic.periods.lock', $period) }}"
                          @unless($period->isLocked()) onsubmit="return confirm('Kunci periode ini? Sensei tidak dapat mengubah nilai setelah dikunci.')" @endunless>
                        @csrf
                        <button class="btn btn-secondary" type="submit">{{ $period->isLocked() ? 'Buka Kunci Periode' : 'Kunci Periode' }}</button>
                    </form>
                @endif
                <a class="btn btn-secondary" href="{{ route('academic.periods.index') }}">Kelola Periode</a>
                <a class="btn btn-secondary" href="{{ route('academic.exam-types.index') }}">Jenis Ujian</a>
            @endcan
        </div>
    </div>

    @if($periods->isEmpty())
        <section class="panel">
            <div class="panel-head">
                <h2>Belum ada periode</h2>
            </div>
            <p class="muted">Buat periode penilaian terlebih dahulu sebelum mengisi nilai.</p>
            @can('admin')
                <a class="btn" href="{{ route('academic.periods.index') }}">Buat Periode</a>
            @endcan
        </section>
    @else
        <form class="filter-bar assessment-filter" method="GET" action="{{ route('academic.assessments.index') }}">
            <div class="field">
                <label for="q">Cari siswa</label>
                <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Nama atau NIS">
            </div>
            <div class="field">
                <label for="period_id">Periode</label>
                <select id="period_id" name="period_id" onchange="this.form.submit()" data-searchable>
                    @foreach($periods as $option)
                        <option value="{{ $option->id }}" @selected($period?->id === $option->id)>
                            {{ $option->label }} ({{ $option->status?->label() }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="kelas_id">Kelas</label>
                <select id="kelas_id" name="kelas_id" onchange="this.form.submit()" data-searchable>
                    <option value="all" @selected($kelasId === 'all')>Semua kelas</option>
                    <option value="none" @selected($kelasId === 'none')>Tanpa kelas</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) $class->id === $kelasId)>
                            {{ $class->nama }} ({{ $class->students_count }})
                        </option>
                    @endforeach
                </select>
            </div>
            <input type="hidden" name="kategori" value="{{ $kategori->value }}">
            <div class="actions">
                <button class="btn btn-secondary" type="submit">Terapkan</button>
            </div>
        </form>

        <div class="tab-bar">
            @foreach($categories as $category)
                <a class="tab {{ $kategori === $category ? 'active' : '' }}"
                   href="{{ route('academic.assessments.index', array_merge(request()->query(), ['period_id' => $period?->id, 'kelas_id' => $kelasId, 'kategori' => $category->value])) }}">
                    {{ $category->label() }}
                </a>
            @endforeach
        </div>

        @if($period?->isLocked())
            <div class="flash {{ $readOnly ? 'error' : 'success' }}">
                @if($readOnly)
                    Periode ini sudah dikunci. Nilai hanya dapat dibaca.
                @else
                    Periode ini sudah dikunci. Perubahan Anda sebagai admin akan dicatat pada log perubahan nilai.
                @endif
            </div>
        @endif

        @if($kategori === \App\Enums\AssessmentCategory::KANJI || $kategori === \App\Enums\AssessmentCategory::KOTOBA)
            <section class="panel">
                <div class="panel-head">
                    <h2>Nilai {{ $kategori->label() }}</h2>
                    <span class="muted">{{ $students->count() }} siswa · 50 bab</span>
                </div>

                @if($students->isEmpty())
                    <p class="empty">Tidak ada siswa aktif pada pilihan kelas ini.</p>
                @else
                    <div class="table-scroll grade-scroll">
                        <table class="data-table grade-table">
                            <thead>
                                <tr>
                                    <th class="sticky-col">Siswa</th>
                                    @for($bab = 1; $bab <= 50; $bab++)
                                        <th class="num-col bab-col">{{ $bab }}</th>
                                    @endfor
                                    <th class="num-col avg-col">RATA-RATA</th>
                                    <th class="num-col">Huruf</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($students as $student)
                                    <tr>
                                        <td class="sticky-col">
                                            <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                            <br><span class="muted nis">{{ $student->nis }}</span>
                                        </td>
                                        @for($bab = 1; $bab <= 50; $bab++)
                                            <td class="num-col">
                                                <input class="grade-input" type="text" inputmode="decimal" autocomplete="off"
                                                       value="{{ $chapterValues[$student->id][$bab] ?? '' }}"
                                                       data-url="{{ route('academic.assessments.chapter-score.upsert') }}"
                                                       data-student-id="{{ $student->id }}"
                                                       data-period-id="{{ $period->id }}"
                                                       data-kategori="{{ $kategori->value }}"
                                                       data-bab="{{ $bab }}"
                                                       data-avg-target="avg-chapter-{{ $student->id }}-{{ $kategori->value }}"
                                                       data-letter-target="letter-chapter-{{ $student->id }}-{{ $kategori->value }}"
                                                       @disabled($readOnly)>
                                            </td>
                                        @endfor
                                        @php($chapterAverage = $chapterAverages[$student->id] ?? null)
                                        <td class="num-col avg-col">
                                            <strong id="avg-chapter-{{ $student->id }}-{{ $kategori->value }}">
                                                {{ $chapterAverage !== null ? number_format($chapterAverage, 2, ',', '.') : '—' }}
                                            </strong>
                                        </td>
                                        <td class="num-col">
                                            <span class="grade-letter" id="letter-chapter-{{ $student->id }}-{{ $kategori->value }}">
                                                {{ $grade->letterGrade($chapterAverage) ?? '' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @else
            <section class="panel">
                <div class="panel-head">
                    <h2>Nilai {{ $kategori->label() }}</h2>
                    <span class="muted">{{ $students->count() }} siswa</span>
                </div>

                @if($examTypes->isEmpty())
                    <p class="empty">
                        @if($kategori === \App\Enums\AssessmentCategory::SHIKEN)
                            Belum ada Shiken aktif untuk kelas ini.
                        @else
                            Belum ada jenis Ujikom aktif.
                        @endif
                        @can('admin')
                            <a href="{{ route('academic.exam-types.index') }}">Buat jenis ujian</a>.
                        @endcan
                    </p>
                @elseif($students->isEmpty())
                    <p class="empty">Tidak ada siswa aktif pada pilihan kelas ini.</p>
                @else
                    <div class="table-scroll grade-scroll">
                        <table class="data-table grade-table">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="sticky-col">Siswa</th>
                                    @foreach($examTypes as $examType)
                                        <th colspan="{{ $examType->max_remedial + 3 }}" class="group-head">
                                            {{ $examType->label }}
                                            @if($examType->bab_awal !== null && ! str_contains(mb_strtolower($examType->label), 'bab'))
                                                <span class="muted">(Bab {{ $examType->bab_awal }}–{{ $examType->bab_akhir }})</span>
                                            @endif
                                        </th>
                                    @endforeach
                                </tr>
                                <tr>
                                    @foreach($examTypes as $examType)
                                        @for($attempt = 0; $attempt <= $examType->max_remedial; $attempt++)
                                            <th class="num-col">{{ $attempt === 0 ? 'Awal' : 'Remed. '.$attempt }}</th>
                                        @endfor
                                        <th class="num-col avg-col">RATA-RATA</th>
                                        <th class="num-col">Status</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($students as $student)
                                    <tr>
                                        <td class="sticky-col">
                                            <a href="{{ route('academic.students.show', $student) }}">{{ $student->nama }}</a>
                                            <br><span class="muted nis">{{ $student->nis }}</span>
                                        </td>
                                        @foreach($examTypes as $examType)
                                            @for($attempt = 0; $attempt <= $examType->max_remedial; $attempt++)
                                                <td class="num-col">
                                                    <input class="grade-input" type="text" inputmode="decimal" autocomplete="off"
                                                           value="{{ $examValues[$student->id][$examType->id][$attempt] ?? '' }}"
                                                           data-url="{{ route('academic.assessments.exam-score.upsert') }}"
                                                           data-student-id="{{ $student->id }}"
                                                           data-period-id="{{ $period->id }}"
                                                           data-exam-type-id="{{ $examType->id }}"
                                                           data-attempt="{{ $attempt }}"
                                                           data-avg-target="avg-exam-{{ $student->id }}-{{ $examType->id }}"
                                                           data-letter-target="letter-exam-{{ $student->id }}-{{ $examType->id }}"
                                                           data-badge-target="badge-exam-{{ $student->id }}-{{ $examType->id }}"
                                                           @disabled($readOnly)>
                                                </td>
                                            @endfor
                                            @php($average = $examAverages[$student->id][$examType->id] ?? null)
                                            @php($passed = $examType->kategori === \App\Enums\AssessmentCategory::SHIKEN ? $grade->shikenLolos($average) : $grade->ujikomKompeten($average))
                                            <td class="num-col avg-col">
                                                <strong id="avg-exam-{{ $student->id }}-{{ $examType->id }}">
                                                    {{ $average !== null ? number_format($average, 2, ',', '.') : '—' }}
                                                </strong>
                                                <br>
                                                <span class="grade-letter" id="letter-exam-{{ $student->id }}-{{ $examType->id }}">
                                                    {{ $grade->letterGrade($average) ?? '' }}
                                                </span>
                                            </td>
                                            <td class="num-col">
                                                <span id="badge-exam-{{ $student->id }}-{{ $examType->id }}"
                                                      class="badge {{ $average === null ? 'badge-muted' : ($passed ? 'badge-ok' : 'badge-warn') }}">
                                                    @if($average === null)
                                                        —
                                                    @else
                                                        {{ $passed ? ($examType->kategori === \App\Enums\AssessmentCategory::SHIKEN ? 'Lolos' : 'Kompeten') : 'Belum' }}
                                                    @endif
                                                </span>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    @endif
</x-academic>
