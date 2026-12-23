# Dokumentasi Aplikasi Mitsu-in

**Mitsu-in** adalah aplikasi web pengelolaan pembinaan calon peserta program ke Jepang — mulai dari pendaftaran dan biodata calon peserta, verifikasi pembayaran, presensi harian, sampai penilaian akademik dan rapor. Semua berjalan dari satu tempat, bisa diakses lewat browser HP maupun laptop.

Dokumen ini menjelaskan apa saja isi aplikasi, bagaimana setiap fitur bekerja, dan alur lengkapnya dari sudut pandang pengguna. Ditulis dengan bahasa yang mudah dibaca, sehingga bisa dipakai sebagai pegangan bersama untuk tim, pengguna baru, maupun developer yang baru bergabung.

---

## Daftar Isi

1. [Overview Aplikasi](#1-overview-aplikasi)
2. [Konsep Inti yang Perlu Diketahui Dulu](#2-konsep-inti-yang-perlu-diketahui-dulu)
3. [Detail Fitur](#3-detail-fitur)
   - [3.1 Splash, Onboarding, dan Halaman Masuk](#31-splash-onboarding-dan-halaman-masuk)
   - [3.2 Pendaftaran (Dua Tahap)](#32-pendaftaran-dua-tahap)
   - [3.3 Verifikasi Pembayaran](#33-verifikasi-pembayaran)
   - [3.4 Sistem Presensi](#34-sistem-presensi)
   - [3.5 Sistem Referral](#35-sistem-referral)
   - [3.6 Profil dan Keamanan Akun](#36-profil-dan-keamanan-akun)
   - [3.7 Modul Akademik](#37-modul-akademik)
4. [Alur Lengkap](#4-alur-lengkap)
5. [Data yang Disimpan Aplikasi](#5-data-yang-disimpan-aplikasi)
6. [Menjalankan Aplikasi](#6-menjalankan-aplikasi)
7. [Batasan dan Catatan Penting](#7-batasan-dan-catan-penting)

---

## 1. Overview Aplikasi

### Untuk apa aplikasi ini

Lembaga yang mengurus pendaftaran dan pembekalan calon peserta ke Jepang membutuhkan tempat terpusat untuk tiga hal yang biasanya berantakan: **administrasi peserta**, **presensi harian**, dan **penilaian akademik**. Mitsu-in menjawab ketiganya dalam satu aplikasi:

- **Administrasi peserta** — pendaftaran berikut biodata lengkap, verifikasi pembayaran, dan sistem referral.
- **Presensi harian** — absen lewat pemindaian QR, pengajuan izin/sakit dengan bukti, sampai penandaan alpha otomatis.
- **Penilaian** — nilai Ujikom, Shiken, Kanji, dan Kotoba yang direkap otomatis menjadi rapor.

### Teknologi yang dipakai

Aplikasi ini dibangun dengan **Laravel 13 (PHP 8.3+)** dan tampilan dirender langsung dari server (*server-side rendering*) memakai template Blade. Datanya disimpan di **MySQL/MariaDB**. Tampilan memakai CSS kustom, sementara interaksi seperti pencarian dan penyimpanan nilai dibantu JavaScript biasa tanpa library berat.

Konsekuensinya: setiap kali pengguna berpindah halaman, server merender ulang tampilan. Hal ini membuat aplikasi sederhana dan mudah dijalankan, namun sebagian besar interaksi (misalnya menyimpan jawaban) berjalan sebagai permintaan kecil ke server.

### Peran pengguna

Setiap akun punya satu peran, dan peran inilah yang menentukan menu serta halaman mana yang boleh dibuka.

| Peran | Kode | Apa yang bisa dilakukan |
|---|---|---|
| **Superadmin** | `superadmin` | Mengelola akun (termasuk membuat akun dari detail siswa dan Tambah Akun non-siswa), menetapkan referrer siswa, pengaturan akademik, branding, branch, dan restore backup; dapat mengakses seluruh fitur |
| **Admin Akademik** | `admin_akademik` | Mengelola modul akademik kecuali status/tanggal lolos job; dapat mengekspor backup tanpa restore |
| **Admin Marketing** | `admin_marketing` | Mengelola profil/data akun siswa, dokumen siswa, verifikasi pembayaran awal Rp500.000, dan melihat siswa pending |
| **Admin Finance** | `admin_finance` | Menginput semua jenis pembayaran siswa, mengatur nominal pelunasan tahap 2, dan indikator fee referrer tahap 1/2 |
| **Admin Jobplacement** | `admin_jobplacement` | Mengubah status dan tanggal lolos job siswa |
| **Sensei** | `sensei` | Staf pengajar: mengelola kelas, siswa, nilai, kehadiran, kedisiplinan, lari, JFT/job, dan rapor; tidak boleh membuka akun/pembayaran/referral |
| **Siswa** | `stdn` | Mengisi biodata, presensi harian, mengajukan izin/sakit, melihat nilai sendiri, login lewat akun yang tertaut ke data siswa, dan membuka rapor sendiri |
| **Referrer** | `refl` | Mendapatkan kode referral, membagikannya, dan memantau siswa aktif yang mendaftar memakai kode tersebut |

### Dua status akun

Di samping peran, setiap akun punya status: **`pending`** atau **`accepted`**. Status ini berfungsi sebagai tiket masuk.

- **`pending`** — artinya "Proses Daftar Ulang". Akun siswa sudah terdaftar, tetapi belum bisa memakai aplikasi. Pengguna diarahkan ke halaman pembayaran, dan data siswanya disembunyikan dari daftar/tampilan siswa sampai diverifikasi.
- **`accepted`** — artinya "Terdaftar". Akun sudah diverifikasi dan seluruh fitur bisa dipakai.

Pengecualian: akun **Referrer** dan akun yang dibuat **Superadmin** langsung berstatus `accepted`. Admin **Marketing** tetap dapat mengakses siswa berstatus `pending` untuk verifikasi pembayaran Rp500.000 dan pengelolaan dokumen.

### Peta halaman utama

| Alamat | Halaman | Siapa yang boleh |
|---|---|---|
| `/` | Splash (logo, otomatis pindah setelah 2 detik) | Semua |
| `/onboarding` | Halaman pembuka dengan ajakan masuk | Semua |
| `/login` | Formulir masuk | Belum login |
| `/register`, `/register2` | Pendaftaran tahap 1 dan tahap 2 | Belum login |
| `/dashboard` | Dashboard (isinya berbeda tiap peran) | Sudah login, sudah `accepted` |
| `/pending` | Halaman unggah bukti pembayaran | Sudah login, status `pending` |
| `/dashboard/users` | Kelola pengguna: tab per peran, cari + filter status, paginasi | Role admin sesuai izin |
| `/dashboard/users/create` | Tambah akun baru selain `stdn` | Superadmin |
| `/dashboard/view-user/{id}` | Detail satu pengguna | Role admin sesuai izin |
| `/dashboard/edit-user/{id}` | Edit data pengguna | Role admin sesuai izin atau pemilik akun |
| `/dashboard/change-pass/{id}` | Ganti password | Hanya pemilik akun |
| `/dashboard/finance` | Daftar pembayaran siswa aktif/arsip: cari, filter dengan/tanpa referrer | Superadmin, Admin Finance |
| `/dashboard/finance/{student}` | Detail pembayaran siswa: paket, pelunasan tahap 2, riwayat, fee referrer | Superadmin, Admin Finance |
| `/dashboard/jobplacement` | Daftar status/tanggal lolos job siswa | Superadmin, Admin Jobplacement |
| `/dashboard/marketing/documents/{student}` | Dokumen dan verifikasi pembayaran awal siswa | Superadmin, Admin Marketing |
| `/presence` | Menerima presensi (QR lewat `?token=` atau form izin/sakit) | Sudah login / pemegang token |
| `/presence-qr/{id}` | Gambar QR presensi | Terbuka (lihat [catatan](#7-batasan-dan-catan-penting)) |
| `/dashboard/presences/{id}` | Rekap presensi per pengguna: kalender 12 bulan + dialog detail per tanggal | Superadmin, Admin Akademik |
| `/academic` | Dashboard akademik (KPI dan grafik) | Admin, Sensei |
| `/academic/assessments` | Grid nilai Ujikom, Shiken, Kanji, Kotoba | Admin, Sensei |
| `/academic/periods` | Periode penilaian (kunci/buka) | Admin, Sensei |
| `/academic/exam-types` | Kelola jenis ujian (Ujikom/Shiken) | Admin, Sensei |
| `/academic/attendances` | Presensi harian | Admin, Sensei |
| `/academic/attendances/monthly` | Rekap kehadiran bulanan (default manual, bisa otomatis; ada aksi bulk) | Admin, Sensei |
| `/academic/settings` | Pengaturan: auto-alpha, hari libur, dry-run, dan impor ulang Sispensi | Admin |
| `/academic/settings/branding` | Pengaturan branding (logo) | Admin |
| `/academic/settings/backup` | Ekspor/impor cadangan data akademik | Admin |
| `/academic/violations` | Catatan pelanggaran dan poin kedisiplinan | Admin, Sensei |
| `/academic/running` | Tes fisik lari | Admin, Sensei |
| `/academic/achievements` | Capaian JFT dan job | Admin, Sensei |
| `/academic/reports/class` | Rekap kelas dan ekspor CSV | Admin, Sensei |
| `/academic/reports/student/{id}` | Rapor siswa (dapat dicetak A4) | Admin, Sensei, siswa pemilik |
| `/academic/reports/me` | Rapor milik sendiri | Siswa yang tertaut |
| `/logout` | Keluar dari aplikasi | Sudah login |

---

## 2. Konsep Inti yang Perlu Diketahui Dulu

Empat istilah berikut muncul berulang di seluruh fitur. Memahaminya lebih dulu akan membuat penjelasan berikutnya jauh lebih ringkas.

1. **Kode peran saat mendaftar.** Formulir pendaftaran tahap 1 meminta kolom "Kode" berisi `stdn` atau `refl`. Kode inilah yang menentukan jenis akun yang terbentuk. Akun admin dan superadmin tidak dibuat lewat pendaftaran publik, melainkan oleh superadmin lewat menu **Tambah Akun**.

2. **Status verifikasi (`pending`/`accepted`).** Gerbang antara "sudah terdaftar" dan "boleh memakai aplikasi". Selama masih `pending`, pengguna hanya bisa membuka halaman pembayaran, dan data siswanya tidak tampil di daftar siswa mana pun kecuali untuk Admin Marketing.

3. **Token presensi.** Kode acak sepanjang 32 karakter yang menjadi kunci QR presensi. Token ini **hanya berlaku 15 menit** dan kemudian hangus, lalu diganti token baru. Tujuannya mencegah seseorang menyalin link presensi milik orang lain dan memakainya berulang kali.

4. **Kode referral.** Kode 8 karakter unik yang dimiliki setiap Referrer. Calon peserta memasukkan kode ini saat mendaftar, sehingga aplikasi tahu siapa yang mengundang siapa. Relasi referrer disimpan pada data siswa (`students.referrer_id`).

5. **Kepemilikan data siswa.** Data pembayaran, nominal pelunasan, indikator fee referrer, arsip, dan referrer melekat pada `students`. Akun `users` menyimpan autentikasi/profil dan kode referral.

---

## 3. Detail Fitur

### 3.1 Splash, Onboarding, dan Halaman Masuk

**Apa isinya:** Halaman pembuka aplikasi.

**Cara kerjanya:**

1. Pengunjung membuka `/` — tampil logo **MITSU.IN** selama 2 detik, lalu otomatis diarahkan ke halaman onboarding.
2. Halaman onboarding menampilkan ilustrasi kucing keberuntungan beserta semboyan *"Step into your future — the Japanese way!"* dan tombol panah untuk melanjutkan.
3. Tombol tersebut mengarahkan ke halaman **Login**.
4. Di halaman login, pengguna memasukkan email dan password, lalu menekan **Sign In**.
5. Ada pilihan **Remember Me**. Jika dicentang, pengguna tetap dianggap login meski browser ditutup, sehingga tidak perlu masuk lagi lain waktu.
6. Jika berhasil, pengguna diarahkan ke `/dashboard` — tampilannya berbeda tergantung peran (lihat [Detail Fitur](#3-detail-fitur)).

Selain itu, tersedia tautan **"Daftar di sini"** bagi yang belum punya akun.

---

### 3.2 Pendaftaran (Dua Tahap)

**Apa isinya:** Formulir pendaftaran yang dibagi menjadi dua tahap karena jumlah datanya cukup banyak.

**Siapa yang bisa:** Calon pengguna yang belum punya akun.

#### Tahap 1 — Data dasar (`/register`)

1. Pengguna mengisi **nama lengkap**, **email**, **password**, **ulangi password**, **foto profil** (opsional), dan **kode peran**.
2. Password harus memenuhi syarat: minimal 8 karakter, memuat huruf besar, huruf kecil, angka, dan simbol.
3. Ada aturan tambahan pada foto profil: kolomnya hanya muncul bila kode yang diisi `refl`. Untuk `stdn`, kolom disembunyikan karena foto akan diambil dari halaman berikutnya.
4. Setelah tombol **Register** ditekan, sistem memeriksa kode yang dimasukkan:
   - **`stdn`** — data disimpan sementara, pengguna diarahkan ke **Tahap 2**.
   - **`refl`** — akun langsung dibuat. Sistem membuatkan **kode referral unik 8 karakter** secara otomatis, status akun langsung `accepted`, lalu pengguna diarahkan ke halaman login.
   - Kode lain — ditolak dengan pesan "Kode tidak valid." Akun admin/superadmin dibuat oleh superadmin lewat **Tambah Akun**.

#### Tahap 2 — Biodata lengkap (`/register2`)

Tahap ini berisi data yang sangat rinci karena menjadi bahan pertimbangan program:

- **Foto profil** — di tahap ini kolomnya tersedia untuk semua peran dan wajib diisi (pada tahap 1, kolom ini hanya muncul untuk kode `refl`).
- **Data diri**: nomor HP, jenis kelamin, usia, tinggi/berat badan, status pernikahan, golongan darah, agama, alamat, tangan dominan.
- **Riwayat ke Jepang & dokumen**: pernah ke Jepang atau tidak, punya paspor, punya SIM A, sertifikat JLPT, sertifikat lain.
- **Pendidikan** — bisa diisi lebih dari satu baris (tahun, nama sekolah, jurusan).
- **Pengalaman** (opsional) — boleh dikosongkan.
- **Struktur keluarga** — beberapa baris: hubungan, nama, umur, pekerjaan, penghasilan.
- **Relasi di Jepang** (opsional) — jika satu saja kolomnya diisi, seluruh kolom wajib lengkap; jika dibiarkan kosong semua, datanya tidak disimpan.
- **Pertanyaan terbuka**: tujuan ke Jepang, tujuan setelah kembali, kelebihan, kekurangan, hobi, dan catatan tambahan.
- **Kode referral** (opsional) — diisi jika ada kode dari seorang Referrer. Kode divalidasi harus benar-benar milik salah satu Referrer yang terdaftar.

**Hal kecil yang perlu diperhatikan:** password disimpan sementara di sesi selama berpindah dari tahap 1 ke tahap 2, dan baru di-*hash* (diolah menjadi kode aman) ketika akun benar-benar dibuat. Sesi tersebut langsung dibersihkan setelah pendaftaran selesai.

Begitu selesai, sistem membuat akun `users`, biodata `user_details`, dan data `students` sekaligus. Data siswa memakai NIS sementara unik `REG-{user_id}`, menyalin nama/jenis kelamin/no HP/alamat/cabang, kelas kosong, dan `referrer_id` hasil pencocokan `kode_ref`. Pengguna diarahkan ke halaman login dengan pesan **"Pendaftaran Berhasil!"**, akunnya berstatus `pending`, dan data siswanya belum tampil di daftar siswa sampai Admin Marketing memverifikasi pembayaran awal.

---

### 3.3 Verifikasi Pembayaran

**Apa isinya:** Gerbang pembuka fitur aplikasi. Siswa berstatus `pending` hanya bisa mengakses halaman pembayaran sampai pembayaran awal diverifikasi.

**Siapa yang terlibat:** Siswa (mengunggah bukti) dan Admin Marketing (memverifikasi).

#### Alur sisi siswa

1. Setelah login, siswa berstatus `pending` otomatis diarahkan ke halaman `/pending`.
2. Halaman pembayaran awal menampilkan ketentuan paket dan pembayaran awal sesuai pengaturan global (default **Rp4.000.000** dengan pembayaran awal **Rp500.000** yang termasuk di dalam paket), rekening **BCA 123456789 a/n PT MITSU INDOJAYA**, dan **QRIS LPK MITS GAKUEN** lengkap dengan gambarnya.
3. Siswa mengunggah gambar bukti pembayaran (PNG/JPG/WEBP, maksimal 2 MB). Bisa juga mengganti berkasnya kembali jika salah unggah — berkas lama otomatis dihapus.
4. Setelah dikirim, status berubah menjadi **"Menunggu Konfirmasi Admin"**. Siswa hanya bisa menekan tombol **Refresh** dan menunggu.

#### Alur sisi Admin Marketing

1. Admin Marketing membuka daftar siswa. Siswa pending tetap terlihat oleh Admin Marketing, sedangkan role lain tidak melihatnya.
2. Admin Marketing membuka dokumen/berkas siswa atau halaman verifikasi pembayaran.
3. Admin Marketing memverifikasi pembayaran awal sesuai pengaturan global (default **Rp500.000**) tanpa memerlukan bukti tambahan. Sistem mencatat pembayaran awal pada data siswa dan, jika akun tertaut, mengubah status akun menjadi **`accepted`**.
4. Setelah status berubah, data siswa tampil di daftar siswa untuk role lain dan siswa mendapat akses penuh ke dashboard saat login berikutnya.
5. Admin Finance juga dapat mencatat semua jenis pembayaran secara manual, termasuk pembayaran awal, untuk siswa mana pun.
6. Di halaman **Pembayaran**, Admin Finance dan Superadmin dapat mengubah pengaturan global **Total paket pendaftaran** dan **Pembayaran awal**, serta memfilter daftar siswa berdasarkan referrer: **Semua siswa**, **Dengan referrer** (punya kode referral), atau **Tanpa referrer**. Filter dapat digabung dengan pencarian nama/email/NIS dan tab Arsip.
   - Perubahan nominal berlaku untuk siswa baru dan siswa yang belum lunas.
   - Siswa yang sudah lunas tetap lunas dan tidak ditagih selisih bila nominal naik.
7. Admin Marketing tidak mengubah status akun siswa secara manual; status `accepted` diperoleh melalui verifikasi pembayaran awal atau pembuatan akun oleh Superadmin. Presensi siswa juga tidak ditampilkan untuk Admin Marketing.

---

### 3.4 Sistem Presensi

**Apa isinya:** Pencatatan kehadiran harian peserta beserta rekap dan persentasenya.

**Siapa yang terlibat:** Siswa (melakukan presensi) dan Admin (memantau rekap).

Presensi punya **tiga jalur**, dan setiap orang hanya bisa tercatat **sekali per hari**.

#### Jalur 1 — Lewat QR / link presensi

1. Di dashboard siswa yang sudah `accepted` dan belum presensi hari ini, tampil sebuah **kotak QR**. QR ini bisa diklik, isinya sama dengan link presensi.
2. QR tersebut dibuat dari token acak 32 karakter yang **hanya berlaku 15 menit**. Setelah itu token hangus dan QR yang sama tidak akan berfungsi lagi — QR baru dibuatkan otomatis saat dashboard dibuka kembali.
3. Seseorang memindai QR (atau membuka link) dengan kamera/HP.
4. Sistem memeriksa: apakah token masih berlaku? Jika tidak, permintaan ditolak.
5. Sistem memeriksa: apakah orang ini sudah presensi hari ini? Jika sudah, permintaan ditolak.
6. Jika lolos, presensi tercatat dengan status **`hadir`**, lengkap dengan tanggal dan jam.
7. Pengguna yang sedang login akan diarahkan ke dashboard dengan pesan "Berhasil presensi"; yang tidak login cukup melihat pesan teks yang sama.

> Catatan: QR presensi dibuat per orang, jadi setiap siswa memiliki QR-nya sendiri.

#### Jalur 2 — Pengajuan izin, sakit, atau darurat

Digunakan ketika siswa berhalangan dan perlu melampirkan bukti.

1. Di dashboard, siswa yang belum presensi hari ini menemukan form **"Izin"**.
2. Dipilih statusnya: **Sakit**, **Izin**, atau **Darurat**.
3. Diisi **Alasan Mendukung** — minimal 24 karakter, supaya alasan benar-benar menjelaskan.
4. Diunggah **dokumen pendukung** berupa gambar (PNG/JPG/WEBP, maksimal 4 MB), misalnya surat keterangan dokumen.
5. Setelah dikirim, presensi tercatat dengan status sesuai pilihan, beserta alasan dan berkas buktinya.
6. Setelah salah satu jalur dipakai, form izin dan kotak QR hilang dari dashboard — karena orang tersebut sudah tercatat presensi hari ini.

#### Jalur 3 — Alpha otomatis

Ini yang bekerja tanpa campur tangan manusia, dan **default-nya nonaktif**. Admin mengaktifkannya di **Pengaturan** (`/academic/settings`), lengkap dengan jam jalan dan hari-hari yang dipilih.

1. Saat diaktifkan, scheduler memeriksa jadwal. Bila jam saat ini sudah melewati jam yang disetel dan hari ini termasuk hari pilihan, tugas dijalankan. Bila scheduler tidak berjalan, admin bisa memicu manual lewat `php artisan app:auto-alpha --force`.
2. Sistem memeriksa seluruh siswa yang berstatus `accepted`.
3. Sistem menelusuri **hari kerja** yang sudah lewat (maksimal kemarin), lalu melewati Sabtu/Minggu dan hari libur nasional.
4. Jika pada tanggal itu siswa **tidak punya catatan presensi sama sekali**, sistem membuat catatan berstatus **`alpha`**.
5. Catatan yang sudah ada (manual, pengajuan siswa, scan QR) **tidak pernah ditimpa**.
6. Tombol **Dry-run** di halaman pengaturan menyimulasikan proses ini tanpa menyimpan apa pun — menyasar hari ini bila jam jadwal sudah lewat, atau kemarin bila belum.

Karena dijalankan berkali-kali dalam rentang yang tersedia, siswa yang lupa presensi akan tetap tercatat alpha meski aplikasinya tidak pernah dibuka.

#### Persentase kehadiran

Persentase ditampilkan sebagai lingkaran (donat) berwarna di dashboard siswa dan bisa juga dilihat admin.

1. Sistem menghitung **jumlah hari kerja** pada bulan berjalan (Sabtu, Minggu, dan hari libur nasional tidak dihitung).
2. Sistem menghitung berapa kali siswa berstatus `hadir` pada bulan tersebut.
3. Persentase = `jumlah hari hadir ÷ jumlah hari kerja × 100`.
4. Warna lingkaran menyesuaikan hasilnya:
   - **≤ 50%** — merah
   - **≤ 75%** — kuning/oranye
   - **> 75%** — hijau
5. Di samping lingkaran tertera rincian: berapa hari **hadir**, **alpha**, **darurat**, **izin**, dan **sakit**, beserta nama bulan.

#### Rekap untuk admin

1. Superadmin atau Admin Akademik membuka detail pengguna, memilih satu siswa, lalu masuk ke halaman rekap presensi.
2. Halaman menampilkan **12 bulan dalam satu tahun** sebagai kalender ringkas. Dropdown **Tahun** berisi rentang dari `tanggal_masuk` sampai `tanggal_lulus_job` siswa (bila datanya kosong, dipakai tahun presensi paling awal sampai tahun berjalan).
3. Tiap tanggal yang punya presensi diwarnai: **hijau** untuk hadir, **merah** untuk alpha, **kuning** untuk sakit/izin/darurat. Tanggal tanpa presensi tampil **abu-abu samar** dan tidak bisa diklik.
4. Mengklik satu tanggal membuka **dialog** berisi detail: status, waktu presensi lengkap, alasan, dan gambar dokumen pendukung (jika ada) — tanpa berpindah halaman.

---

### 3.5 Sistem Referral

**Apa isinya:** Mekanisme mengundang orang lain dan melacak siapa yang datang melalui undangan.

**Siapa yang terlibat:** Referrer (pemberi kode) dan Admin (melihat hubungannya).

**Cara kerjanya:**

1. Saat seseorang mendaftar sebagai **Referrer**, sistem otomatis membuatkan **kode referral unik 8 karakter**, misalnya `aB3xK9zQ`. Kode ini dijamin tidak sama dengan milik Referrer lain.
2. Referrer membagikan kode tersebut kepada calon peserta.
3. Calon peserta memasukkan kode itu pada kolom **Kode Referral** di tahap 2 pendaftaran. Kode divalidasi — jika tidak terdaftar, pendaftaran ditolak.
4. Setelah terhubung, **dashboard Referrer** memakai dua card dalam satu baris (stack di mobile):
   - card tabel berisi nama siswa, tanggal masuk, status fee referrer tahap 1/2, indikator pencairan (`Bisa dicairkan`, `Selesai`, `Belum bisa`), dengan tab **Aktif** dan **Arsip**;
   - card ringkasan berisi jumlah referral aktif, jumlah sudah membayar (paket lunas + pelunasan tahap 2 lunas), dan jumlah belum membayar.
   - Jika belum ada yang memakai, tampil keterangan *"Belum ada yang memakai kode referralmu"*.
5. Sisi admin punya pandangan dua arah:
   - membuka detail seorang **siswa** → tampil siapa Referrer-nya; Superadmin dapat menetapkan atau mengubah referrer langsung dari detail siswa,
   - membuka detail seorang **referrer** → tampil berapa banyak siswa yang diundangnya.
6. Fee referrer memiliki dua tahap indikator yang ditandai Finance setelah syarat terpenuhi:
   - tahap 1 layak setelah paket lunas;
   - tahap 2 layak setelah siswa lolos job dan pelunasan tahap 2 siswa lunas.
7. Akun Referrer yang dibuat lewat pendaftaran umum maupun menu Superadmin selalu memiliki kategori `perorangan` atau `sekolah`; kategori sekolah hanya boleh memiliki satu akun untuk nama sekolah yang sama (tanpa membedakan huruf besar/kecil).

---

### 3.6 Profil dan Keamanan Akun

**Apa isinya:** Mengubah data diri dan password.

#### Edit profil

- **Siswa dan Referrer** hanya bisa mengedit data miliknya sendiri, dan setelah disimpan akan kembali ke dashboard.
- **Role admin sesuai izin** bisa mengedit data pengguna yang dikelolanya. Superadmin dapat mengubah **status akun** (`pending`/`accepted`) dan **peran**; Admin Marketing hanya untuk akun siswa.
- **Superadmin** dapat membuat akun baru lewat **Tambah Akun** di dashboard Users untuk semua role selain `stdn`, dengan validasi kategori referrer dan nama sekolah unik.
- Untuk siswa yang belum memiliki akun, Superadmin dapat menekan **Buat Akun** di detail siswa; cukup isi email, tanggal lahir, dan password. Akun `stdn` otomatis tertaut dan berstatus `accepted`. Akun `stdn` tidak dibuat dari form Tambah Akun umum.
- Form yang digunakan sama dengan biodata pendaftaran tahap 2, sehingga seluruh data bisa diperbarui: data diri, pendidikan, pengalaman, struktur keluarga, relasi di Jepang, dan pertanyaan terbuka.
- Jika mengunggah foto profil baru, foto lama otomatis dihapus (kecuali foto bawaan).

#### Ganti password

1. Pengguna membuka halaman **Ganti Password** (hanya bisa diakses untuk akun sendiri).
2. Diisi **password lama**, **password baru**, dan **ulangi password baru**.
3. Password lama diverifikasi dulu — jika salah, muncul pesan *"Password lama tidak sama!"*.
4. Password baru harus memenuhi syarat yang sama seperti saat mendaftar: minimal 8 karakter, campuran huruf besar/kecil, angka, dan simbol.
5. Jika berhasil, pengguna kembali ke dashboard dengan pesan *"Password telah diupdate!"*.

#### Menghapus akun (admin)

Ketika admin menghapus seorang pengguna, aplikasi ikut membersihkan berkas-berkas miliknya: seluruh dokumen presensi, bukti pembayaran, dan foto profil (kecuali foto bawaan). Data presensi dan bukti pembayaran pengguna tersebut ikut terhapus otomatis.

> Catatan: fitur **lupa password / reset lewat email belum tersedia**. Jika seseorang lupa password, perlu bantuan admin.

---

### 3.7 Modul Akademik

**Apa isinya:** Modul native Laravel untuk data akademik peserta: kelas, siswa, penilaian, kehadiran, kedisiplinan, tes lari, JFT, job, rapor, dan dashboard. Modul ini memakai database MySQL/MariaDB yang sama dengan aplikasi utama; tidak memakai React, Supabase, atau `localStorage`.

**Siapa yang boleh masuk:** `superadmin`, `admin_akademik`, dan `sensei` (staf). `stdn` hanya boleh membuka rapor miliknya sendiri.

#### Kelas dan siswa

- Admin dapat membuat, mengubah, dan menghapus kelas. Kelas yang masih berisi siswa tidak dapat dihapus.
- Siswa disimpan terpisah dari akun `users`. Satu siswa dapat ditautkan ke satu akun `stdn` dan dilepas kembali. Data pembayaran, nominal pelunasan, indikator fee referrer, arsip, dan referrer melekat pada data siswa.
- Akun `stdn` lama yang belum memiliki data siswa otomatis dibuatkan data siswa saat migrasi dengan NIS sementara unik `REG-{user_id}`.
- Siswa dengan akun tertaut yang masih `pending` disembunyikan dari daftar/tampilan siswa mana pun, kecuali Admin Marketing yang membutuhkannya untuk verifikasi pembayaran dan dokumen.
- NIS adalah kunci unik. Impor XLSX/CSV memakai NIS sebagai pencocokan, sehingga mengimpor file yang sama dua kali tidak membuat data ganda.
- Migrasi backup Sispensi dapat dijalankan berkali-kali selama sakelar **Izinkan impor ulang Sispensi** di **Pengaturan** aktif (default aktif). Setiap proses tercatat di riwayat migrasi; jika sakelar dinonaktifkan, migrasi dikunci setelah impor pertama berhasil.
- Siswa dihapus secara *soft delete* agar riwayat akademiknya tidak hilang.

#### Periode dan penilaian

- Admin membuat periode penilaian, lalu dapat mengunci periode. Setelah dikunci, `sensei` hanya bisa membaca; admin masih bisa mengubah dan setiap perubahan dicatat pada log perubahan nilai.
- Jenis ujian terdiri dari **Ujikom** (global) dan **Shiken** (per kelas, dengan rentang bab).
- Nilai Ujikom adalah rata-rata seluruh percobaan yang terisi. Nilai Shiken diambil dari percobaan awal (0).
- Nilai Kanji/Kotoba adalah rata-rata seluruh bab yang terisi; bab kosong diabaikan.

#### Kehadiran hybrid

- Presensi harian disimpan per siswa per tanggal di `student_attendances` (unik pada kombinasi siswa dan tanggal).
- Sumber presensi: `manual` (admin/sensei), `pengajuan` (izin/sakit/darurat dari akun siswa), `qr` (pemindaian), `auto` (job auto-alpha), dan `legacy` (hasil backfill data lama).
- Presedensi sumber: **manual > pengajuan > qr > auto > legacy**. Sumber berperingkat lebih rendah tidak pernah menimpa yang lebih tinggi.
- Pemindaian QR, pengajuan izin/sakit, dan auto-alpha hanya menulis presensi harian bila akun siswa tertaut ke data siswa.
- Auto-alpha **default nonaktif**. Saat diaktifkan lewat **Pengaturan**, job berjalan pada jam dan hari yang dipilih, hanya memproses hari kerja yang sudah lewat, melewati Sabtu/Minggu dan hari libur, serta tidak menimpa catatan yang sudah ada.
- Hari libur nasional dan cuti bersama disimpan di tabel `holidays` dan disinkronkan dari `tanggalmerah.upset.dev` (bulanan otomatis atau tombol **Sinkronkan**).
- Presensi lama di tabel `presences` dapat disalin sekali ke presensi harian dengan `php artisan app:backfill-attendances`.
- Setiap perubahan presensi harian, rekap bulanan, dan switch mode otomatis/manual dicatat di `attendance_change_logs`.
- Rekap bulanan memakai urutan prioritas: rekap manual di `monthly_attendances` → hitungan otomatis dari presensi harian → kosong.
- Default-nya **manual**: nilai terisi otomatis dari hari kerja dan presensi harian, tetapi tersimpan sebagai rekap manual bila admin menyimpannya. Keberadaan satu baris di `monthly_attendances` menandai bulan itu manual.
- Admin dapat menekan **Jadikan Manual** untuk membekukan rekap otomatis menjadi snapshot, lalu **Kembalikan Otomatis** untuk menghapus snapshot tersebut. Tombol **Ubah Rekap** selalu tersedia.
- Dua aksi **bulk** — **Jadikan semua manual** dan **Jadikan semua otomatis** — berlaku untuk seluruh siswa yang sedang terlihat sesuai filter aktif (bulan, kelas, tab, dan pencarian).
- Halaman **Pengaturan** punya bagian presensi (sakelar auto-alpha dengan jam + hari + Dry-run, serta **Data Libur Nasional** dengan tab per tahun dan tombol sinkron) dan bagian **Impor Sispensi** (sakelar izin impor ulang).
- Persentase kehadiran = `round(hadir / total_hari × 100)`; bila total hari 0, ditampilkan 100%.

#### Kedisiplinan

- Admin mengelola **Master Poin Pelanggaran**: nama jenis pelanggaran (unik, maksimal 120 karakter), poin 0–1000, dan status aktif/nonaktif. Master yang nonaktif tidak muncul saat mencatat pelanggaran baru.
- Admin/sensei mencatat pelanggaran dengan memilih jenis dari master; nama dan poin otomatis mengikuti master, lalu disimpan sebagai snapshot pada catatan pelanggaran. Mengubah master tidak mengubah catatan lama.
- Catatan pelanggaran juga menyimpan tanggal, tindakan, jangka waktu, status, dan bukti berupa URL.
- Total poin hanya menjumlahkan pelanggaran yang statusnya bukan `Dibatalkan`.
- Tingkat disiplin: 0 = Tertib & Disiplin; 1–24 = Teguran Lisan; 25–49 = SP1; 50–74 = SP2; ≥ 75 = Peringatan Keras (SP3 / Evaluasi).
- Hanya admin yang dapat menghapus catatan pelanggaran.

#### Tes fisik lari

- Setiap sesi menyimpan minggu (1–4), tanggal, jarak, dan waktu.
- Kecepatan dihitung otomatis oleh database: `jarak_km / (waktu_menit / 60)` dengan dua desimal.
- Satu siswa hanya boleh punya satu sesi per minggu per bulan.
- Target tampilan adalah ≥ 10 km/jam; target tidak memblokir penyimpanan.

#### JFT dan job

- JFT: satu baris per siswa, poin 0–250. Kategori: < 145 = Di bawah A1; 145–174 = A1; 175–199 = A2.1; ≥ 200 = A2 (Lolos).
- Job: satu baris per siswa. Status: Belum Ikut, Tahap Wawancara, Lolos Job, Menunggu COE, Gagal / Re-interview.
- Status job dan status siswa tidak saling mengubah otomatis. Bila keduanya tidak konsisten, aplikasi menampilkan peringatan.

#### Rapor dan dashboard

- Rapor memuat identitas siswa, kelas, status, nilai Ujikom, Shiken kelasnya, rata-rata Kanji/Kotoba, rekap kehadiran bulan terpilih, kedisiplinan, empat sesi lari terbaru, JFT, dan job.
- Rapor dapat dicetak pada kertas A4 portrait tanpa navigasi. Data cetak sama dengan data di layar.
- `stdn` hanya dapat membuka rapor miliknya sendiri melalui tautan **Rapor Saya** di dashboard.
- Rekap kelas dapat diekspor ke CSV (satu baris per siswa).
- Dashboard akademik menampilkan KPI dan grafik yang dihitung langsung dari database: total siswa, siswa aktif, job lolos, persentase kehadiran, total poin pelanggaran, persentase JFT ≥ 200, distribusi kelas/status/JFT/job, tren kehadiran enam bulan, dan lima pelanggaran terbanyak. Filter kelas dan bulan memengaruhi KPI serta grafik.

---

## 4. Alur Lengkap

Tiga cerita berikut memperlihatkan bagaimana beberapa fitur saling terhubung.

### 4.1 Siswa baru sampai menerima nilai

1. Membuka `/` → splash 2 detik → onboarding → halaman login → klik **Daftar di sini**.
2. Mengisi tahap 1 dengan kode `stdn`, lalu melanjutkan ke tahap 2 dengan biodata lengkap.
3. Sistem membuat akun, biodata, dan data siswa (NIS sementara) sekaligus; siswa diarahkan login dan berstatus `pending`.
4. Masuk ke aplikasi → diarahkan ke halaman pembayaran.
5. Transfer pembayaran awal sesuai pengaturan global (default Rp500.000, bagian dari total paket default Rp4.000.000), mengunggah bukti, lalu menunggu.
6. Admin Marketing memverifikasi pembayaran awal → status akun berubah menjadi *Terdaftar* dan data siswa mulai tampil di daftar siswa.
7. Siswa masuk ke dashboard → memindai QR (atau mengajukan izin bila berhalangan).
8. Melihat lingkaran persentase kehadirannya.
9. Untuk mengubah data, siswa memakai **Edit Profil**; untuk keamanan, memakai **Ganti Password**.

### 4.2 Admin dalam sehari kerja

1. Masuk ke dashboard sesuai role (harus sudah berstatus *Terdaftar*).
2. **Admin Marketing** membuka daftar siswa → melihat siswa pending → memverifikasi pembayaran awal sesuai pengaturan global dan mengelola dokumen.
3. **Admin Finance** mengatur nominal paket/pembayaran awal bila perlu, memfilter siswa dengan/tanpa referrer, mencatat pembayaran siswa (awal, lanjutan, pelunasan tahap 2), mengisi nominal pelunasan, dan memperbarui indikator fee referrer.
4. **Admin Jobplacement** memperbarui status dan tanggal lolos job siswa.
5. **Admin Akademik** memantau rekap presensi, nilai, dan modul akademik lainnya.
6. **Superadmin** mengelola akun lewat **Tambah Akun** / **Buat Akun** di detail siswa, menetapkan referrer siswa, dan mengelola pengaturan.

### 4.3 Referrer mengundang peserta

1. Mendaftar dengan kode `refl` → akun langsung aktif dan kode referral diberikan.
2. Masuk ke dashboard → kode tampil di kartu referral.
3. Membagikan kode kepada calon peserta.
4. Calon peserta memasukkan kode saat tahap 2 pendaftaran.
5. Sistem menyimpan relasi referrer pada data siswa melalui `students.referrer_id`; Superadmin juga dapat menetapkan/mengubahnya dari detail siswa.
6. Referrer memantau dua card: daftar siswa aktif/arsip dengan status tahap 1/2 dan indikator pencairan, serta ringkasan jumlah referral, sudah membayar, dan belum membayar.

---

## 5. Data yang Disimpan Aplikasi

Aplikasi menyimpan data operasional dan akademik dalam tabel-tabel berikut. Berikut isinya dalam bahasa sederhana:

| Tabel | Isinya |
|---|---|
| `users` | Akun pengguna: identitas, biodata lengkap (pendidikan, keluarga, tujuan ke Jepang), peran, status akun, `referrer_type`, `kode_ref_saya`, `kode_ref`, dan password |
| `user_details` | Biodata detail akun (alamat, cabang, pendidikan, keluarga, dan data pendukung lainnya) |
| `student_payments` | Riwayat pembayaran per `student_id`: jenis `pendaftaran`/`lanjutan`/`pelunasan`, nominal, tanggal, catatan, dan pencatat |
| `presences` | Catatan presensi harian lama: siapa, tanggal, status (`hadir`/`sakit`/`izin`/`darurat`/`alpha`), alasan, dan berkas bukti |
| `payment_proofs` | Bukti pembayaran satu pengguna (satu orang punya satu berkas) |
| `classes` | Kelas akademik: nama, tingkat, dan tanggal mulai |
| `students` | Data siswa: NIS unik, identitas, kelas, status, dokumen, tautan opsional ke akun `users`, serta data bisnis (`referrer_id`, `pelunasan_amount`, `fee_stage_1_paid_at`, `fee_stage_2_paid_at`, `archived_at`) |
| `assessment_periods` | Periode penilaian dan status kunci (`berjalan`/`selesai`) |
| `exam_types` | Jenis ujian Ujikom/Shiken, rentang bab, dan kelas pemilik Shiken |
| `exam_scores` | Nilai per siswa, jenis ujian, periode, dan percobaan |
| `chapter_scores` | Nilai Kanji/Kotoba per bab |
| `grade_change_logs` | Log perubahan nilai oleh admin pada periode terkunci |
| `student_attendances` | Presensi harian siswa: satu baris per siswa per tanggal, sumber `manual`/`pengajuan`/`qr`/`auto`/`legacy` |
| `attendance_change_logs` | Jejak perubahan presensi harian, rekap bulanan, dan switch mode otomatis/manual |
| `holidays` | Hari libur nasional dan cuti bersama yang dipakai saat menghitung hari kerja |
| `app_settings` | Pengaturan aplikasi, termasuk toggle dan jadwal auto-alpha |
| `monthly_attendances` | Rekap kehadiran bulanan manual/snapshot |
| `violation_types` | Master jenis pelanggaran, poin standar, dan status aktif |
| `violations` | Pelanggaran siswa, poin, tindakan, dan status (nama/poin adalah snapshot) |
| `running_sessions` | Sesi tes lari dengan kecepatan hasil kolom generated |
| `jft_achievements` | Poin dan data ujian JFT per siswa |
| `job_achievements` | Status job dan data penempatan per siswa |

**Hubungan antar data dalam kalimat biasa:**

- Satu pengguna bisa memiliki **banyak** catatan presensi.
- Satu siswa akademik bisa memiliki **banyak** presensi harian, pelanggaran, dan sesi lari, serta **satu** data JFT dan **satu** data job.
- Satu kelas memiliki **banyak** siswa dan **banyak** jenis Shiken.
- Satu periode penilaian memiliki **banyak** nilai ujian dan nilai bab.
- Menghapus siswa akademik bersifat *soft delete*; menghapus akun pengguna tidak menghapus data siswa akademik.

---

## 6. Menjalankan Aplikasi

### Prasyarat

- PHP ^8.3 dengan ekstensi Laravel yang diminta (`mbstring`, `pdo`, `gd`, `zip`, `intl`, `fileinfo`).
- Composer.
- Node.js + npm (hanya bila mengubah aset front-end).
- MySQL 8 / MariaDB 10.6+ bila tidak memakai SQLite.

### Langkah

```bash
composer setup-dev   # install, salin .env, key:generate, migrate:fresh --seed
php artisan serve    # http://127.0.0.1:8000
```

`composer setup-dev` memakai **SQLite** secara default. Untuk MySQL/MariaDB, isi `DB_*` di `.env` lalu jalankan `php artisan migrate:fresh --seed` (database harus sudah dibuat lebih dulu).

Perintah lain:

```bash
composer dev    # serve + queue + log (pail) + vite sekaligus
composer test   # jalankan test suite
```

Untuk pengujian otomatis, siapkan database terpisah (misalnya `mitsuin_test`) sesuai `phpunit.xml`.

### Dua pengaturan `.env` yang wajib diperhatikan

1. **`APP_LOCALE=id`** — agar tanggal, nama bulan, dan format lokal tampil dalam Bahasa Indonesia.
2. **`FILESYSTEM_DISK=public`** — agar berkas yang diunggah (foto profil, bukti pembayaran, dokumen presensi, logo branding) tersimpan di `public/storage` dan dilayani dari `/storage`. Disk `public` berakar langsung di `public/storage`, jadi **tidak perlu** `php artisan storage:link`.

### Akun bawaan hasil seeding

Seeding membuatkan satu akun berstatus *Terdaftar* untuk setiap role menggunakan `updateOrCreate`:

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

Akun **Siswa** ditautkan ke data siswa contoh `CONTOH-001`; akun **Referrer** memiliki `referrer_type=perorangan` dan `kode_ref_saya=REFL0001`. Akun **Sensei** dapat dikonfigurasi lewat env `SENSEI_EMAIL`, `SENSEI_PASSWORD`, `SENSEI_NAME`, dan `SENSEI_PHONE` dengan nilai default di atas.

> ⚠️ Password tersebut tertulis apa adanya di berkas seeder. **Segera ganti setelah pertama kali masuk**, dan jangan gunakan akun bawaan ini di lingkungan produksi.

---

## 7. Batasan dan Catatan Penting

Hal-hal berikut bukan kesalahan, melainkan **kondisi aplikasi saat ini** yang perlu diketahui agar ekspektasinya sesuai.

### Batasan fungsional

- **Belum ada reset password otomatis.** Tidak ada alur "lupa password" lewat email. Pengguna yang lupa password perlu dibantu admin.
- **Notifikasi admin berupa drawer.** Pendaftaran baru dan pembaruan bukti bayar masuk ke lonceng notifikasi dashboard admin; tidak ada email atau push.
- **Presensi hanya sekali sehari dan tidak bisa diurungkan.** Tidak ada tombol batal presensi maupun ubah status; koreksi dilakukan lewat admin.
- **Akun admin dibuat oleh Superadmin.** Form pendaftaran publik hanya menerima kode `stdn` dan `refl`; akun admin/superadmin tidak dapat dibuat lewat pendaftaran umum.
- **Token QR presensi berlaku 15 menit.** QR yang sudah lama ditampilkan tidak bisa dipakai; harus dibuka ulang dashboard untuk mendapatkan QR baru.
- **Riwayat akademik dimulai dari nol.** Backup produksi Sispensi hanya memuat data master siswa; nilai, kehadiran, pelanggaran, lari, JFT, dan job diisi setelah go-live.
- **Auto-alpha membutuhkan scheduler.** Toggle dan jadwalnya diatur di **Pengaturan** dan default-nya nonaktif. Bila scheduler server tidak berjalan, jalankan `php artisan app:auto-alpha --force` secara manual atau atur cron.

### Catatan teknis untuk developer

- **Halaman presensi terbuka tanpa login.** Route `/presence` dan `/presence-qr/{id}` berada di luar middleware autentikasi agar bisa dipindai siapa saja. Keamanannya bergantung pada kerahasiaan token 15 menit — pertimbangkan untuk menambah pembatasan (misalnya pembatasan IP atau jumlah percobaan) bila aplikasi dipakai publik.
- **Pengecekan "sudah presensi hari ini" memakai tanggal server**, bukan zona waktu pengguna. Pastikan waktu server sudah benar.
- **Route `GET /logout`** dipakai untuk keluar. Alangkah lebih aman memakai `POST` agar tidak bisa dipicu tanpa disengaja lewat pemuatan halaman.
- **Berkas unggahan lama dirujuk lewat resolver `PublicFileService`.** Bila ada berkas yang path-nya berprefiks `assets/` (mis. `assets/profiles/…`), rapikan sekali dengan `php artisan app:migrate-legacy-uploads` (tambah `--dry-run` untuk melihat rencana; `--only=` untuk membatasi jenis).

---

*Dokumen ini menggambarkan perilaku aplikasi berdasarkan pembacaan kode pada saat penulisan. Jika terdapat perbedaan setelah pengembangan selanjutnya, perbarui bagian yang bersangkutan.*
