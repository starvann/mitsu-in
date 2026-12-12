<x-academic title="Pengaturan Branding">
    <div class="page-head">
        <div>
            <h1>Pengaturan Branding</h1>
            <p>Nama aplikasi, subjudul lembaga, dan logo yang dipakai di seluruh halaman.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.dashboard') }}">Kembali ke Dashboard</a>
    </div>

    <div class="section-split">
        <section class="panel">
            <div class="panel-head">
                <h2>Identitas aplikasi</h2>
            </div>

            <form method="POST" action="{{ route('academic.settings.branding.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-grid">
                    <div class="field field-wide">
                        <label for="app_name">Nama aplikasi</label>
                        <input id="app_name" name="app_name" type="text" maxlength="80"
                               value="{{ old('app_name', $branding['app_name']) }}" required>
                        <p class="helper-text">Contoh: Mitsu-in atau SISPENSI LPK MITSUGAKUEN.</p>
                    </div>
                    <div class="field field-wide">
                        <label for="app_subname">Subjudul lembaga</label>
                        <input id="app_subname" name="app_subname" type="text" maxlength="120"
                               value="{{ old('app_subname', $branding['app_subname']) }}">
                        <p class="helper-text">Contoh: LPK Mitsu Gakuen Banyuputih.</p>
                    </div>
                    <div class="field field-wide">
                        <label for="logo">Logo</label>
                        <input id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp">
                        <p class="helper-text">JPG, PNG, atau WEBP. Maksimal 2 MB. Rasio kotak paling baik.</p>
                    </div>
                </div>

                @if(! empty($branding['logo_url']))
                    <div class="branding-preview">
                        <img src="{{ $branding['logo_url'] }}" alt="Logo {{ $branding['app_name'] }}">
                        <div>
                            <strong>Logo aktif</strong>
                            <p class="helper-text">Unggah berkas baru untuk mengganti, atau centang opsi di bawah.</p>
                            <label class="field-check">
                                <input type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo'))>
                                <span>Hapus logo aktif</span>
                            </label>
                        </div>
                    </div>
                @endif

                <div class="form-actions">
                    <button class="btn" type="submit">Simpan Branding</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Reset</h2>
            </div>
            <p class="helper-text">
                Mengembalikan nama, subjudul, dan logo ke bawaan aplikasi. Tindakan ini juga menghapus berkas logo yang diunggah.
            </p>
            <form method="POST" action="{{ route('academic.settings.branding.reset') }}"
                  onsubmit="return confirm('Kembalikan branding ke bawaan?')">
                @csrf
                <div class="form-actions">
                    <button class="btn btn-danger" type="submit">Reset ke Bawaan</button>
                </div>
            </form>
        </section>
    </div>
</x-academic>
