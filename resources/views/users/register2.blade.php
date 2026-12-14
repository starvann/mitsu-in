<x-base title="Register Siswa" body-class="screen-auth auth-register2" main-class="auth-page">
  <x-slot:head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@300..700&family=Shippori+Mincho:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ url('assets/css/auth-v1.css') }}">
    <style>
      .reg2 {
        --r2-navy: #24265b;
        --r2-navy-soft: #3f4574;
        --r2-cream: #f6f0df;
        --r2-line: #e4d9c6;
        --r2-pink: #dc3e54;
        --r2-pink-dark: #a62639;
        --r2-ink: #2c2a45;
        --r2-mut: #6f6c86;
        --r2-ease: cubic-bezier(.16, 1, .3, 1);
        display: grid;
        grid-template-columns: minmax(258px, 320px) 1fr;
        min-height: 100vh;
        min-height: 100dvh;
        font-family: 'Host Grotesk', 'Plus Jakarta Sans', system-ui, sans-serif;
        color: var(--r2-ink);
        background: linear-gradient(160deg, #f3ead6, #f8f4e9 55%, #f2ece0);
      }

      .reg2-rail {
        position: sticky;
        top: 0;
        height: 100vh;
        height: 100dvh;
        padding: clamp(26px, 5vh, 48px) 30px;
        background: var(--r2-navy);
        color: var(--r2-cream);
        overflow: hidden;
      }

      .reg2-rail::after {
        content: "";
        position: absolute;
        left: -210px;
        bottom: -210px;
        width: 420px;
        height: 420px;
        border-radius: 50%;
        background: var(--r2-pink);
        opacity: .9;
      }

      .reg2-brand {
        position: relative;
        z-index: 1;
        font-weight: 700;
        letter-spacing: .14em;
        font-size: 15px;
        color: #fff;
      }

      .reg2-brand-row {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 10px;
      }

      .reg2-logo {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        object-fit: cover;
        flex: 0 0 auto;
      }

      .reg2-tate {
        position: absolute;
        right: 24px;
        top: 34px;
        writing-mode: vertical-rl;
        font-family: 'Shippori Mincho', serif;
        font-weight: 700;
        font-size: clamp(38px, 4.2vw, 54px);
        line-height: 1.15;
        letter-spacing: .06em;
        color: rgba(246, 240, 223, .2);
        pointer-events: none;
      }

      .reg2-steps {
        list-style: none;
        margin: clamp(30px, 7vh, 64px) 0 0;
        padding: 0;
        position: relative;
        z-index: 1;
        max-width: 170px;
      }

      .reg2-step {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 9px 0;
        font-size: 13px;
        font-weight: 500;
        color: rgba(246, 240, 223, .55);
        cursor: default;
        transition: color .3s ease;
      }

      .reg2-step::before {
        content: "";
        position: absolute;
        left: 13px;
        top: -18px;
        height: 26px;
        width: 1.5px;
        background: rgba(246, 240, 223, .18);
      }

      .reg2-step:first-child::before {
        display: none;
      }

      .reg2-step i {
        flex: none;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        font-style: normal;
        font-size: 12px;
        font-weight: 600;
        border: 1.5px solid rgba(246, 240, 223, .3);
        background: rgba(246, 240, 223, .08);
        transition: all .3s var(--r2-ease);
      }

      .reg2-step.is-active {
        color: #fff;
        font-weight: 600;
      }

      .reg2-step.is-active i {
        background: var(--r2-pink);
        border-color: var(--r2-pink);
        transform: scale(1.1);
      }

      .reg2-step.is-done {
        color: var(--r2-cream);
        cursor: pointer;
      }

      .reg2-step.is-done i {
        background: var(--r2-navy-soft);
        border-color: #5a6091;
      }

      .reg2-main {
        width: 100%;
        max-width: 880px;
        margin: 0 auto;
        padding: clamp(24px, 4vw, 54px) clamp(18px, 4vw, 48px) 64px;
      }

      .reg2-head {
        position: relative;
        margin-bottom: 26px;
      }

      .reg2-num {
        position: absolute;
        right: 0;
        top: -26px;
        font-family: 'Shippori Mincho', serif;
        font-weight: 700;
        font-size: clamp(72px, 9vw, 118px);
        line-height: 1;
        color: var(--r2-navy);
        opacity: .08;
        pointer-events: none;
      }

      .reg2-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .32em;
        text-transform: uppercase;
        color: var(--r2-pink);
      }

      .reg2-title {
        margin: 6px 0 8px;
        font-size: clamp(26px, 3.2vw, 38px);
        font-weight: 700;
        letter-spacing: .14em;
        line-height: 1.15;
        text-transform: uppercase;
        color: var(--r2-navy);
      }

      .reg2-desc {
        margin: 0;
        max-width: 54ch;
        font-size: 14px;
        color: var(--r2-mut);
      }

      .reg2-alert {
        margin: 0 0 18px;
        padding: 12px 16px;
        border-radius: 12px;
        background: #fbe3e5;
        color: #8a2032;
        font-size: 13px;
      }

      .reg2-alert p {
        margin: 4px 0;
      }

      .reg2-card {
        padding: clamp(18px, 3vw, 32px);
        border: 1px solid rgba(255, 255, 255, .9);
        border-radius: 24px;
        background: rgba(255, 255, 255, .74);
        box-shadow: 0 24px 60px -36px rgba(36, 38, 91, .45);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
      }

      .reg2-panel {
        display: none;
        grid-template-columns: 1fr 1fr;
        gap: 16px 18px;
      }

      .reg2-panel.is-active {
        display: grid;
        animation: reg2-up .45s var(--r2-ease) both;
      }

      @keyframes reg2-up {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: none; }
      }

      .reg2-field {
        display: flex;
        flex-direction: column;
        gap: 7px;
        font-size: 13px;
        font-weight: 600;
        color: var(--r2-navy);
      }

      .reg2-field.full,
      .reg2-group,
      .reg2-summary,
      .reg2-terms {
        grid-column: 1 / -1;
      }

      .reg2-field input,
      .reg2-field select,
      .reg2-field textarea {
        width: 100%;
        min-height: 44px;
        padding: 11px 13px;
        border: 1px solid var(--r2-line);
        border-radius: 10px;
        background: #fff;
        color: var(--r2-ink);
        font: inherit;
        font-weight: 500;
      }

      .reg2-field textarea {
        min-height: 92px;
        resize: vertical;
      }

      .reg2-field input:focus,
      .reg2-field select:focus,
      .reg2-field textarea:focus {
        outline: none;
        border-color: var(--r2-navy-soft);
        box-shadow: 0 0 0 3px rgba(63, 69, 116, .16);
      }

      .reg2-field [aria-invalid="true"] {
        border-color: var(--r2-pink-dark);
        background: #fff6f6;
      }

      .reg2-hint {
        font-size: 12px;
        font-weight: 500;
        color: var(--r2-mut);
      }

      .reg2-static {
        display: flex;
        align-items: center;
        min-height: 44px;
        padding: 11px 13px;
        border: 1px dashed var(--r2-line);
        border-radius: 10px;
        background: rgba(246, 240, 223, .5);
        color: var(--r2-mut);
        font-weight: 600;
        overflow-wrap: anywhere;
      }

      .reg2-group {
        padding: 14px;
        border: 1px solid var(--r2-line);
        border-radius: 16px;
        background: rgba(246, 240, 223, .35);
      }

      .reg2-group-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
      }

      .reg2-group-head b {
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .18em;
        text-transform: uppercase;
        color: var(--r2-navy);
      }

      .reg2-items {
        display: grid;
        gap: 10px;
      }

      .reg2-item {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px 14px;
        padding: 12px;
        border: 1px solid #f0e8d8;
        border-radius: 12px;
        background: #fff;
      }

      .reg2-item .full {
        grid-column: 1 / -1;
      }

      .reg2-add {
        padding: 7px 14px;
        border: 1px solid var(--r2-navy);
        border-radius: 999px;
        background: none;
        color: var(--r2-navy);
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
      }

      .reg2-add:hover {
        background: var(--r2-navy);
        color: #fff;
      }

      .reg2-remove {
        justify-self: start;
        padding: 4px 0;
        border: 0;
        background: none;
        color: var(--r2-pink);
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
      }

      .reg2-drop {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px;
        border: 1px dashed var(--r2-line);
        border-radius: 14px;
        background: #fff;
        cursor: pointer;
      }

      .reg2-drop b {
        flex: none;
        display: grid;
        place-items: center;
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: var(--r2-navy);
        color: #fff;
        font-size: 20px;
      }

      .reg2-drop span {
        font-size: 13px;
        font-weight: 500;
        color: var(--r2-mut);
      }

      .reg2-drop input {
        display: none;
      }

      .reg2-drop.is-invalid {
        border-color: var(--r2-pink-dark);
        background: #fff6f6;
      }

      .reg2-preview {
        display: none;
        width: 76px;
        height: 76px;
        border: 2px solid #fff;
        border-radius: 50%;
        object-fit: cover;
        box-shadow: 0 8px 20px -10px rgba(36, 38, 91, .5);
      }

      .reg2-summary {
        padding: 14px 16px;
        border: 1px solid var(--r2-line);
        border-radius: 14px;
        background: #fff;
      }

      .reg2-summary-photo {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 14px;
        padding-bottom: 14px;
        border-bottom: 1px solid var(--r2-line);
      }

      .reg2-summary-photo img {
        width: 64px;
        height: 64px;
        flex: none;
        border: 2px solid #fff;
        border-radius: 50%;
        object-fit: cover;
        box-shadow: 0 8px 20px -10px rgba(36, 38, 91, .55);
      }

      .reg2-summary-photo b {
        display: block;
        font-size: 11px;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--r2-mut);
      }

      .reg2-summary-photo strong {
        display: block;
        margin-top: 2px;
        font-size: 14px;
        color: var(--r2-ink);
        overflow-wrap: anywhere;
      }

      .reg2-summary-photo.is-empty img {
        display: none;
      }

      .reg2-summary dl {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px 18px;
        margin: 0;
      }

      .reg2-summary dt {
        font-size: 11px;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--r2-mut);
      }

      .reg2-summary dd {
        margin: 2px 0 0;
        font-weight: 700;
        color: var(--r2-ink);
        overflow-wrap: anywhere;
      }

      .reg2-terms {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 13px;
        font-weight: 500;
        color: var(--r2-mut);
      }

      .reg2-terms input {
        width: 18px;
        height: 18px;
        margin: 1px 0 0;
        accent-color: var(--r2-navy);
      }

      .reg2-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 22px;
        padding-top: 18px;
        border-top: 1px solid var(--r2-line);
      }

      .reg2-progress {
        flex: 1;
        font-size: 12px;
        font-style: normal;
        font-weight: 700;
        letter-spacing: .18em;
        text-align: center;
        text-transform: uppercase;
        white-space: nowrap;
        color: var(--r2-mut);
      }

      .reg2-btn {
        height: 48px;
        padding: 0 28px;
        border: 0;
        border-radius: 12px;
        background: var(--r2-navy);
        color: #fff;
        font-family: inherit;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        transition: transform .3s var(--r2-ease), box-shadow .3s ease;
      }

      .reg2-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px -14px var(--r2-navy);
      }

      .reg2-card .reg2-btn {
        width: auto;
      }

      .reg2-btn.is-submit {
        background: var(--r2-pink);
      }

      .reg2-btn.is-ghost {
        background: none;
        border: 1px solid var(--r2-line);
        color: var(--r2-ink);
      }

      .reg2-btn[hidden] {
        display: none;
      }

      .reg2-foot {
        margin-top: 22px;
        text-align: center;
        font-size: 14px;
        color: var(--r2-ink);
      }

      .reg2-foot a {
        margin-left: 8px;
        padding-bottom: 3px;
        border-bottom: 2px solid var(--r2-pink);
        color: var(--r2-pink);
        font-weight: 600;
        text-decoration: none;
      }

      @media (max-width: 860px) {
        .reg2 {
          display: block;
        }

        .reg2-rail {
          position: static;
          height: auto;
          padding: 20px 18px 16px;
        }

        .reg2-rail::after {
          display: none;
        }

        .reg2-tate {
          display: none;
        }

        .reg2-steps {
          display: flex;
          gap: 6px;
          max-width: none;
          margin-top: 14px;
        }

        .reg2-step {
          flex: 1;
          display: block;
          padding: 0;
        }

        .reg2-step::before {
          display: none;
        }

        .reg2-step i {
          display: block;
          width: 100%;
          height: 6px;
          border: 0;
          border-radius: 6px;
          font-size: 0;
          transform: none !important;
        }

        .reg2-step span {
          display: none;
        }

        .reg2-step.is-active {
          margin-bottom: 22px;
        }

        .reg2-step.is-active span {
          display: block;
          margin-top: 8px;
          font-size: 11px;
          white-space: nowrap;
        }

        .reg2-main {
          padding: 24px 16px 48px;
        }

        .reg2-panel,
        .reg2-item,
        .reg2-summary dl {
          grid-template-columns: 1fr;
        }

        .reg2-progress {
          display: none;
        }
      }

      @media (prefers-reduced-motion: reduce) {
        .reg2 *,
        .reg2 *::before,
        .reg2 *::after {
          animation: none !important;
          transition: none !important;
        }
      }
    </style>
  </x-slot:head>

  @php
    $draft = $draft ?? [];
    $old = fn (string $key, $default = null) => old($key, data_get($draft, $key, $default));

    $steps = [
      ['k' => '一', 'n' => 'Data diri'],
      ['k' => '二', 'n' => 'Profil'],
      ['k' => '三', 'n' => 'Latar belakang'],
      ['k' => '四', 'n' => 'Pendidikan'],
      ['k' => '五', 'n' => 'Keluarga & tujuan'],
      ['k' => '六', 'n' => 'Sertifikat & kerabat'],
      ['k' => '七', 'n' => 'Ringkasan'],
    ];

    $errorSteps = [
      1 => ['kode_ref', 'nama', 'email', 'password', 'kode', 'no_hp', 'alamat'],
      2 => ['gambar_profil', 'gender', 'tanggal_lahir', 'tinggi_badan', 'berat_badan'],
      3 => ['status_pernikahan', 'golongan_darah', 'agama', 'tangan_utama', 'pernah_ke_jepang', 'punya_paspor'],
      4 => ['pendidikan', 'pendidikan.*', 'pengalaman', 'pengalaman.*'],
      5 => ['struktur_keluarga', 'struktur_keluarga.*', 'tujuan_ke_jepang', 'tujuan_stlh_kembali', 'kelebihan', 'kekurangan', 'hobi'],
      6 => ['sertif_jlpt', 'punya_sim_a', 'sertif_lain', 'relasi_di_jepang', 'relasi_di_jepang.*', 'catatan_extra'],
    ];

    $initialStep = 1;

    foreach ($errorSteps as $stepNumber => $fields) {
        foreach ($fields as $field) {
            if ($errors->has($field)) {
                $initialStep = $stepNumber;

                break 2;
            }
        }
    }
  @endphp

  <div class="reg2" data-initial-step="{{ $initialStep }}">
    <aside class="reg2-rail">
      <div class="reg2-brand-row">
        @if(! empty($branding['logo_url']))
          <img class="reg2-logo" src="{{ $branding['logo_url'] }}" alt="">
        @endif
        <span class="reg2-brand">{{ mb_strtoupper($branding['app_name']) }}</span>
      </div>
      <span class="reg2-tate">新しい一歩</span>

      <ol class="reg2-steps">
        @foreach($steps as $index => $step)
          <li class="reg2-step {{ $index + 1 === $initialStep ? 'is-active' : '' }}" data-step="{{ $index + 1 }}">
            <i>{{ $step['k'] }}</i>
            <span>{{ $step['n'] }}</span>
          </li>
        @endforeach
      </ol>
    </aside>

    <main class="reg2-main">
      <header class="reg2-head">
        <div class="reg2-num" data-num>{{ $steps[$initialStep - 1]['k'] }}</div>
        <small class="reg2-eyebrow" data-count></small>
        <h1 class="reg2-title" data-title></h1>
        <p class="reg2-desc" data-desc></p>
      </header>

      @if($errors->any())
        <div class="reg2-alert" role="alert" data-alert data-error-step="{{ $initialStep }}">
          @foreach($errors->all() as $message)
            <p>{{ $message }}</p>
          @endforeach
        </div>
      @endif

      <form action="{{ url('register2') }}" method="post" enctype="multipart/form-data" class="reg2-card" data-form novalidate>
        @csrf
        <input type="hidden" name="email" value="{{ $old('email') }}">
        <input type="hidden" name="password" value="{{ session('password') }}">
        <input type="hidden" name="kode" value="{{ $old('kode') }}">

        <section class="reg2-panel" data-panel="1">
          <label class="reg2-field">
            <span>Kode Referral</span>
            <input type="text" name="kode_ref" value="{{ $old('kode_ref') }}" @error('kode_ref') aria-invalid="true" @enderror>
            <small class="reg2-hint">Opsional, isi jika mendaftar lewat referral.</small>
          </label>

          <label class="reg2-field">
            <span>Nama Lengkap</span>
            <input type="text" name="nama" value="{{ $old('nama') }}" placeholder="Sesuai KTP atau ijazah" required @error('nama') aria-invalid="true" @enderror>
          </label>

          <div class="reg2-field">
            <span>Email</span>
            <div class="reg2-static">{{ $old('email') }}</div>
          </div>

          <label class="reg2-field">
            <span>No. Handphone</span>
            <input type="text" name="no_hp" value="{{ $old('no_hp') }}" inputmode="tel" required @error('no_hp') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field full">
            <span>Alamat Lengkap</span>
            <textarea name="alamat" rows="3" required @error('alamat') aria-invalid="true" @enderror>{{ $old('alamat') }}</textarea>
          </label>
        </section>

        <section class="reg2-panel" data-panel="2">
          <div class="reg2-field full">
            <span>Foto Profil</span>
            <label class="reg2-drop">
              <b aria-hidden="true">+</b>
              <span>Unggah foto profil (JPG / PNG / WEBP)</span>
              <input type="file" name="gambar_profil" accept="image/png,image/jpeg,image/webp" required @error('gambar_profil') aria-invalid="true" @enderror data-photo>
            </label>
            <img src="" alt="Pratinjau foto profil" class="reg2-preview" data-preview>
          </div>

          <label class="reg2-field">
            <span>Jenis Kelamin</span>
            <select name="gender" required @error('gender') aria-invalid="true" @enderror>
              <option value="laki-laki" @selected($old('gender') !== 'perempuan')>Laki-laki</option>
              <option value="perempuan" @selected($old('gender') === 'perempuan')>Perempuan</option>
            </select>
          </label>

          <label class="reg2-field">
            <span>Tanggal Lahir</span>
            <input type="date" name="tanggal_lahir" value="{{ $old('tanggal_lahir') }}" required @error('tanggal_lahir') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Tinggi Badan (cm)</span>
            <input type="number" name="tinggi_badan" value="{{ $old('tinggi_badan') }}" inputmode="numeric" min="1" required @error('tinggi_badan') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Berat Badan (kg)</span>
            <input type="number" name="berat_badan" value="{{ $old('berat_badan') }}" inputmode="numeric" min="1" required @error('berat_badan') aria-invalid="true" @enderror>
          </label>
        </section>

        <section class="reg2-panel" data-panel="3">
          <label class="reg2-field">
            <span>Status Pernikahan</span>
            <input type="text" name="status_pernikahan" value="{{ $old('status_pernikahan') }}" placeholder="Belum menikah, Sudah menikah, Cerai" required @error('status_pernikahan') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Golongan Darah</span>
            <input type="text" name="golongan_darah" value="{{ $old('golongan_darah') }}" maxlength="2" placeholder="A / B / AB / O" required @error('golongan_darah') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Agama</span>
            <input type="text" name="agama" value="{{ $old('agama') }}" required @error('agama') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Tangan Ahli</span>
            <select name="tangan_utama" required @error('tangan_utama') aria-invalid="true" @enderror>
              <option value="kanan" @selected($old('tangan_utama', 'kanan') === 'kanan' || ! $old('tangan_utama'))>Kanan</option>
              <option value="kiri" @selected($old('tangan_utama') === 'kiri')>Kiri</option>
              <option value="keduanya" @selected($old('tangan_utama') === 'keduanya')>Keduanya</option>
            </select>
          </label>

          <label class="reg2-field">
            <span>Pernah ke Jepang</span>
            <select name="pernah_ke_jepang" required @error('pernah_ke_jepang') aria-invalid="true" @enderror>
              <option value="0" @selected((string) $old('pernah_ke_jepang', '0') === '0')>Belum pernah ke Jepang</option>
              <option value="1" @selected((string) $old('pernah_ke_jepang') === '1')>Pernah ke Jepang</option>
            </select>
          </label>

          <label class="reg2-field">
            <span>Punya Paspor</span>
            <select name="punya_paspor" required @error('punya_paspor') aria-invalid="true" @enderror>
              <option value="0" @selected((string) $old('punya_paspor', '0') === '0')>Belum punya paspor</option>
              <option value="1" @selected((string) $old('punya_paspor') === '1')>Sudah punya paspor</option>
            </select>
          </label>
        </section>

        <section class="reg2-panel" data-panel="4">
          <div class="reg2-group">
            <div class="reg2-group-head">
              <b>Pendidikan</b>
              <button type="button" class="reg2-add" data-add-edu>+ Tambah pendidikan</button>
            </div>
            <div class="reg2-items" data-edu-list>
              @forelse(($old('pendidikan') ?? []) as $i => $edu)
                <div class="reg2-item">
                  <label class="reg2-field">
                    <span>Tahun Lulus</span>
                    <input type="number" name="pendidikan[{{ $i }}][tahun]" value="{{ $edu['tahun'] ?? '' }}" inputmode="numeric" required>
                  </label>
                  <label class="reg2-field">
                    <span>Nama Sekolah</span>
                    <input type="text" name="pendidikan[{{ $i }}][nama_sekolah]" value="{{ $edu['nama_sekolah'] ?? '' }}" required>
                  </label>
                  <label class="reg2-field full">
                    <span>Jurusan</span>
                    <input type="text" name="pendidikan[{{ $i }}][jurusan]" value="{{ $edu['jurusan'] ?? '' }}" required>
                  </label>
                  <button type="button" class="reg2-remove" data-remove>Hapus</button>
                </div>
              @empty
                <div class="reg2-item">
                  <label class="reg2-field">
                    <span>Tahun Lulus</span>
                    <input type="number" name="pendidikan[0][tahun]" inputmode="numeric" required>
                  </label>
                  <label class="reg2-field">
                    <span>Nama Sekolah</span>
                    <input type="text" name="pendidikan[0][nama_sekolah]" required>
                  </label>
                  <label class="reg2-field full">
                    <span>Jurusan</span>
                    <input type="text" name="pendidikan[0][jurusan]" required>
                  </label>
                  <button type="button" class="reg2-remove" data-remove>Hapus</button>
                </div>
              @endforelse
            </div>
          </div>

          <div class="reg2-group">
            <div class="reg2-group-head">
              <b>Pengalaman</b>
              <button type="button" class="reg2-add" data-add-exp>+ Tambah pengalaman</button>
            </div>
            <div class="reg2-items" data-exp-list>
              @forelse(($old('pengalaman') ?? []) as $exp)
                <div class="reg2-item">
                  <label class="reg2-field full">
                    <span>Pengalaman Kerja / Magang</span>
                    <input type="text" name="pengalaman[]" value="{{ $exp }}">
                  </label>
                  <button type="button" class="reg2-remove" data-remove>Hapus</button>
                </div>
              @empty
                <div class="reg2-item">
                  <label class="reg2-field full">
                    <span>Pengalaman Kerja / Magang</span>
                    <input type="text" name="pengalaman[]">
                  </label>
                  <button type="button" class="reg2-remove" data-remove>Hapus</button>
                </div>
              @endforelse
            </div>
          </div>
        </section>

        <section class="reg2-panel" data-panel="5">
          <div class="reg2-group">
            <div class="reg2-group-head">
              <b>Susunan Keluarga</b>
              <button type="button" class="reg2-add" data-add-fam>+ Tambah keluarga</button>
            </div>
            <div class="reg2-items" data-fam-list>
              @forelse(($old('struktur_keluarga') ?? []) as $i => $fam)
                <div class="reg2-item">
                  <label class="reg2-field">
                    <span>Hubungan Keluarga</span>
                    <input type="text" name="struktur_keluarga[{{ $i }}][relasi]" value="{{ $fam['relasi'] ?? '' }}" required>
                  </label>
                  <label class="reg2-field">
                    <span>Nama Lengkap</span>
                    <input type="text" name="struktur_keluarga[{{ $i }}][nama]" value="{{ $fam['nama'] ?? '' }}" required>
                  </label>
                  <label class="reg2-field">
                    <span>Usia</span>
                    <input type="number" name="struktur_keluarga[{{ $i }}][umur]" value="{{ $fam['umur'] ?? '' }}" inputmode="numeric" required>
                  </label>
                  <label class="reg2-field">
                    <span>Pekerjaan</span>
                    <input type="text" name="struktur_keluarga[{{ $i }}][pekerjaan]" value="{{ $fam['pekerjaan'] ?? '' }}" required>
                  </label>
                  <label class="reg2-field full">
                    <span>Gaji (perkiraan per bulan)</span>
                    <input type="text" name="struktur_keluarga[{{ $i }}][gaji]" value="{{ $fam['gaji'] ?? '' }}" placeholder="Rp10.000.000" required>
                  </label>
                  <button type="button" class="reg2-remove" data-remove>Hapus</button>
                </div>
              @empty
                <div class="reg2-item">
                  <label class="reg2-field">
                    <span>Hubungan Keluarga</span>
                    <input type="text" name="struktur_keluarga[0][relasi]" required>
                  </label>
                  <label class="reg2-field">
                    <span>Nama Lengkap</span>
                    <input type="text" name="struktur_keluarga[0][nama]" required>
                  </label>
                  <label class="reg2-field">
                    <span>Usia</span>
                    <input type="number" name="struktur_keluarga[0][umur]" inputmode="numeric" required>
                  </label>
                  <label class="reg2-field">
                    <span>Pekerjaan</span>
                    <input type="text" name="struktur_keluarga[0][pekerjaan]" required>
                  </label>
                  <label class="reg2-field full">
                    <span>Gaji (perkiraan per bulan)</span>
                    <input type="text" name="struktur_keluarga[0][gaji]" placeholder="Rp10.000.000" required>
                  </label>
                  <button type="button" class="reg2-remove" data-remove>Hapus</button>
                </div>
              @endforelse
            </div>
          </div>

          <label class="reg2-field">
            <span>Tujuan ke Jepang</span>
            <input type="text" name="tujuan_ke_jepang" value="{{ $old('tujuan_ke_jepang') }}" required @error('tujuan_ke_jepang') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Setelah pulang dari Jepang</span>
            <input type="text" name="tujuan_stlh_kembali" value="{{ $old('tujuan_stlh_kembali') }}" placeholder="Rencana setelah pulang" required @error('tujuan_stlh_kembali') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Kelebihan</span>
            <input type="text" name="kelebihan" value="{{ $old('kelebihan') }}" required @error('kelebihan') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Kekurangan</span>
            <input type="text" name="kekurangan" value="{{ $old('kekurangan') }}" required @error('kekurangan') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field full">
            <span>Hobi</span>
            <input type="text" name="hobi" value="{{ $old('hobi') }}" required @error('hobi') aria-invalid="true" @enderror>
          </label>
        </section>

        <section class="reg2-panel" data-panel="6">
          <label class="reg2-field">
            <span>Sertifikat JLPT / Setara</span>
            <input type="text" name="sertif_jlpt" value="{{ $old('sertif_jlpt') }}" @error('sertif_jlpt') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>SIM A</span>
            <select name="punya_sim_a" required @error('punya_sim_a') aria-invalid="true" @enderror>
              <option value="0" @selected((string) $old('punya_sim_a', '0') === '0')>Belum punya SIM A</option>
              <option value="1" @selected((string) $old('punya_sim_a') === '1')>Sudah punya SIM A</option>
            </select>
          </label>

          <label class="reg2-field full">
            <span>Sertifikat Lainnya</span>
            <input type="text" name="sertif_lain" value="{{ $old('sertif_lain') }}" @error('sertif_lain') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Nama Kerabat / Kenalan di Jepang</span>
            <input type="text" name="relasi_di_jepang[nama]" value="{{ $old('relasi_di_jepang.nama') }}" @error('relasi_di_jepang.nama') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Hubungan</span>
            <input type="text" name="relasi_di_jepang[hubungan]" value="{{ $old('relasi_di_jepang.hubungan') }}" @error('relasi_di_jepang.hubungan') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Pekerjaan</span>
            <input type="text" name="relasi_di_jepang[pekerjaan]" value="{{ $old('relasi_di_jepang.pekerjaan') }}" @error('relasi_di_jepang.pekerjaan') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field">
            <span>Usia</span>
            <input type="number" name="relasi_di_jepang[usia]" value="{{ $old('relasi_di_jepang.usia') }}" inputmode="numeric" @error('relasi_di_jepang.usia') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field full">
            <span>Alamat Kerabat / Kenalan di Jepang</span>
            <input type="text" name="relasi_di_jepang[alamat]" value="{{ $old('relasi_di_jepang.alamat') }}" @error('relasi_di_jepang.alamat') aria-invalid="true" @enderror>
          </label>

          <label class="reg2-field full">
            <span>Catatan Tambahan</span>
            <textarea name="catatan_extra" rows="3" @error('catatan_extra') aria-invalid="true" @enderror>{{ $old('catatan_extra') }}</textarea>
          </label>
        </section>

        <section class="reg2-panel" data-panel="7">
          <div class="reg2-summary" data-summary></div>

          <label class="reg2-terms">
            <input type="checkbox" data-terms>
            <span>Saya menyatakan data yang saya isi benar dan menyetujui ketentuan LPK Mitsu-in.</span>
          </label>
        </section>

        <div class="reg2-bar">
          <button type="button" class="reg2-btn is-ghost" data-back hidden>Kembali</button>
          <em class="reg2-progress" data-progress></em>
          <button type="button" class="reg2-btn" data-next>Lanjut</button>
          <button type="submit" class="reg2-btn is-submit" data-submit hidden>Kirim Pendaftaran</button>
        </div>
      </form>

      <p class="reg2-foot">
        Sudah punya akun?
        <a href="{{ url('login') }}">Masuk</a>
      </p>
    </main>
  </div>

  <template id="reg2-edu-tpl">
    <div class="reg2-item">
      <label class="reg2-field">
        <span>Tahun Lulus</span>
        <input type="number" name="pendidikan[__I__][tahun]" inputmode="numeric" required>
      </label>
      <label class="reg2-field">
        <span>Nama Sekolah</span>
        <input type="text" name="pendidikan[__I__][nama_sekolah]" required>
      </label>
      <label class="reg2-field full">
        <span>Jurusan</span>
        <input type="text" name="pendidikan[__I__][jurusan]" required>
      </label>
      <button type="button" class="reg2-remove" data-remove>Hapus</button>
    </div>
  </template>

  <template id="reg2-exp-tpl">
    <div class="reg2-item">
      <label class="reg2-field full">
        <span>Pengalaman Kerja / Magang</span>
        <input type="text" name="pengalaman[]">
      </label>
      <button type="button" class="reg2-remove" data-remove>Hapus</button>
    </div>
  </template>

  <template id="reg2-fam-tpl">
    <div class="reg2-item">
      <label class="reg2-field">
        <span>Hubungan Keluarga</span>
        <input type="text" name="struktur_keluarga[__I__][relasi]" required>
      </label>
      <label class="reg2-field">
        <span>Nama Lengkap</span>
        <input type="text" name="struktur_keluarga[__I__][nama]" required>
      </label>
      <label class="reg2-field">
        <span>Usia</span>
        <input type="number" name="struktur_keluarga[__I__][umur]" inputmode="numeric" required>
      </label>
      <label class="reg2-field">
        <span>Pekerjaan</span>
        <input type="text" name="struktur_keluarga[__I__][pekerjaan]" required>
      </label>
      <label class="reg2-field full">
        <span>Gaji (perkiraan per bulan)</span>
        <input type="text" name="struktur_keluarga[__I__][gaji]" placeholder="Rp10.000.000" required>
      </label>
      <button type="button" class="reg2-remove" data-remove>Hapus</button>
    </div>
  </template>

  <script>
    (function () {
      'use strict';

      var root = document.querySelector('.reg2');

      if (!root) {
        return;
      }

      var meta = [
        { n: 'Data diri', d: 'Mulai dengan identitas dasarmu.' },
        { n: 'Profil', d: 'Foto dan data fisik untuk melengkapi profilmu.' },
        { n: 'Latar belakang', d: 'Kondisi dan latar belakang pribadi.' },
        { n: 'Pendidikan', d: 'Riwayat sekolah dan pengalaman kerja atau magang.' },
        { n: 'Keluarga & tujuan', d: 'Susunan keluarga dan rencanamu ke Jepang.' },
        { n: 'Sertifikat & kerabat', d: 'Sertifikat yang dimiliki dan kenalan di Jepang.' },
        { n: 'Ringkasan', d: 'Periksa kembali datamu sebelum mengirim.' }
      ];

      var form = root.querySelector('[data-form]');
      var panels = Array.prototype.slice.call(root.querySelectorAll('.reg2-panel'));
      var steps = Array.prototype.slice.call(root.querySelectorAll('.reg2-step'));
      var numEl = root.querySelector('[data-num]');
      var countEl = root.querySelector('[data-count]');
      var titleEl = root.querySelector('[data-title]');
      var descEl = root.querySelector('[data-desc]');
      var backBtn = root.querySelector('[data-back]');
      var nextBtn = root.querySelector('[data-next]');
      var submitBtn = root.querySelector('[data-submit]');
      var progressEl = root.querySelector('[data-progress]');
      var summaryEl = root.querySelector('[data-summary]');
      var termsEl = root.querySelector('[data-terms]');
      var alertEl = root.querySelector('[data-alert]');
      var errorStep = alertEl ? parseInt(alertEl.getAttribute('data-error-step'), 10) : null;

      var initial = parseInt(root.getAttribute('data-initial-step'), 10);
      var current = isNaN(initial) ? 1 : Math.min(Math.max(initial, 1), panels.length);
      var maxVisited = current;

      function show(step) {
        current = step;
        maxVisited = Math.max(maxVisited, step);

        panels.forEach(function (panel, index) {
          panel.classList.toggle('is-active', index + 1 === step);
        });

        steps.forEach(function (item, index) {
          var number = index + 1;
          item.classList.toggle('is-active', number === step);
          item.classList.toggle('is-done', number !== step && number <= maxVisited);
        });

        var data = meta[step - 1] || meta[0];
        numEl.textContent = ['一', '二', '三', '四', '五', '六', '七'][step - 1] || '';
        countEl.textContent = 'Langkah ' + step + ' dari ' + panels.length;
        titleEl.textContent = data.n;
        descEl.textContent = data.d;
        progressEl.textContent = step + ' / ' + panels.length;
        backBtn.hidden = step === 1;
        nextBtn.hidden = step === panels.length;
        submitBtn.hidden = step !== panels.length;

        if (alertEl) {
          alertEl.hidden = step !== errorStep;
        }

        if (step === panels.length) {
          buildSummary();
        }

        root.scrollIntoView({ block: 'start', behavior: 'smooth' });
      }

      function fieldLabel(input) {
        var label = input.closest('.reg2-field, .reg2-drop');

        if (!label) {
          return input.name || 'Isian';
        }

        var span = label.querySelector('span');

        return span ? span.textContent.trim() : (input.name || 'Isian');
      }

      function firstInvalid(panel) {
        var fields = panel.querySelectorAll('input, select, textarea');

        for (var i = 0; i < fields.length; i++) {
          if (!fields[i].checkValidity()) {
            return fields[i];
          }
        }

        return null;
      }

      function reportInvalid(input) {
        if (input.type === 'file') {
          var drop = input.closest('.reg2-drop');

          if (drop) {
            drop.classList.add('is-invalid');
            drop.scrollIntoView({ block: 'center', behavior: 'smooth' });
          }

          return;
        }

        input.reportValidity();
      }

      nextBtn.addEventListener('click', function () {
        var invalid = firstInvalid(panels[current - 1]);

        if (invalid) {
          reportInvalid(invalid);

          return;
        }

        show(current + 1);
      });

      backBtn.addEventListener('click', function () {
        if (current > 1) {
          show(current - 1);
        }
      });

      steps.forEach(function (item, index) {
        item.addEventListener('click', function () {
          var number = index + 1;

          if (number !== current && number <= maxVisited) {
            show(number);
          }
        });
      });

      form.addEventListener('submit', function (event) {
        for (var i = 0; i < panels.length; i++) {
          var invalid = firstInvalid(panels[i]);

          if (invalid) {
            event.preventDefault();
            show(i + 1);
            window.setTimeout(function () {
              reportInvalid(invalid);
            }, 60);

            return;
          }
        }
      });

      var photoInput = root.querySelector('[data-photo]');
      var preview = root.querySelector('[data-preview]');

      if (photoInput && preview) {
        photoInput.addEventListener('change', function () {
          var file = photoInput.files && photoInput.files[0];
          var drop = photoInput.closest('.reg2-drop');

          if (drop) {
            drop.classList.remove('is-invalid');
          }

          if (!file) {
            return;
          }

          var reader = new FileReader();
          reader.onload = function () {
            preview.src = reader.result;
            preview.style.display = 'block';
          };
          reader.readAsDataURL(file);
        });
      }

      function rows(list) {
        return Array.prototype.slice.call(list.children);
      }

      function renumber(list, patternStr) {
        rows(list).forEach(function (row, index) {
          row.querySelectorAll('[name]').forEach(function (input) {
            var pattern = new RegExp('^' + patternStr + '\\[\\d+\\]');
            input.name = input.name.replace(pattern, patternStr + '[' + index + ']');
          });
        });
      }

      function bindRemove(list, patternStr) {
        list.addEventListener('click', function (event) {
          var button = event.target.closest('[data-remove]');

          if (!button || rows(list).length <= 1) {
            return;
          }

          button.closest('.reg2-item').remove();

          if (patternStr) {
            renumber(list, patternStr);
          }
        });
      }

      function addRow(list, templateId, patternStr) {
        var template = document.getElementById(templateId);
        var node = template.content.firstElementChild.cloneNode(true);
        var index = rows(list).length;

        node.querySelectorAll('[name]').forEach(function (input) {
          input.name = input.name.replace('__I__', index);
        });

        list.appendChild(node);
      }

      var eduList = root.querySelector('[data-edu-list]');
      var expList = root.querySelector('[data-exp-list]');
      var famList = root.querySelector('[data-fam-list]');

      if (eduList) {
        bindRemove(eduList, 'pendidikan');
        root.querySelector('[data-add-edu]').addEventListener('click', function () {
          addRow(eduList, 'reg2-edu-tpl', 'pendidikan');
        });
      }

      if (expList) {
        bindRemove(expList, null);
        root.querySelector('[data-add-exp]').addEventListener('click', function () {
          addRow(expList, 'reg2-exp-tpl', null);
        });
      }

      if (famList) {
        bindRemove(famList, 'struktur_keluarga');
        root.querySelector('[data-add-fam]').addEventListener('click', function () {
          addRow(famList, 'reg2-fam-tpl', 'struktur_keluarga');
        });
      }

      function value(name) {
        var field = form.elements.namedItem(name);

        if (!field) {
          return '';
        }

        if (field.type === 'file') {
          return field.files && field.files[0] ? field.files[0].name : '—';
        }

        return (field.value || '').trim();
      }

      function escapeHtml(text) {
        return String(text).replace(/[&<>"']/g, function (char) {
          return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
      }

      function buildSummary() {
        var items = [
          ['Nama', value('nama')],
          ['Email', value('email')],
          ['No. HP', value('no_hp')],
          ['Kode referral', value('kode_ref') || '—'],
          ['Gender', value('gender')],
          ['Tanggal lahir', value('tanggal_lahir')],
          ['Tinggi / berat', value('tinggi_badan') + ' cm / ' + value('berat_badan') + ' kg'],
          ['Pendidikan', rows(eduList).length + ' data'],
          ['Keluarga', rows(famList).length + ' data'],
          ['Tujuan', value('tujuan_ke_jepang')]
        ];

        var photoSrc = preview && preview.getAttribute('src') ? preview.getAttribute('src') : '';
        var photoName = value('gambar_profil');

        summaryEl.innerHTML =
          '<div class="reg2-summary-photo' + (photoSrc ? '' : ' is-empty') + '">' +
            '<img src="' + escapeHtml(photoSrc) + '" alt="Pratinjau foto profil">' +
            '<div><b>Foto profil</b><strong>' + escapeHtml(photoName || 'Belum dipilih') + '</strong></div>' +
          '</div>' +
          '<dl>' + items.map(function (item) {
            return '<div><dt>' + escapeHtml(item[0]) + '</dt><dd>' + escapeHtml(item[1] || '—') + '</dd></div>';
          }).join('') + '</dl>';
      }

      if (termsEl) {
        termsEl.addEventListener('change', function () {
          submitBtn.disabled = !termsEl.checked;
        });
        submitBtn.disabled = !termsEl.checked;
      }

      show(current);
    })();
  </script>
</x-base>
