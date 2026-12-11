<?php

namespace Database\Seeders;

use App\Models\ViolationType;
use Illuminate\Database\Seeder;

class ViolationTypeSeeder extends Seeder
{
    /**
     * Daftar jenis pelanggaran beserta poin dari aturan LPK.
     *
     * @var array<int, array{nama:string,poin:int}>
     */
    private const TYPES = [
        ['nama' => 'Absen tanpa keterangan (Alpa)', 'poin' => 25],
        ['nama' => 'Atribut tidak lengkap (tanpa dasi, rompi, nafuda)', 'poin' => 10],
        ['nama' => 'duduk atau nongkrong ditangga', 'poin' => 15],
        ['nama' => 'duduk dikursi/meja instruktur, atau dijendela', 'poin' => 30],
        ['nama' => 'duduk tidak tegap atau menyandarkan badan ke dinding', 'poin' => 10],
        ['nama' => 'Hadir kurang dari 15 menit sebelum kegiatan dimulai', 'poin' => 10],
        ['nama' => 'kuku panjang atau menggunakan cat kuku', 'poin' => 15],
        ['nama' => 'Masuk kelas tanpa surat izin masuk setelah terlambat', 'poin' => 10],
        ['nama' => 'masuk/keluar ruangan tanpa izin', 'poin' => 10],
        ['nama' => 'melakukan rasisme dan berkata kotor', 'poin' => 75],
        ['nama' => 'memakai aksesoris tambahan selain jam tangan', 'poin' => 10],
        ['nama' => 'membawa hewan ke lingkungan LPK', 'poin' => 20],
        ['nama' => 'membawa makanan kekelas selain hiru gohan', 'poin' => 10],
        ['nama' => 'membuat kegaduhan', 'poin' => 50],
        ['nama' => 'memilah sampah tidak sesuai peraturan', 'poin' => 10],
        ['nama' => 'meminjam alat tulis kepada sesama siswa atau instruktur', 'poin' => 5],
        ['nama' => 'mengabaikan teguran berulang', 'poin' => 15],
        ['nama' => 'mengecat rambut (warna non-alami)', 'poin' => 50],
        ['nama' => 'menggunakan celana model chinos, training, cutbray, pensil/pakaian tidak sesuai ketentuan', 'poin' => 10],
        ['nama' => 'menggunakan fasilitas LPK tanpa izin', 'poin' => 20],
        ['nama' => 'mengonsumsi narkoba atau minuman keras', 'poin' => 150],
        ['nama' => 'menipu, mencuri, atau melakukan tindakan kriminal/asusila', 'poin' => 150],
        ['nama' => 'menunda-nunda tugas dan mencari alasan/membantah', 'poin' => 10],
        ['nama' => 'merokok dilingkungan LPK', 'poin' => 50],
        ['nama' => 'micro sleep dan tidak fokus saat jam pembelajaran', 'poin' => 15],
        ['nama' => 'rambut tidak dicepol (bagi yang tidak berhijab)', 'poin' => 10],
        ['nama' => 'sakit tanpa menyertakan surat dokter/resep dan struk obat', 'poin' => 15],
        ['nama' => 'seragam kotor, lusuh atau baju tidak dimasukkan', 'poin' => 5],
        ['nama' => 'siswa laki-laki tidak potong rambut sesuai ketentuan (0,1,3)', 'poin' => 25],
        ['nama' => 'siswa laki laki tidak mencukur kumis, jenggot, serta bulu hidung', 'poin' => 10],
        ['nama' => 'Terlambat laporan pagi (07.45) atau siang (11.45)', 'poin' => 5],
        ['nama' => 'terlambat mengumpulkan tugas/shukudai', 'poin' => 10],
        ['nama' => 'Terlambat tidak mengikuti apel pagi atau siang', 'poin' => 20],
        ['nama' => 'tidak memakai seragam olahraga/jersey hitam saat olahraga', 'poin' => 15],
        ['nama' => 'Tidak menerapkan program 5S (Seiri, Seiton, Seiketsu, Seiso, Shitsukei)', 'poin' => 10],
        ['nama' => 'tidak melaksanakan souji sebelum/sesudah belajar', 'poin' => 25],
        ['nama' => 'Tidak melakukan houkoku keterlambatan kepada sensei', 'poin' => 10],
        ['nama' => 'Tidak memakai bahasa Indonesia pada saat jam KBM', 'poin' => 5],
        ['nama' => 'tidak memakai ikat pinggang sesuai ketentuan', 'poin' => 5],
        ['nama' => 'tidak memakai kaos kaki hitam atau tidak bersepatu', 'poin' => 10],
        ['nama' => 'tidak mematikan kipas, lampu, atau menutup jendela', 'poin' => 20],
        ['nama' => 'tidak mendengarkan arahan dari sensei', 'poin' => 10],
        ['nama' => 'tidak mengerjakan shukudai sesuai intruksi dan jam dari sensei', 'poin' => 15],
        ['nama' => 'tidak menggunakan suripa putih didalam ruangan', 'poin' => 10],
        ['nama' => 'tidak mengikuti kegiatan olahraga sesuai jadwal', 'poin' => 20],
        ['nama' => 'tidak mengikuti taisho dihari jumat', 'poin' => 20],
        ['nama' => 'tidak mengucapkan salam (aisatsu)', 'poin' => 10],
        ['nama' => 'tidak mengumpulkan HP dijimusho sebelum apel', 'poin' => 25],
        ['nama' => 'tidur didalam kelas saat jam pelajaran', 'poin' => 50],
        ['nama' => 'warna hijab tidak sesuai ketentuan atau tidak dimasukan', 'poin' => 10],
    ];

    public function run(): void
    {
        foreach (self::TYPES as $type) {
            ViolationType::updateOrCreate(
                ['nama' => $type['nama']],
                ['poin' => $type['poin'], 'aktif' => true],
            );
        }
    }
}
