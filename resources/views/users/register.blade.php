<x-base title="Register" body-class="screen-auth auth-register" main-class="auth-page">
  <x-slot:head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@300..700&family=Shippori+Mincho:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/auth-ui.css'])
  </x-slot:head>

  @php
    $registerStep = ($errors->has('password') || $errors->has('password_confirm') || $errors->has('kode')) ? 2 : 1;
  @endphp

  <div class="auth-shell">
    <aside class="auth-visual auth-visual--register" aria-hidden="true">
      <span class="auth-visual__jp-sm">こんにちは!</span>
      <span class="auth-visual__jp-xl">新しい一歩</span>
      <span class="auth-visual__circle"></span>
    </aside>

    <section class="auth-panel auth-panel--register">
      <div class="auth-form-wrap">
        <div class="auth-brand">
          @if(! empty($branding['logo_url']))
            <img src="{{ $branding['logo_url'] }}" alt="">
          @endif
          <div>
            <strong>{{ $branding['app_name'] }}</strong>
            @if(! empty($branding['app_subname']))
              <span>{{ $branding['app_subname'] }}</span>
            @endif
          </div>
        </div>

        <h1 class="auth-title">SIGN UP</h1>

        <div class="register-steps" data-step="{{ $registerStep }}">
          <div class="register-step {{ $registerStep === 1 ? 'is-active' : '' }}" data-step-indicator="1">
            <span class="register-step__bar"></span>
            <span class="register-step__label">1. Data diri</span>
          </div>
          <div class="register-step {{ $registerStep === 2 ? 'is-active' : '' }}" data-step-indicator="2">
            <span class="register-step__bar"></span>
            <span class="register-step__label">2. Keamanan</span>
          </div>
        </div>

        @if(!empty($errors->all()))
        <div class="auth-alert auth-alert--error">
          @foreach($errors->all() as $err_msg)
          <p>{{ $err_msg }}</p>
          @endforeach
        </div>
        @endif
        @if(session('success'))
        <div class="success-msg auth-alert auth-alert--success">
          {{ session('success') }}
        </div>
        @endif

        <noscript>
          <style>
            .register-pane[hidden] { display: flex !important; }
          </style>
        </noscript>

        <form action="{{ url('register') }}" method="post" id="registerForm" class="auth-card auth-card--register" data-initial-step="{{ $registerStep }}">
          @csrf

          <div class="register-pane" data-pane="1" @if($registerStep === 2) hidden @endif>
            <label class="field">
              <span class="field__label">Nama lengkap</span>
              <input type="text" name="nama" placeholder="Sesuai KTP atau ijazah" @error('nama') aria-invalid="true" @enderror value="{{ old('nama') }}" required>
            </label>
            <label class="field">
              <span class="field__label">Email</span>
              <input type="email" name="email" placeholder="nama@email.com" @error('email') aria-invalid="true" @enderror value="{{ old('email') }}" required>
            </label>
            <label class="field">
              <span class="field__label">No. handphone</span>
              <input type="text" name="no_hp" inputmode="tel" placeholder="08123456789" @error('no_hp') aria-invalid="true" @enderror value="{{ old('no_hp') }}" required>
            </label>
            <label class="field">
              <span class="field__label">Tanggal lahir</span>
              <input type="date" name="tanggal_lahir" max="{{ now()->format('Y-m-d') }}" @error('tanggal_lahir') aria-invalid="true" @enderror value="{{ old('tanggal_lahir') }}" required>
            </label>
            <button type="button" class="btn-auth btn-auth--blue" id="registerNext">Lanjut</button>
          </div>

          <div class="register-pane" data-pane="2" @if($registerStep === 1) hidden @endif>
            <label class="field">
              <span class="field__label">Password</span>
              <input type="password" name="password" placeholder="Buat password yang kuat" @error('password') aria-invalid="true" @enderror required>
            </label>
            <label class="field">
              <span class="field__label">Ulangi Password</span>
              <input type="password" name="password_confirm" placeholder="Ulangi password kamu" @error('password_confirm') aria-invalid="true" @enderror required>
            </label>
            <label class="field">
              <span class="field__label">Kode</span>
              <input type="text" name="kode" id="kode" placeholder="Masukkan kode yang diberikan petugas..." @error('kode') aria-invalid="true" @enderror value="{{ old('kode') ?? 'stdn' }}" required>
            </label>
            <div id="referrerTypeField" @if(old('kode') !== 'refl') hidden @endif>
                <label class="field">
                    <span class="field__label">Kategori Referrer (isi jika kode refl)</span>
                    <select name="referrer_type" id="referrer_type">
                        <option value="perorangan" @selected(old('referrer_type') === 'perorangan')>Perorangan</option>
                        <option value="sekolah" @selected(old('referrer_type') === 'sekolah')>Sekolah</option>
                    </select>
                </label>
            </div>
            <button type="submit" class="btn-auth btn-auth--blue">Daftar</button>
            <button type="button" class="register-back" id="registerBack">Kembali</button>
          </div>
        </form>

        <p class="auth-helper auth-helper--register">
          Sudah punya akun? <a href="{{ url('login') }}">Masuk</a>
        </p>
      </div>
    </section>
  </div>

  <script src="/js/password-toggler.js"></script>
  <script>
    (function() {
      var form = document.getElementById('registerForm');
      var steps = document.querySelector('.register-steps');
      var panes = form.querySelectorAll('.register-pane');
      var indicators = steps.querySelectorAll('.register-step');
      var next = document.getElementById('registerNext');
      var back = document.getElementById('registerBack');
      var kodeInput = document.getElementById('kode');
      var referrerTypeField = document.getElementById('referrerTypeField');
      var current = parseInt(form.dataset.initialStep, 10) || 1;

      function syncReferrerType() {
        if (!kodeInput || !referrerTypeField) { return; }
        referrerTypeField.hidden = kodeInput.value.trim().toLowerCase() !== 'refl';
      }

      function setStep(step) {
        current = step;
        steps.dataset.step = String(step);
        panes.forEach(function(pane) {
          pane.hidden = parseInt(pane.dataset.pane, 10) !== step;
        });
        indicators.forEach(function(indicator) {
          indicator.classList.toggle('is-active', parseInt(indicator.dataset.stepIndicator, 10) === step);
        });
      }

      function validatePane(pane) {
        var fields = pane.querySelectorAll('input, select, textarea');
        for (var i = 0; i < fields.length; i++) {
          if (!fields[i].checkValidity()) {
            fields[i].reportValidity();
            return false;
          }
        }
        return true;
      }

      next.addEventListener('click', function() {
        if (validatePane(panes[0])) {
          setStep(2);
        }
      });

      back.addEventListener('click', function() {
        setStep(1);
      });

      panes[0].querySelectorAll('input, select, textarea').forEach(function(field) {
        field.addEventListener('keydown', function(event) {
          if (event.key === 'Enter') {
            event.preventDefault();
            next.click();
          }
        });
      });

      if (kodeInput) {
        kodeInput.addEventListener('input', syncReferrerType);
        kodeInput.addEventListener('change', syncReferrerType);
      }

      setStep(current);
      syncReferrerType();
    })();
  </script>
</x-base>
