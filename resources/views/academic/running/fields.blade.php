@php($session = $session ?? null)
@php($defaultDate = $session?->tanggal?->toDateString()
    ?? (now()->format('Y-m') === $month->format('Y-m') ? now()->toDateString() : $month->copy()->startOfMonth()->toDateString()))
<div class="form-grid compact-grid">
    <div class="field field-wide">
        <label>Siswa</label>
        <select name="student_id" required data-searchable>
            <option value="">—</option>
            @foreach($students as $student)
                <option class="nis" value="{{ $student->id }}" @selected((string) old('student_id', $session?->student_id) === (string) $student->id)>
                    {{ $student->nama }} ({{ $student->nis }}) — {{ $student->namaKelas() }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>Minggu</label>
        <select name="minggu" required>
            @for($week = 1; $week <= 4; $week++)
                <option value="{{ $week }}" @selected((string) old('minggu', $session?->minggu ?? 1) === (string) $week)>Minggu {{ $week }}</option>
            @endfor
        </select>
    </div>
    <div class="field">
        <label>Tanggal</label>
        <input type="date" name="tanggal" value="{{ old('tanggal', $defaultDate) }}" required>
    </div>
    <div class="field">
        <label>Jarak (km)</label>
        <input type="number" name="jarak_km" step="0.01" min="0.01" max="1000" value="{{ old('jarak_km', $session?->jarak_km) }}" required>
    </div>
    <div class="field">
        <label>Waktu (menit)</label>
        <input type="number" name="waktu_menit" step="0.01" min="0.01" max="1440" value="{{ old('waktu_menit', $session?->waktu_menit) }}" required>
    </div>
    <div class="field field-wide">
        <label>Catatan</label>
        <input type="text" name="catatan" maxlength="2000" value="{{ old('catatan', $session?->catatan) }}">
    </div>
</div>
