<x-academic title="Migrasi Sispensi">
    <div class="page-head">
        <div>
            <h1>Migrasi Sispensi</h1>
            <p>Impor backup Sispensi. Data tidak dihapus; siswa dengan NIS yang sama akan diperbarui.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('academic.students.index') }}">Kembali</a>
    </div>

    <section class="panel">
        @if(! $allowReimport && $hasMigration)
            <div class="flash warning">
                Migrasi Sispensi dikunci setelah impor pertama. Aktifkan "Izinkan impor ulang Sispensi" di
                <a href="{{ route('academic.settings.index') }}">Pengaturan</a> untuk menjalankan migrasi lagi.
            </div>
        @else
            <div class="flash {{ $hasMigration ? 'success' : 'warning' }}">
                @if($hasMigration)
                    Impor ulang diizinkan. Siswa dengan NIS yang sama akan diperbarui, bukan diduplikasi.
                @else
                    Backup wajib disimpan sebelum proses. Migration hanya memindahkan identitas siswa dari JSON Sispensi.
                    Data pelanggaran, nilai legacy, presensi, lari, JFT, dan JOB belum diimpor otomatis.
                @endif
            </div>
            <form method="POST" action="{{ route('academic.students.migration.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="field field-wide">
                    <label for="file">Backup JSON Sispensi</label>
                    <input id="file" name="file" type="file" accept=".json,application/json" required>
                </div>
                <div class="form-actions">
                    @php
                        $confirmMessage = $hasMigration
                            ? 'Impor ulang akan memperbarui siswa dengan NIS yang sama. Lanjutkan?'
                            : 'Jalankan migrasi Sispensi sekarang?';
                    @endphp
                    <button class="btn" type="submit" onclick="return confirm('{{ $confirmMessage }}')">
                        {{ $hasMigration ? 'Jalankan migrasi ulang' : 'Jalankan migrasi' }}
                    </button>
                </div>
            </form>
        @endif
    </section>

    @if($migrations->isNotEmpty())
        <section class="panel">
            <div class="panel-head">
                <h2>Riwayat Migrasi</h2>
            </div>

            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Admin</th>
                            <th>Jumlah data</th>
                            <th>Siswa baru</th>
                            <th>Diperbarui</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($migrations as $run)
                            <tr>
                                <td>{{ $run->completed_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $run->user?->name ?? '—' }}</td>
                                <td>{{ number_format($run->student_count, 0, ',', '.') }}</td>
                                <td>{{ number_format($run->created_count, 0, ',', '.') }}</td>
                                <td>{{ number_format($run->updated_count, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-academic>
