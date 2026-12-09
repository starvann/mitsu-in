<x-base title="Ganti Password" body-class="student-app chpasswd" no-main>
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/ui.css') }}">
    </x-slot:head>

    <div class="chpasswd-shell">
        <a class="chpasswd-home" href="{{ url('dashboard') }}" title="Kembali ke dashboard" aria-label="Kembali ke dashboard">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m3 10 9-7 9 7"></path>
                <path d="M5 9v11a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9"></path>
            </svg>
        </a>

        <h1 class="chpasswd-title">Ganti Password</h1>

        <img class="chpasswd-daruma" src="{{ url('assets/img/daruma.png') }}" alt="Ilustrasi daruma">

        <form class="chpasswd-form" action="{{ url("dashboard/change-pass/$id") }}" method="post">
            @csrf
            @method('PUT')

            @if($errors->any())
                <div class="ui-form-error">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="field">
                <label for="password_lama">Password Lama</label>
                <input id="password_lama" type="password" name="password_lama" autocomplete="current-password"
                       @error('password_lama') aria-invalid="true" @enderror>
            </div>

            <div class="field">
                <label for="password_baru">Password Baru</label>
                <input id="password_baru" type="password" name="password_baru" autocomplete="new-password"
                       @error('password_baru') aria-invalid="true" @enderror>
            </div>

            <div class="field">
                <label for="ulangi_password_baru">Ulangi Password Baru</label>
                <input id="ulangi_password_baru" type="password" name="ulangi_password_baru" autocomplete="new-password"
                       @error('ulangi_password_baru') aria-invalid="true" @enderror>
            </div>

            <button class="chpasswd-submit" type="submit">Ganti Password</button>
        </form>

        <a class="chpasswd-back" href="{{ url('dashboard') }}">Kembali ke dashboard</a>
    </div>
</x-base>
