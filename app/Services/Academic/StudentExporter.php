<?php

namespace App\Services\Academic;

use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentExporter
{
    public const HEADERS = [
        'No', 'Nama Lengkap', 'Pas Foto', 'NIS', 'Jenis Kelamin', 'No Telpon',
        'KTP', 'Akta', 'Ijazah Terakhir', 'Surat Ijin Orang Tua', 'MCU 1',
        'Tempat Tangal Lahir', 'Alamat', 'Tanggal Masuk LPK', 'Tanggal Lulus Job',
        'Job', 'Status', 'LPK', 'THUN', 'NO URUT',
    ];

    public function csv(Collection $students): StreamedResponse
    {
        $filename = 'data-siswa-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($students) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADERS);

            foreach ($students->values() as $index => $student) {
                fputcsv($handle, [
                    $index + 1,
                    $student->nama,
                    $student->dok_pas_foto,
                    $student->nis,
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
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADERS);
            fputcsv($handle, [
                1, 'CONTOH SISWA', '', 'MGB-2026-001', 'Laki-laki', '081234567890',
                '', '', '', '', '', 'BATANG, 01 JANUARI 2005', 'Alamat contoh',
                '2026-01-05', '', 'Perikanan', 'Masih di Indonesia', 'MGB', '2026', '001',
            ]);
            fclose($handle);
        }, 'template-data-siswa.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function excelTemplate(): StreamedResponse
    {
        $temporary = tempnam(sys_get_temp_dir(), 'mitsu-template-');
        $zip = new \ZipArchive;
        $zip->open($temporary, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Template Siswa" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $rows = [self::HEADERS, [1, 'CONTOH SISWA', '', 'MGB-2026-001', 'Laki-laki', '081234567890', '', '', '', '', '', 'BATANG, 01 JANUARI 2005', 'Alamat contoh', '2026-01-05', '', 'Perikanan', 'Masih di Indonesia', 'MGB', '2026', '001']];
        $xmlRows = '';
        foreach ($rows as $rowIndex => $row) {
            $cells = '';
            foreach ($row as $column => $cell) {
                $ref = $this->excelColumn($column + 1).($rowIndex + 1);
                $cells .= '<c r="'.$ref.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $cell, ENT_XML1).'</t></is></c>';
            }
            $xmlRows .= '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$xmlRows.'</sheetData></worksheet>');
        $zip->close();
        $response = response()->download($temporary, 'template-data-siswa.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);

        return $response->deleteFileAfterSend(true);
    }

    private function excelColumn(int $number): string
    {
        $column = '';
        while ($number > 0) {
            $number--;
            $column = chr(65 + ($number % 26)).$column;
            $number = intdiv($number, 26);
        }

        return $column;
    }
}
