# Revisi/Fitur baru

## Prioritas

1. Penyesuaian warna: biru navy dominan, merah hanya aksen.
2. Role admin, alur pembayaran, fee referrer, arsip, dan notifikasi.
3. Dashboard referrer.
4. Kepemilikan data pembayaran/referral/arsip pada `students`, pendaftaran publik yang membuat data siswa, dan fitur akun superadmin.

## Warna

- Warna dominan seluruh area: navy `#24265b` (beserta varian navy yang sudah ada).
- Merah hanya menjadi aksen, bukan warna dominan.
- Merah tetap dipakai untuk error, danger, peringatan, dan aksi destruktif.
- Area yang disesuaikan: auth, akademik, dashboard, payment, dan komponen bersama.
- Logo/branding yang diunggah pengguna tidak diubah.

## Admin

### Role

- Role baru: `superadmin`, admin akademik, admin marketing, admin finance, admin jobplacement.
- Admin lama (`admn`) dimigrasikan menjadi `superadmin`.
- Satu akun admin memiliki satu role.

### Hak akses

- **Superadmin**
  - Mengelola akun admin lewat tombol **Tambah Akun** di dashboard Users untuk semua role selain `stdn`.
  - Membuat akun `stdn` lewat tombol **Buat Akun** di detail siswa yang belum memiliki akun; akun otomatis tertaut dan berstatus `accepted`.
  - Menetapkan atau mengubah referrer seorang siswa langsung dari detail siswa.
  - Mengelola pengaturan akademik, branding, branch, dan restore backup.
  - Tetap dapat mengakses seluruh fitur.
- **Admin akademik**
  - Mengelola seluruh modul akademik kecuali status/tanggal lolos job.
  - Termasuk kelas, periode, tipe ujian, nilai bab/ujian, absensi, pelanggaran, lari, JFT, rapor, data siswa akademik, impor siswa.
  - Dapat mengekspor backup; restore/impor backup hanya superadmin.
- **Admin marketing**
  - Mengubah profil/data akun siswa dan dokumen/berkas siswa.
  - Memverifikasi pembayaran pendaftaran awal dan mengubah status terdaftar melalui verifikasi tersebut (bukan ubah status manual).
  - Tidak mengubah nilai, data akademik, atau pembayaran lanjutan; tidak melihat presensi siswa.
- **Admin finance**
  - Mengelola data progres pembayaran siswa dan pelunasan tahap 2.
  - Menginput semua jenis pembayaran secara manual untuk siswa mana pun, termasuk pembayaran awal, lanjutan, dan pelunasan (nominal, tanggal, catatan).
  - Mengisi nominal pelunasan tahap 2 per siswa.
  - Mengubah indikator fee referrer tahap 1 dan 2 sudah/belum dibayar.
  - Tidak mengubah data akademik atau status job.
- **Admin jobplacement**
  - Hanya mengubah status dan tanggal lolos job siswa.
  - Tidak mengubah JFT, nilai, atau data akademik lain.

### Kepemilikan data siswa

- Semua data turunan pembayaran, referral, dan arsip disimpan pada `students`: `student_payments.student_id`, `pelunasan_amount`, `fee_stage_1_paid_at`, `fee_stage_2_paid_at`, `archived_at`, dan `referrer_id`.
- `users` hanya menyimpan autentikasi/profil, `referrer_type`, `kode_ref_saya`, dan `kode_ref`.
- Akun `stdn` lama yang belum memiliki data siswa dibuatkan data `students` otomatis saat migrasi dengan NIS sementara unik dan ditautkan lewat `students.user_id`; data pembayaran dan referral lama dipindahkan ke data siswa tersebut.

### Biaya dan pembayaran

- Total paket pendaftaran dan pembayaran awal adalah satu pengaturan global (default total **Rp4.000.000**, pembayaran awal **Rp500.000**); dapat diubah Admin Finance dan Superadmin di halaman Pembayaran. Pembayaran awal tidak boleh melebihi total paket.
- Perubahan nominal berlaku untuk siswa baru dan siswa yang belum lunas. Siswa yang sudah lunas memakai nominal terkunci saat ia lunas (`package_settled_total`), tetap lunas, dan tidak ditagih selisih saat harga naik.
- Pembayaran awal termasuk dalam paket.
  - Diverifikasi/dicatat melalui alur marketing untuk siswa mana pun tanpa bukti.
  - Jika siswa memiliki akun tertaut, verifikasi otomatis mengubah status akun menjadi terdaftar (`accepted`).
  - Marketing tetap dapat mengakses siswa berstatus pending untuk verifikasi pembayaran dan dokumen.
- Sisa paket dikelola finance.
- Finance menginput semua jenis pembayaran secara manual untuk siswa mana pun, termasuk pembayaran awal; tidak ada upload bukti siswa untuk pembayaran lanjutan.
- Halaman pembayaran Finance menyediakan filter siswa: semua, dengan referrer (punya kode referral), dan tanpa referrer.
- Pelunasan tahap 2 berada **di luar** paket:
  - Nominal diinput finance per siswa.
  - Dibayar/dicatat setelah siswa lolos job.
- Status "paket lunas" dihitung dari total pembayaran paket (pembayaran awal + lanjutan) mencapai target paket efektif (nominal terkunci siswa atau pengaturan global).
- Data siswa lama dengan status `accepted` dianggap sudah membayar Rp500.000; sisa paket diisi finance. Status fee referrer lama default belum dibayar.

