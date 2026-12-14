<?php

namespace Tests\Unit;

use App\Services\Academic\XlsxReader;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class XlsxReaderTest extends TestCase
{
    public function test_it_reads_shared_strings_and_numbers_from_first_sheet(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx_').'.xlsx';
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);

        $zip->addFromString('xl/sharedStrings.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <si><t>Nama Lengkap</t></si>
  <si><t>NIS</t></si>
  <si><t>Budi Santoso</t></si>
</sst>
XML);

        $zip->addFromString('xl/worksheets/sheet1.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>
    <row r="1">
      <c r="A1" t="s"><v>0</v></c>
      <c r="B1" t="s"><v>1</v></c>
      <c r="C1" t="inlineStr"><is><t>Kelas</t></is></c>
    </row>
    <row r="2">
      <c r="A2" t="s"><v>2</v></c>
      <c r="B2"><v>12345</v></c>
      <c r="C2" t="inlineStr"><is><t>Agustus 2026</t></is></c>
    </row>
  </sheetData>
</worksheet>
XML);

        $zip->close();

        $rows = (new XlsxReader)->rows($path);

        $this->assertSame(['Nama Lengkap', 'NIS', 'Kelas'], $rows[0]);
        $this->assertSame(['Budi Santoso', '12345', 'Agustus 2026'], $rows[1]);

        @unlink($path);
    }
}
