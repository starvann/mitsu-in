<x-base title="Login" body-class="screen-auth auth-login" main-class="auth-page">
  <x-slot:head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@300..700&family=Shippori+Mincho:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ url('assets/css/auth-v1.css') }}">
  </x-slot:head>

  <div class="auth-shell">
    <section class="auth-panel auth-panel--login">
      <span class="auth-kana" aria-hidden="true">おかえりなさい</span>

      <div class="auth-form-wrap auth-form-wrap--login">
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

        <h1 class="auth-title auth-title--login">LOGIN</h1>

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

        <form action="{{ url('login') }}" method="post" id="loginForm" class="auth-card auth-card--login">
          @csrf
          <label class="field">
            <span class="field__label">Email</span>
            <input type="email" name="email" placeholder="Masukkan email kamu" @error('email') aria-invalid="true" @enderror value="{{ old('email') }}" required>
          </label>
          <label class="field">
            <span class="field__label">Password</span>
            <input type="password" name="password" placeholder="Masukkan password kamu" @error('password') aria-invalid="true" @enderror required>
          </label>
          <label class="field-check" for="remember_me">
            <input type="checkbox" name="remember_me" id="remember_me" @checked(old('remember_me'))>
            <span>Ingat Saya</span>
          </label>
          <button type="submit" class="btn-auth btn-auth--red">Sign In</button>
          <p class="auth-helper auth-helper--login">
            Belum memiliki akun? <a href="{{ url('register') }}">Daftar di sini</a>
          </p>
        </form>
      </div>
    </section>

    <aside class="auth-visual auth-visual--login" aria-hidden="true">
      <p class="auth-quote">“Bukan sekadar mimpi, sekarang waktunya mengambil langkah nyata untuk masa depanmu di Jepang.”</p>
    </aside>
  </div>

  <script src="/js/password-toggler.js"></script>
</x-base>
