<?php

namespace App\Services\Academic;

use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentExporter
{
    public const HEADERS = [
        'No', 'Nama Lengkap', 'Pas Foto', 'NIS', 'Kelas', 'Jenis Kelamin', 'No Telpon',
        'KTP', 'Akta', 'Ijazah Terakhir', 'Surat Ijin Orang Tua', 'MCU 1',
        'Tempat Tangal Lahir', 'Alamat', 'Tanggal Masuk LPK', 'Tanggal Lulus Job',
        'Job', 'Status', 'LPK', 'THUN', 'NO URUT', 'Cabang',
    ];

    public function csv(Collection $students): StreamedResponse
    {
        $filename = 'data-siswa-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($students) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADERS);

            foreach ($students->values() as $index => $student) {
                fputcsv($handle, $this->row($student, $index + 1));
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function xlsx(Collection $students): StreamedResponse
    {
        $rows = [self::HEADERS];
        foreach ($students->values() as $index => $student) {
            $rows[] = $this->row($student, $index + 1);
        }

        $filename = 'data-siswa-'.now()->format('Y-m-d').'.xlsx';

        return (new XlsxWriter)->download($filename, 'Data Siswa', $rows);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADERS);
            fputcsv($handle, $this->exampleRow());
            fclose($handle);
        }, 'template-data-siswa.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function excelTemplate(): StreamedResponse
    {
        return (new XlsxWriter)->download(
            'template-data-siswa.xlsx',
            'Template Siswa',
            [self::HEADERS, $this->exampleRow()],
        );
    }

    /**
     * @return array<int, mixed>
     */
    private function row($student, int $number): array
    {
        return [
            $number,
            $student->nama,
            $student->dok_pas_foto,
            $student->nis,
            $student->schoolClass?->nama ?? '',
            $student->jenis_kelamin?->value,
            $student->no_hp,
            $student->dok_ktp,
            $student->dok_akta,
            $student->dok_ijazah,
            $student->dok_surat_izin_ortu,
            $student->dok_mcu1,
            $student->ttl,
            $student->alamat,
            $student->tanggal_masuk?->toDateString(),
            $student->tanggal_lulus_job?->toDateString(),
            $student->job?->jenis_pekerjaan,
            $student->status?->value,
            $student->kode_lpk,
            $student->angkatan,
            $student->no_urut,
            $student->branch?->nama,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function exampleRow(): array
    {
        return [
            1, 'CONTOH SISWA', '', 'MGB-2026-001', 'Agustus 2026', 'Laki-laki', '081234567890',
            '', '', '', '', '', 'BATANG, 01 JANUARI 2005', 'Alamat contoh',
            '2026-08-05', '', 'Perikanan', 'Masih di Indonesia', 'MGB', '2026', '001', 'MITSU BATANG',
        ];
    }
}
