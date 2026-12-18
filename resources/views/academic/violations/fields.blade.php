@php
    $violation = $violation ?? null;
    $isEdit = $violation !== null;
@endphp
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

    @php
        $selectedType = old('violation_type_id');
        if ($isEdit && $selectedType === null) {
            $selectedType = ($violationTypes ?? $activeViolationTypes)->firstWhere('nama', $violation->jenis_pelanggaran)?->id;
        }
        $options = ($violationTypes ?? $activeViolationTypes);
        if ($isEdit) {
            $options = $options->filter(fn ($type) => $type->aktif || (string) $type->id === (string) $selectedType)->values();
        }
    @endphp
    <div class="field">
        <label>Poin</label>
        <input id="violation-points" class="js-violation-points" type="text" value="{{ $isEdit ? $violation->poin : '' }}" placeholder="Otomatis" readonly>
    </div>
    <div class="field field-wide">
        <label for="violation-type">Jenis pelanggaran</label>
        <select id="violation-type" class="js-violation-type" name="violation_type_id" @required(! $isEdit) data-searchable>
            <option value="">{{ $isEdit ? '— pertahankan jenis & poin lama —' : '— pilih jenis pelanggaran —' }}</option>
            @foreach($options as $type)
                <option value="{{ $type->id }}" data-poin="{{ $type->poin }}" @selected((string) $selectedType === (string) $type->id)>
                    {{ $type->nama }} — {{ $type->poin }} poin{{ $type->aktif ? '' : ' (nonaktif)' }}
                </option>
            @endforeach
        </select>
        @if($isEdit)
            <p class="helper-text">Memilih jenis lain mengganti nama dan poin catatan ini sesuai master. Memilih opsi pertama mempertahankan snapshot lama.</p>
        @elseif($activeViolationTypes->isEmpty())
            <p class="helper-text">Belum ada jenis pelanggaran aktif. Minta Admin mengisi master terlebih dahulu.</p>
        @endif
    </div>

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
        <label>Berkas bukti (privat)</label>
        <input type="file" name="bukti_file" accept=".jpg,.jpeg,.png,.webp,.pdf">
        <input type="hidden" name="bukti_path" value="{{ old('bukti_path', $violation?->bukti_path) }}">
        <p class="helper-text">Maksimal 5 MB. Disimpan di disk privat dan diakses lewat tautan bertanda tangan.</p>
    </div>
    <div class="field field-wide">
        <label>Keterangan bukti</label>
        <input type="text" name="keterangan_bukti" maxlength="2000" value="{{ old('keterangan_bukti', $violation?->keterangan_bukti) }}">
    </div>
</div>
