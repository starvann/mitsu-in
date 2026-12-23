# Revisi/Fitur baru

## Prioritas

1. Penyesuaian warna: biru navy dominan, merah hanya aksen.
2. Role admin, alur pembayaran, fee referrer, arsip, dan notifikasi.
3. Dashboard referrer.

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
  - Mengelola akun admin.
  - Mengelola pengaturan akademik, branding, branch, dan restore backup.
  - Tetap dapat mengakses seluruh fitur.
- **Admin akademik**
  - Mengelola seluruh modul akademik kecuali status/tanggal lolos job.
  - Termasuk kelas, periode, tipe ujian, nilai bab/ujian, absensi, pelanggaran, lari, JFT, rapor, data siswa akademik, impor siswa.
  - Dapat mengekspor backup; restore/impor backup hanya superadmin.
- **Admin marketing**
  - Mengubah profil/data akun siswa dan dokumen/berkas siswa.
  - Memverifikasi pembayaran pendaftaran awal dan mengubah status terdaftar.
  - Tidak mengubah nilai, data akademik, atau pembayaran lanjutan.
- **Admin finance**
  - Mengelola data progres pembayaran lanjutan dan pelunasan tahap 2.
  - Menginput pembayaran secara manual (nominal, tanggal, catatan).
  - Mengisi nominal pelunasan tahap 2 per siswa.
  - Mengubah indikator fee referrer tahap 1 dan 2 sudah/belum dibayar.
  - Tidak mengubah data akademik atau status job.
- **Admin jobplacement**
  - Hanya mengubah status dan tanggal lolos job siswa.
  - Tidak mengubah JFT, nilai, atau data akademik lain.

### Biaya dan pembayaran

- Total paket pendaftaran: **Rp4.000.000** (menggantikan angka 8jt pada ketentuan lama).
- Pembayaran awal pendaftaran: **Rp500.000**, termasuk dalam paket Rp4.000.000.
  - Diunggah/diverifikasi melalui alur marketing.
  - Setelah diverifikasi, status siswa otomatis menjadi terdaftar (`accepted`).
- Sisa paket Rp3.500.000 dikelola finance.
- Finance menginput pembayaran lanjutan secara manual; tidak ada upload bukti siswa untuk pembayaran lanjutan.
- Pelunasan tahap 2 berada **di luar** paket Rp4.000.000:
  - Nominal diinput finance per siswa.
  - Dibayar/dicatat setelah siswa lolos job.
- Status "paket lunas" dihitung dari total pembayaran paket (pembayaran awal + lanjutan) mencapai Rp4.000.000.
- Data siswa lama dengan status `accepted` dianggap sudah membayar Rp500.000; sisa paket diisi finance. Status fee referrer lama default belum dibayar.

### Notifikasi

- Notifikasi pendaftaran dan pembayaran awal hanya dikirim ke admin marketing.
- Admin lain tidak menerima notifikasi tersebut.
- Pembayaran lanjutan diinput manual oleh finance.

## Referrer

- Kategori referrer: perorangan dan sekolah.
- Untuk kategori sekolah: 1 sekolah = 1 akun referrer; nama akun digunakan sebagai nama sekolah. Tidak ada field PIC terpisah.
- Relasi referrer-siswa disimpan stabil menggunakan ID referrer (hasil backfill dari kode referral).
- Pencairan fee referrer memiliki 2 tahap:
  - Tahap 1 layak setelah paket Rp4.000.000 lunas.
  - Tahap 2 layak setelah siswa lolos job dan pelunasan tahap 2 siswa lunas.
- Untuk saat ini fee referrer hanya berupa indikator sudah/belum dibayar per tahap; nominal dan perhitungan pencairan belum diimplementasikan.
- Finance dapat menandai indikator sudah/belum dibayar, dengan validasi syarat kelayakan.
- Indikator pencairan:
  - `Bisa dicairkan` jika syarat tahap terpenuhi tetapi fee tahap tersebut belum dibayar.
  - `Selesai` jika kedua tahap sudah dibayar.
  - `Belum bisa` jika syarat belum terpenuhi dan belum ada tahap yang bisa dicairkan.

## Arsip siswa

- Arsip otomatis jika seluruh kondisi terpenuhi:
  - paket Rp4.000.000 lunas;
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
  - jumlah sudah membayar = paket Rp4.000.000 + pelunasan tahap 2 lunas;
  - jumlah belum membayar = sisanya.
- Bersihkan sisa tag nyasar di akhir `resources/views/users/dashboard/refl.blade.php`.

## Implementasi

1. Migrasi role, gate, routing, dan tampilan per role.
2. Ledger pembayaran siswa, verifikasi awal marketing, input finance, pelunasan tahap 2.
3. Relasi referral, kategori referrer, indikator fee, dan perhitungan arsip.
4. Arsip otomatis dan tab Arsip.
5. Filter notifikasi marketing.
6. Penyesuaian warna navy dominan di seluruh area.
7. Dashboard referrer baru.
8. Feature test dan build aset.
