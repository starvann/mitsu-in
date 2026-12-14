@php($violation = $violation ?? null)
@php($isEdit = $violation !== null)
<div class="form-grid compact-grid">
    <div class="field field-wide">
        <label>Siswa</label>
        <select name="student_id" required data-searchable>
            <option value="">—</option>
            @foreach($students as $student)
                <option class="nis" value="{{ $student->id }}" @selected((string) old('student_id', $violation?->student_id) === (string) $student->id)>
                    {{ $student->nama }} ({{ $student->nis }}) — {{ $student->namaKelas() }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>Tanggal</label>
        <input type="date" name="tanggal" value="{{ old('tanggal', $violation?->tanggal?->toDateString() ?? now()->toDateString()) }}" required>
    </div>

    @if($isEdit)
        <div class="field">
            <label>Poin</label>
            <input type="number" name="poin" min="0" max="1000" value="{{ old('poin', $violation->poin) }}" required>
        </div>
        <div class="field field-wide">
            <label>Jenis pelanggaran</label>
            <input type="text" name="jenis_pelanggaran" maxlength="200" value="{{ old('jenis_pelanggaran', $violation->jenis_pelanggaran) }}" required>
            <p class="helper-text">Mengubah jenis atau poin di sini hanya mengubah catatan ini, bukan master.</p>
        </div>
    @else
        <div class="field">
            <label>Poin</label>
            <input id="violation-points" type="text" value="" placeholder="Otomatis" readonly>
        </div>
        <div class="field field-wide">
            <label for="violation-type">Jenis pelanggaran</label>
            <select id="violation-type" name="violation_type_id" required data-searchable>
                <option value="">— pilih jenis pelanggaran —</option>
                @foreach($activeViolationTypes as $type)
                    <option value="{{ $type->id }}" data-poin="{{ $type->poin }}" @selected((string) old('violation_type_id') === (string) $type->id)>
                        {{ $type->nama }} — {{ $type->poin }} poin
                    </option>
                @endforeach
            </select>
            @if($activeViolationTypes->isEmpty())
                <p class="helper-text">Belum ada jenis pelanggaran aktif. Minta Admin mengisi master terlebih dahulu.</p>
            @endif
        </div>
    @endif

    <div class="field">
        <label>Tindakan</label>
        <input type="text" name="tindakan" maxlength="200" value="{{ old('tindakan', $violation?->tindakan) }}">
    </div>
    <div class="field">
        <label>Jangka waktu</label>
        <input type="text" name="jangka_waktu" maxlength="60" value="{{ old('jangka_waktu', $violation?->jangka_waktu) }}">
    </div>
    <div class="field">
        <label>Status tindakan</label>
        <select name="status_tindakan" required>
            @foreach($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status_tindakan', $violation?->status_tindakan?->value ?? 'Sedang Berjalan') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>URL bukti</label>
        <input type="url" name="bukti_path" maxlength="2000" value="{{ old('bukti_path', $violation?->bukti_path) }}" placeholder="https://...">
    </div>
    <div class="field field-wide">
        <label>Keterangan bukti</label>
        <input type="text" name="keterangan_bukti" maxlength="2000" value="{{ old('keterangan_bukti', $violation?->keterangan_bukti) }}">
    </div>
</div>