### Pendaftaran publik

- Pendaftaran publik `stdn` otomatis membuat akun `users`, `user_details`, dan data `students` dalam satu transaksi.
- Data siswa hasil pendaftaran publik memakai NIS sementara unik (`REG-{user_id}`), menyalin nama/jenis kelamin/no HP/alamat/cabang, kelas kosong, dan `referrer_id` dari `kode_ref` yang valid.
- Siswa hasil pendaftaran publik disembunyikan dari seluruh daftar dan tampilan siswa sampai akun tertaut berstatus `accepted`.
- Pengecualian: admin marketing tetap dapat melihat siswa berstatus pending untuk verifikasi pembayaran dan pengelolaan dokumen.

### Notifikasi

- Notifikasi pendaftaran dan pembayaran awal hanya dikirim ke admin marketing.
- Admin lain tidak menerima notifikasi tersebut.
- Pembayaran lanjutan diinput manual oleh finance.

## Referrer

- Kategori referrer: perorangan dan sekolah.
- Untuk kategori sekolah: 1 sekolah = 1 akun referrer; nama akun digunakan sebagai nama sekolah. Tidak ada field PIC terpisah.
- Relasi referrer-siswa disimpan stabil pada `students.referrer_id` menggunakan ID referrer (hasil backfill dari kode referral).
- Superadmin dapat menetapkan atau mengubah referrer siswa langsung dari detail siswa.
- Pembuatan akun referrer oleh superadmin tetap memvalidasi kategori `perorangan`/`sekolah`, membuat `kode_ref_saya` otomatis, dan menolak nama sekolah duplikat tanpa membedakan huruf besar/kecil.
- Pencairan fee referrer memiliki 2 tahap:
  - Tahap 1 layak setelah paket lunas.
  - Tahap 2 layak setelah siswa lolos job dan pelunasan tahap 2 siswa lunas.
- Untuk saat ini fee referrer hanya berupa indikator sudah/belum dibayar per tahap; nominal dan perhitungan pencairan belum diimplementasikan.
- Finance dapat menandai indikator sudah/belum dibayar, dengan validasi syarat kelayakan.
- Indikator pencairan:
  - `Bisa dicairkan` jika syarat tahap terpenuhi tetapi fee tahap tersebut belum dibayar.
  - `Selesai` jika kedua tahap sudah dibayar.
  - `Belum bisa` jika syarat belum terpenuhi dan belum ada tahap yang bisa dicairkan.

## Arsip siswa

- Arsip otomatis jika seluruh kondisi terpenuhi:
  - paket lunas;
  - pelunasan tahap 2 lunas;
  - siswa lolos job;
  - fee referrer tahap 1 sudah dibayar (jika siswa memiliki referrer);
  - fee referrer tahap 2 sudah dibayar (jika siswa memiliki referrer).
- Siswa tanpa referrer tidak menunggu indikator fee referrer.
- Siswa terarsip tidak tampil di daftar aktif referrer, finance, dan marketing; tersedia di tab Arsip peran tersebut.
- Admin akademik dan jobplacement tetap dapat melihat data siswa.
- Status arsip dihitung ulang saat data pembayaran, status job, atau indikator fee berubah; jika syarat tidak lagi terpenuhi, siswa kembali aktif.

## Dashboard referrer

- Dua card dalam satu baris (desktop); stack pada mobile.
- Card tabel (lebih lebar):
  - Kolom: nama, tanggal masuk, status tahap 1, status tahap 2, indikator pencairan.
  - Status tahap 1/2 = fee referrer sudah/belum dibayar.
  - Hanya siswa aktif yang tampil; siswa terarsip tidak dihitung.
- Card ringkasan (lebih sempit):
  - jumlah pengguna kode referral;
  - jumlah sudah membayar = paket lunas + pelunasan tahap 2 lunas;
  - jumlah belum membayar = sisanya.
- Bersihkan sisa tag nyasar di akhir `resources/views/users/dashboard/refl.blade.php`.

## Seeder dan akun contoh

- Seeder menyediakan satu akun `accepted` per role menggunakan `updateOrCreate`.
- Akun dummy `test1`–`test5` dihapus.
- Akun `stdn` contoh ditautkan ke data siswa contoh; `sensei` dapat dikonfigurasi lewat env `SENSEI_*` dengan default.
- Tabel akun bawaan di `DOKUMENTASI.md` diperbarui.

## Implementasi

1. Migrasi role, gate, routing, dan tampilan per role.
2. Ledger pembayaran siswa, verifikasi awal marketing, input finance, pelunasan tahap 2.
3. Relasi referral, kategori referrer, indikator fee, dan perhitungan arsip.
4. Arsip otomatis dan tab Arsip.
5. Filter notifikasi marketing.
6. Penyesuaian warna navy dominan di seluruh area.
7. Dashboard referrer baru.
8. Migrasi kepemilikan data pembayaran/referral/arsip ke `students`.
9. Pendaftaran publik membuat data siswa dan aturan visibilitas pending.
10. Fitur akun superadmin dan penetapan referrer langsung.
11. Seeder satu akun per role dan dokumentasi.
12. Feature test dan build aset.
