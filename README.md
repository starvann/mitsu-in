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

Opsional untuk akun sensei hasil seeder: `SENSEI_EMAIL`, `SENSEI_PASSWORD`, `SENSEI_NAME`, `SENSEI_PHONE`.

Catatan: tidak perlu `php artisan storage:link` — disk `public` berakar langsung di `public/storage`.

## Peran pengguna

Setiap akun memiliki satu peran. Admin lama dengan kode `admn` dimigrasikan menjadi `superadmin`.

| Peran | Kode | Ringkasan |
|---|---|---|
| Superadmin | `superadmin` | Mengelola akun lewat **Tambah Akun** (non-siswa) dan **Buat Akun** di detail siswa, menetapkan referrer siswa, branding, branch, backup/restore, serta seluruh fitur |
| Admin Akademik | `admin_akademik` | Mengelola modul akademik kecuali status/tanggal lolos job; ekspor backup tanpa restore |
| Admin Marketing | `admin_marketing` | Mengelola profil/data siswa, dokumen siswa, dan verifikasi pembayaran awal sesuai pengaturan global; dapat melihat siswa pending |
| Admin Finance | `admin_finance` | Mengatur nominal paket & pembayaran awal global, mencatat semua jenis pembayaran siswa, nominal pelunasan tahap 2, dan indikator fee referrer tahap 1/2; filter siswa dengan/tanpa referrer |
| Admin Jobplacement | `admin_jobplacement` | Mengubah status dan tanggal lolos job siswa |
| Sensei | `sensei` | Panel akademik (mengajar/nilai) tanpa hak kelola akun/pembayaran/referral |
| Siswa | `stdn` | Presensi (scan QR / ajukan izin-sakit), lihat rapor, edit profil |
| Referrer | `refl` | Melihat kode referral dan siswa aktif yang memakainya |

Status akun: `pending` (Proses Daftar Ulang, akses terbatas ke halaman pembayaran) dan `accepted` (aktif).

- Pendaftaran publik `stdn` otomatis membuat akun, biodata, dan data siswa; data siswa disembunyikan dari daftar/tampilan sampai pembayaran awal diverifikasi Admin Marketing.
- Akun Referrer dan akun yang dibuat Superadmin langsung `accepted`.
- Data pembayaran, pelunasan, fee referrer, arsip, dan referrer disimpan pada `students`.
- Nominal paket pendaftaran dan pembayaran awal adalah pengaturan global (default Rp4.000.000 dan Rp500.000), dapat diubah Admin Finance/Superadmin. Siswa yang sudah lunas tetap lunas saat nominal naik (`package_settled_total`).

## Fitur utama

- **Akun** — login + remember me, daftar dua tahap, verifikasi pembayaran awal (default Rp500.000 dari paket Rp4.000.000), pelunasan tahap 2, ganti password, edit profil, dan pembuatan akun oleh Superadmin.
- **Pembayaran** — pengaturan global nominal paket/pembayaran awal, pencatatan manual semua jenis pembayaran oleh Admin Finance, pelunasan tahap 2 setelah lolos job, indikator fee referrer, filter siswa dengan/tanpa referrer, dan arsip otomatis.
- **Presensi** — scan QR, pengajuan izin/sakit/darurat + dokumen, alpha otomatis (opsional, default nonaktif), persentase kehadiran, rekap harian & bulanan.
- **Referral** — kode referrer, kategori perorangan/sekolah, relasi pada data siswa, dan dashboard dua card dengan tab aktif/arsip.
- **Akademik** — kelas & siswa, periode penilaian, kedisiplinan, fisik lari, capaian JFT & job, rapor, dasbor analitik.
- **Hari libur** — sinkron otomatis dari `tanggalmerah.upset.dev`, dipakai menghitung hari kerja.
- **Backup** — ekspor/impor data akademik.

> Modul ujian online dan grup **sudah dipensiunkan**.

## Akun bawaan hasil seeding

Seeder membuat satu akun `accepted` per role dengan `updateOrCreate`:

| Role | Email | Password |
|---|---|---|
| Superadmin | `mimin@mitsu-in.com` | `${N1-Ustim?}` |
| Admin Akademik | `akademik@mitsu-in.local` | `Akademik123!` |
| Admin Marketing | `marketing@mitsu-in.local` | `Marketing123!` |
| Admin Finance | `finance@mitsu-in.local` | `Finance123!` |
| Admin Jobplacement | `jobplacement@mitsu-in.local` | `Jobplacement123!` |
| Siswa | `siswa@mitsu-in.local` | `Siswa123!` |
| Referrer | `referrer@mitsu-in.local` | `Referrer123!` |
| Sensei | `sensei@mitsu-in.local` | `Sensei123!` |

> ⚠️ Segera ganti password bawaan setelah pertama kali masuk. Jangan gunakan akun contoh ini di produksi.

## Test & format

```bash
php artisan test          # suite (butuh DB test; lihat phpunit.xml)
vendor/bin/pint --dirty   # rapikan gaya kode yang berubah
npm run build             # build aset front-end
```

## Merge dengan Sispensi

Repo ini menggabungkan [starvann/sispensi-lpk-mitsugakuen](https://github.com/starvann/sispensi-lpk-mitsugakuen). Rekap presensi bulanan bersumber dari `student_attendances` (harian mitsu-in), sedangkan `presences` tetap menjadi log sisi siswa. Detail pemetaan ada di [`DOKUMENTASI.md`](DOKUMENTASI.md).
