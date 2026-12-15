# Mitsu-in

Aplikasi web LPK Mitsu Gakuen Banyuputih: pendaftaran siswa, verifikasi pembayaran, presensi, referral, dan modul akademik (nilai, kedisiplinan, fisik lari, JFT/job, rapor).

Dokumentasi fitur lengkap ada di [`DOKUMENTASI.md`](DOKUMENTASI.md).

Stack: **PHP ^8.3 · Laravel 13 · MySQL/SQLite · Vite**.

## Persyaratan

- PHP ^8.3 dengan ekstensi: `mbstring`, `pdo` (+ driver DB), `gd`, `zip`, `intl`, `fileinfo`.
- [Composer](https://getcomposer.org/).
- Node.js + npm (hanya bila mengubah aset front-end).

## Menjalankan

```bash
composer setup-dev   # install, salin .env, key, migrate:fresh --seed
php artisan serve    # http://127.0.0.1:8000
```

`composer setup-dev` memakai SQLite secara default. Untuk MySQL, isi `DB_*` di `.env` lalu jalankan migrasi ulang:

```bash
php artisan migrate:fresh --seed
```

Perintah lain:

```bash
composer dev    # serve + queue + log (pail) + vite sekaligus
composer test   # jalankan test suite
```

## Konfigurasi `.env` penting

| Kunci | Nilai | Kenapa |
|---|---|---|
| `APP_LOCALE` | `id` | Nama bulan/hari berbahasa Indonesia. |
| `FILESYSTEM_DISK` | `public` | Upload (foto profil, dokumen presensi, bukti bayar, logo) disimpan di `public/storage` dan dilayani dari `/storage`. Jangan diubah. |
| `APP_URL` | sesuai domain | Dipakai saat membuat URL berkas. |

Catatan: tidak perlu `php artisan storage:link` — disk `public` berakar langsung di `public/storage`.

## Peran pengguna

| Peran | Kode | Ringkasan |
|---|---|---|
| Admin | `admn` | Mengelola akun, referral, dan seluruh modul akademik. |
| Siswa | `stdn` | Presensi (scan QR / ajukan izin-sakit), lihat rapor, edit profil. |
| Referrer | `refl` | Melihat kode referral dan pengguna yang memakainya. |
| Sensei | `sensei` | Panel akademik (mengajar/nilai) tanpa hak kelola akun. |

Status akun: `pending` (menunggu verifikasi admin) dan `accepted` (aktif).

## Fitur utama

- **Akun** — login + remember me, daftar dua tahap, verifikasi pembayaran, ganti password, edit profil.
- **Presensi** — scan QR, pengajuan izin/sakit/darurat + dokumen, alpha otomatis (opsional, default nonaktif), persentase kehadiran, rekap harian & bulanan.
- **Referral** — kode referrer dan daftar pengguna kode tersebut.
- **Akademik** — kelas & siswa, periode penilaian, kedisiplinan, fisik lari, capaian JFT & job, rapor, dasbor analitik.
- **Hari libur** — sinkron otomatis dari `tanggalmerah.upset.dev`, dipakai menghitung hari kerja.
- **Backup** — ekspor/impor data akademik.

> Modul ujian online dan grup **sudah dipensiunkan**.

## Test & format

```bash
php artisan test          # suite (butuh DB test; lihat phpunit.xml)
vendor/bin/pint --dirty   # rapikan gaya kode yang berubah
```

## Merge dengan Sispensi

Repo ini menggabungkan [starvann/sispensi-lpk-mitsugakuen](https://github.com/starvann/sispensi-lpk-mitsugakuen). Rekap presensi bulanan bersumber dari `student_attendances` (harian mitsu-in), sedangkan `presences` tetap menjadi log sisi siswa. Detail pemetaan ada di [`DOKUMENTASI.md`](DOKUMENTASI.md).
