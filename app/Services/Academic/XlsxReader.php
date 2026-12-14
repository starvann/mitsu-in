<?php

namespace App\Services\Academic;

use RuntimeException;
use ZipArchive;

/**
 * Pembaca XLSX minimal tanpa dependensi eksternal.
 *
 * Hanya membaca sheet pertama dan mendukung shared string, inline string,
 * angka, boolean, serta sel kosong. Batas baris diterapkan oleh pemanggil.
 */
class XlsxReader
{
    public const MAX_ROWS = 10000;

    public function rows(string $path): array
    {
        if (! is_file($path) || filesize($path) > 10 * 1024 * 1024) {
            throw new RuntimeException('Berkas Excel tidak dapat dibaca.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas Excel tidak dapat dibaca.');
        }

        try {
            $shared = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $shared = $this->sharedStrings($sharedXml);
            }

            $sheet = $zip->getFromName($this->firstSheetName($zip));
            if ($sheet === false) {
                throw new RuntimeException('Sheet pertama pada berkas Excel tidak ditemukan.');
            }

            return $this->parseSheet($sheet, $shared);
        } finally {
            $zip->close();
        }
    }

    private function firstSheetName(ZipArchive $zip): string
    {
        if ($zip->locateName('xl/worksheets/sheet1.xml') !== false) {
            return 'xl/worksheets/sheet1.xml';
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name && preg_match('~^xl/worksheets/sheet\d+\.xml$~', $name)) {
                return $name;
            }
        }

        throw new RuntimeException('Sheet pertama pada berkas Excel tidak ditemukan.');
    }

    private function sharedStrings(string $xml): array
    {
        $doc = $this->loadXml($xml);
        $strings = [];

        foreach ($doc->si as $item) {
            $text = '';

            if (isset($item->t)) {
                $text .= (string) $item->t;
            }

            foreach ($item->r as $run) {
                $text .= (string) $run->t;
            }

            $strings[] = $text;
        }

        return $strings;
    }

    private function parseSheet(string $xml, array $shared): array
    {
        $doc = $this->loadXml($xml);
        $rows = [];

        foreach ($doc->sheetData->row as $row) {
            if (count($rows) >= self::MAX_ROWS) {
                break;
            }

            $cells = [];
            $maxColumn = -1;

            foreach ($row->c as $cell) {
                $column = $this->columnIndex((string) $cell['r']);
                $maxColumn = max($maxColumn, $column);
                $cells[$column] = $this->cellValue($cell, $shared);
            }

            if ($maxColumn < 0) {
                $rows[] = [];

                continue;
            }

            $line = [];
            for ($i = 0; $i <= $maxColumn; $i++) {
                $line[$i] = $cells[$i] ?? '';
            }

            $rows[] = $line;
        }

        return $rows;
    }

    private function cellValue($cell, array $shared): string
    {
        $type = (string) $cell['t'];

        if ($type === 's') {
            $index = (int) $cell->v;

            return $shared[$index] ?? '';
        }

        if ($type === 'inlineStr') {
            $text = '';
            if (isset($cell->is->t)) {
                $text .= (string) $cell->is->t;
            }
            foreach ($cell->is->r as $run) {
                $text .= (string) $run->t;
            }

            return $text;
        }

        return (string) $cell->v;
    }

    private function columnIndex(string $reference): int
    {
        if (! preg_match('/^([A-Z]+)/', strtoupper($reference), $match)) {
            return 0;
        }

        $index = 0;
        foreach (str_split($match[1]) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private function loadXml(string $xml): \SimpleXMLElement
    {
        $doc = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);

        if ($doc === false) {
            throw new RuntimeException('Berkas Excel tidak dapat dibaca.');
        }

        return $doc;
    }
}
