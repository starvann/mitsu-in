<x-base title="Tambah Akun" body-class="academic-app" no-main>
    <x-slot:head>
        @vite(['resources/css/academic-ui.css'])
    </x-slot:head>

    @include('users.dashboard.partials.panel-nav')

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel Superadmin</span>
                <h1>Tambah Akun</h1>
                <p>Buat akun baru selain siswa. Akun siswa dibuat dari data siswa.</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ route('dashboard.users') }}">Kembali</a>
            </div>
        </div>

        @if($errors->any())
            <div class="flash error">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="panel">
            <form method="POST" action="{{ route('dashboard.users.store') }}" class="form-grid">
                @csrf
                <div class="field">
                    <label for="nama">Nama</label>
                    <input id="nama" type="text" name="nama" value="{{ old('nama') }}" required>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required>
                </div>
                <div class="field">
                    <label for="no_hp">No HP</label>
                    <input id="no_hp" type="text" inputmode="numeric" name="no_hp" value="{{ old('no_hp') }}" required>
                </div>
                <div class="field">
                    <label for="tanggal_lahir">Tanggal lahir</label>
                    <input id="tanggal_lahir" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required>
                </div>
                <div class="field">
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        @foreach($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="referrer_type">Kategori Referrer</label>
                    <select id="referrer_type" name="referrer_type">
                        <option value="">—</option>
                        <option value="perorangan" @selected(old('referrer_type') === 'perorangan')>Perorangan</option>
                        <option value="sekolah" @selected(old('referrer_type') === 'sekolah')>Sekolah</option>
                    </select>
                    <small class="muted">Wajib untuk role Referrer.</small>
                </div>
                <div class="field" style="align-self:end">
                    <button class="btn" type="submit">Simpan Akun</button>
                </div>
            </form>
        </section>
    </div>
</x-base>
