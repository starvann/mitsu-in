<x-base title="Menunggu Pembayaran" body-class="payment-proof-page" no-main>
  <x-slot:head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@300;400;500;600;700&family=Shippori+Mincho:wght@500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/payment-ui.css'])
  </x-slot:head>

  @php
    $proof = $user->paymentProof;
  @endphp

  <div class="wrap">
    <a class="lk out r" id="logout" href="{{ url('logout') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Keluar
    </a>

    <main class="sheet r">
      <div class="rail"><span class="vt">お支払い</span><span class="sun"></span></div>
      <div class="cnt">
        <div class="head r"><h1>Detail Pembayaran</h1></div>

        <section class="sec r">
          <div><span class="k">一</span><span class="t">Nominal Pendaftaran Awal</span></div>
          <div class="amt"><small>Rp</small><span id="amt">{{ number_format($registrationFee, 0, ',', '.') }}</span></div>
        </section>

        <section class="sec r">
          <div><span class="k">二</span><span class="t">Transfer</span></div>
          <div class="tr">
            <div>
              <div class="ln">
                <i>BCA</i><b>123456789</b>
                <button class="cp" data-c="123456789" type="button">Salin</button>
                <small>a/n PT MITSU INDOJAYA</small>
              </div>
              <div class="ln">
                <i>QRIS</i><b class="s">LPK MITS GAKUEN</b>
                <small>Pindai kode QR di samping</small>
              </div>
            </div>
            <button class="qr" id="qr" type="button" aria-label="Perbesar QRIS">
              <img src="{{ url('assets/img/qris.jpeg') }}" alt="QRIS LPK MITS Gakuen">
            </button>
          </div>
        </section>

        <section class="sec r">
          <div><span class="k">三</span><span class="t">Bukti</span></div>
          <div>
            <div @class(['pill', 'ok' => (bool) $proof]) id="pill">
              {{ $proof ? 'Menunggu Konfirmasi Admin' : 'Menunggu Bukti Pembayaran' }}
            </div>
            <form action="{{ url('pending') }}" id="proofForm" method="post" enctype="multipart/form-data" novalidate>
              @csrf
              <span class="fl">Bukti Pembayaran (gambar)</span>
              <div class="up">
                <label @class(['dz', 'has' => (bool) $proof, 'err' => $errors->has('file')]) id="dz">
                  <i>↑</i>
                  <span id="fn">
                    @if($proof)
                      <b>Bukti terkirim</b><small>Klik untuk mengganti</small>
                    @else
                      <b>Pilih</b> file atau tarik ke sini<small>JPG, PNG, WEBP · maks. 2 MB</small>
                    @endif
                  </span>
                  <img id="th" alt="" @if($proof) src="{{ $proof->file_url }}" @endif>
                  <input type="file" name="file" id="fi" accept="image/png,image/jpeg,image/webp">
                </label>
                <button class="btn" id="go" type="submit">Update</button>
              </div>
              <p class="note">Pembayaran awal Rp{{ number_format($registrationFee, 0, ',', '.') }} merupakan bagian dari total paket Rp{{ number_format($packageTotal, 0, ',', '.') }}. Setelah mengirim bukti pembayaran, statusmu akan otomatis menjadi: <b>Menunggu Konfirmasi Admin</b>.</p>
            </form>
          </div>
        </section>
      </div>
    </main>

    <div class="ft r">
      <a class="lk rf" id="rf" href="{{ url('pending') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M20 12a8 8 0 1 1-2.3-5.6M20 4v5h-5"/></svg>Refresh
      </a>
    </div>
  </div>

  <div class="lb" id="lb"><img alt="QRIS"></div>
  <div class="toast" id="tt"></div>

  <script>
    (() => {
      const $ = (s) => document.querySelector(s);
      const $$ = (s) => Array.from(document.querySelectorAll(s));
      let toastTimer;
      const toast = (message) => {
        const el = $('#tt');
        el.textContent = message;
        el.classList.add('on');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.remove('on'), 2400);
      };

      $$('.r').forEach((el, i) => el.style.setProperty('--i', i));

      const flash = @js(session('info') ?? $errors->first('file'));
      if (flash) {
        toast(flash);
      }

      const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (!reducedMotion) {
        const start = performance.now();
        const amount = $('#amt');
        const tick = (now) => {
          const progress = Math.min((now - start) / 1500, 1);
          const eased = 1 - Math.pow(1 - progress, 4);
          amount.textContent = Math.round(@js($registrationFee) * eased).toLocaleString('id-ID');
          if (progress < 1) {
            requestAnimationFrame(tick);
          }
        };
        requestAnimationFrame(tick);
      }

      $$('[data-c]').forEach((button) => {
        button.addEventListener('click', () => {
          try {
            navigator.clipboard.writeText(button.dataset.c).catch(() => {});
          } catch (e) {}
          button.textContent = 'Tersalin ✓';
          toast('Nomor rekening disalin');
          setTimeout(() => {
            button.textContent = 'Salin';
          }, 1800);
        });
      });

      const lightbox = $('#lb');
      $('#qr').addEventListener('click', () => {
        lightbox.querySelector('img').src = $('#qr img').src;
        lightbox.classList.add('on');
      });
      lightbox.addEventListener('click', () => lightbox.classList.remove('on'));

      const dz = $('#dz');
      const fileInput = $('#fi');
      const fileName = $('#fn');
      const thumb = $('#th');
      const MAX_BYTES = 2 * 1048576;
      const allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];

      const pick = (file) => {
        if (!file) {
          return;
        }
        if (!allowedTypes.includes(file.type)) {
          fileInput.value = '';
          toast('File harus berupa gambar JPG, PNG, atau WEBP');
          return;
        }
        if (file.size > MAX_BYTES) {
          fileInput.value = '';
          toast('Ukuran maksimal 2 MB');
          return;
        }
        dz.classList.remove('err');
        dz.classList.add('has');
        fileName.innerHTML = '<b></b><small>Klik untuk mengganti</small>';
        fileName.querySelector('b').textContent = file.name;
        thumb.src = URL.createObjectURL(file);
      };

      fileInput.addEventListener('change', () => pick(fileInput.files[0]));

      ['dragover', 'dragenter'].forEach((name) => dz.addEventListener(name, (e) => {
        e.preventDefault();
        dz.classList.add('drag');
      }));
      ['dragleave', 'drop'].forEach((name) => dz.addEventListener(name, (e) => {
        e.preventDefault();
        dz.classList.remove('drag');
      }));
      dz.addEventListener('drop', (e) => {
        const file = e.dataTransfer?.files?.[0];
        if (!file) {
          return;
        }
        if (!allowedTypes.includes(file.type)) {
          toast('File harus berupa gambar JPG, PNG, atau WEBP');
          return;
        }
        try {
          const transfer = new DataTransfer();
          transfer.items.add(file);
          fileInput.files = transfer.files;
        } catch (err) {
          toast('File tidak dapat dipilih, klik untuk memilih dari perangkat');
          return;
        }
        pick(file);
      });

      const form = $('#proofForm');
      const submitButton = $('#go');
      form.addEventListener('submit', (e) => {
        if (!fileInput.files.length) {
          e.preventDefault();
          dz.classList.add('err');
          toast('Pilih gambar bukti dulu');
          setTimeout(() => dz.classList.remove('err'), 600);
          return;
        }
        submitButton.disabled = true;
        submitButton.textContent = 'Mengunggah…';
      });

      const refresh = $('#rf');
      refresh.addEventListener('click', (e) => {
        e.preventDefault();
        refresh.classList.add('sp');
        setTimeout(() => {
          window.location.href = refresh.href;
        }, 450);
      });
    })();
  </script>
</x-base>
