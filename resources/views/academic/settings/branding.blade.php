<x-academic title="Pengaturan Branding">
    <div class="page-head">
        <div>
            <h1>Pengaturan Branding</h1>
            <p>Nama aplikasi, subjudul lembaga, dan logo yang dipakai di seluruh halaman.</p>
        </div>
        <button class="btn btn-secondary" type="button" onclick="document.getElementById('branding-dialog').showModal()">Edit Branding</button>
    </div>

    @if(! empty($branding['logo_url']))
        <section class="panel branding-preview">
            <img src="{{ $branding['logo_url'] }}" alt="Logo {{ $branding['app_name'] }}">
            <div><strong>{{ $branding['app_name'] }}</strong><p class="helper-text">{{ $branding['app_subname'] }}</p></div>
        </section>
    @endif

    <dialog id="branding-dialog" class="ui-dialog">
        <div class="ui-dialog-head"><h2>Edit Branding</h2><button type="button" class="dialog-close" onclick="this.closest('dialog').close()">&times;</button></div>
        <form method="POST" action="{{ route('academic.settings.branding.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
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

            <div class="ui-dialog-body">
                <div class="form-grid">
                    <div class="field field-wide"><label for="app_name">Nama aplikasi</label><input id="app_name" name="app_name" type="text" maxlength="80" value="{{ old('app_name', $branding['app_name']) }}" required></div>
                    <div class="field field-wide"><label for="app_subname">Subjudul lembaga</label><input id="app_subname" name="app_subname" type="text" maxlength="120" value="{{ old('app_subname', $branding['app_subname']) }}"></div>
                    <div class="field field-wide"><label for="logo">Logo</label><input id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp"><p class="helper-text">JPG, PNG, atau WEBP. Maksimal 2 MB.</p></div>
                </div>
                @if(! empty($branding['logo_url']))
                    <label class="field-check"><input type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo'))><span>Hapus logo aktif</span></label>
                @endif
            </div>
            <div class="ui-dialog-foot ui-dialog-foot-split">
                <button class="btn btn-danger" type="submit" formaction="{{ route('academic.settings.branding.reset') }}" formmethod="POST" onclick="return confirm('Kembalikan branding ke bawaan?')">Reset</button>
                <span><button class="btn btn-secondary" type="button" onclick="this.closest('dialog').close()">Batal</button><button class="btn" type="submit">Simpan</button></span>
            </div>
        </form>
    </dialog>
</x-academic>
