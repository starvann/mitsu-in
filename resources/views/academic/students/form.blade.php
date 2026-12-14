@php
    $editing = $student->exists;
    $genderValue = old('jenis_kelamin', $student->jenis_kelamin?->value);
    $statusValue = old('status', $student->status?->value ?? 'Aktif');
    $presenceValue = old('status_keberadaan', $student->status_keberadaan?->value);
    $action = $editing ? route('academic.students.update', $student) : route('academic.students.store');
@endphp

<x-academic :title="$editing ? 'Edit Siswa' : 'Tambah Siswa'">
    <div class="page-head">
        <div>
            <h1>{{ $editing ? 'Edit Siswa' : 'Tambah Siswa' }}</h1>
            <p>{{ $editing ? 'Perbarui identitas siswa.' : 'Masukkan data identitas siswa baru.' }}</p>
        </div>
        <a class="btn btn-secondary" href="{{ $editing ? route('academic.students.show', $student) : route('academic.students.index') }}">Kembali</a>
    </div>

    <section class="panel">
        <form method="POST" action="{{ $action }}">
            @csrf
            @if($editing)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="field">
                    <label for="nis">NIS</label>
                    <input id="nis" class="nis" name="nis" type="text" value="{{ old('nis', $student->nis) }}" required>
                </div>
                <div class="field">
                    <label for="nama">Nama lengkap</label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $student->nama) }}" required>
                </div>
                <div class="field">
                    <label for="jenis_kelamin">Jenis kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="">Pilih</option>
                        @foreach($genders as $gender)
                            <option value="{{ $gender->value }}" @selected($genderValue === $gender->value)>{{ $gender->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="kelas_id">Kelas</label>
                    <select id="kelas_id" name="kelas_id" data-searchable>
                        <option value="">Belum Ada Kelas</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) old('kelas_id', $student->kelas_id) === (string) $class->id)>{{ $class->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="ttl">Tempat, tanggal lahir</label>
                    <input id="ttl" name="ttl" type="text" value="{{ old('ttl', $student->ttl) }}" placeholder="BATANG, 01 JANUARI 2002">
                </div>
                <div class="field">
                    <label for="no_hp">No HP</label>
                    <input id="no_hp" name="no_hp" type="text" value="{{ old('no_hp', $student->no_hp) }}">
                </div>
                <div class="field field-wide">
                    <label for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat">{{ old('alamat', $student->alamat) }}</textarea>
                </div>
                <div class="field">
                    <label for="sekolah_asal">Sekolah asal</label>
                    <input id="sekolah_asal" name="sekolah_asal" type="text" value="{{ old('sekolah_asal', $student->sekolah_asal) }}">
                </div>
                <div class="field">
                    <label for="tanggal_masuk">Tanggal masuk LPK</label>
                    <input id="tanggal_masuk" name="tanggal_masuk" type="date" value="{{ old('tanggal_masuk', $student->tanggal_masuk?->format('Y-m-d')) }}">
                </div>
                <div class="field">
                    <label for="tanggal_lulus_job">Tanggal lulus job</label>
                    <input id="tanggal_lulus_job" name="tanggal_lulus_job" type="date" value="{{ old('tanggal_lulus_job', $student->tanggal_lulus_job?->format('Y-m-d')) }}">
                </div>
                <div class="field">
                    <label for="status">Status siswa</label>
                    <select id="status" name="status" required>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected($statusValue === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="status_keberadaan">Status keberadaan</label>
                    <select id="status_keberadaan" name="status_keberadaan">
                        <option value="">—</option>
                        @foreach($presences as $presence)
                            <option value="{{ $presence->value }}" @selected($presenceValue === $presence->value)>{{ $presence->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field field-wide">
                    <label for="catatan">Catatan</label>
                    <textarea id="catatan" name="catatan">{{ old('catatan', $student->catatan) }}</textarea>
                </div>
            </div>

            <details class="row-editor">
                <summary>Tautan dokumen (opsional)</summary>
                <div class="form-grid">
                    <div class="field">
                        <label for="dok_pas_foto">Pas foto</label>
                        <input id="dok_pas_foto" name="dok_pas_foto" type="url" value="{{ old('dok_pas_foto', $student->dok_pas_foto) }}">
                    </div>
                    <div class="field">
                        <label for="dok_ktp">KTP</label>
                        <input id="dok_ktp" name="dok_ktp" type="url" value="{{ old('dok_ktp', $student->dok_ktp) }}">
                    </div>
                    <div class="field">
                        <label for="dok_akta">Akta</label>
                        <input id="dok_akta" name="dok_akta" type="url" value="{{ old('dok_akta', $student->dok_akta) }}">
                    </div>
                    <div class="field">
                        <label for="dok_ijazah">Ijazah</label>
                        <input id="dok_ijazah" name="dok_ijazah" type="url" value="{{ old('dok_ijazah', $student->dok_ijazah) }}">
                    </div>
                    <div class="field">
                        <label for="dok_surat_izin_ortu">Surat izin orang tua</label>
                        <input id="dok_surat_izin_ortu" name="dok_surat_izin_ortu" type="url" value="{{ old('dok_surat_izin_ortu', $student->dok_surat_izin_ortu) }}">
                    </div>
                    <div class="field">
                        <label for="dok_mcu1">MCU 1</label>
                        <input id="dok_mcu1" name="dok_mcu1" type="url" value="{{ old('dok_mcu1', $student->dok_mcu1) }}">
                    </div>
                </div>
            </details>

            <div class="form-actions">
                <button class="btn" type="submit">{{ $editing ? 'Simpan Perubahan' : 'Simpan Siswa' }}</button>
                <a class="btn btn-secondary" href="{{ $editing ? route('academic.students.show', $student) : route('academic.students.index') }}">Batal</a>
            </div>
        </form>
    </section>
</x-academic>
