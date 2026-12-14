<dialog id="branding-dialog" class="ui-dialog">
    <div class="ui-dialog-head">
        <h2>Edit Branding</h2>
        <button type="button" class="dialog-close" onclick="this.closest('dialog').close()">&times;</button>
    </div>

    <form method="POST" action="{{ route('academic.settings.branding.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="ui-dialog-body">
            <div class="form-grid">
                <div class="field field-wide">
                    <label for="branding-app-name">Nama aplikasi</label>
                    <input id="branding-app-name" name="app_name" type="text" maxlength="80"
                           value="{{ old('app_name', $branding['app_name']) }}" required>
                    <p class="helper-text">Contoh: Mitsu-in atau SISPENSI LPK MITSUGAKUEN.</p>
                </div>
                <div class="field field-wide">
                    <label for="branding-app-subname">Subjudul lembaga</label>
                    <input id="branding-app-subname" name="app_subname" type="text" maxlength="120"
                           value="{{ old('app_subname', $branding['app_subname']) }}">
                    <p class="helper-text">Contoh: LPK Mitsu Gakuen Banyuputih.</p>
                </div>
                <div class="field field-wide">
                    <label for="branding-logo">Logo</label>
                    <input id="branding-logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp">
                    <p class="helper-text">JPG, PNG, atau WEBP. Maksimal 2 MB. Rasio kotak paling baik.</p>
                </div>
            </div>

            @if(! empty($branding['logo_url']))
                <div class="branding-preview">
                    <img src="{{ $branding['logo_url'] }}" alt="Logo {{ $branding['app_name'] }}">
                    <label class="field-check">
                        <input type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo'))>
                        <span>Hapus logo aktif</span>
                    </label>
                </div>
            @endif
        </div>

        <div class="ui-dialog-foot ui-dialog-foot-split">
            <button class="btn btn-danger" type="submit" form="branding-reset-form">Reset</button>
            <span>
                <button class="btn btn-secondary" type="button" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn" type="submit">Simpan</button>
            </span>
        </div>
    </form>

    <form id="branding-reset-form" method="POST" action="{{ route('academic.settings.branding.reset') }}"
          onsubmit="return confirm('Kembalikan branding ke bawaan?')">
        @csrf
    </form>
</dialog>
