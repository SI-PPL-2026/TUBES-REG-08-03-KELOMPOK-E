<?php

namespace App\Services;

use App\Models\WasteTransaction;
use RuntimeException;

class ReportFileBuilder
{
    public function excel(array $report): string
    {
        $recapHeaders = $report['filters']['grouping'] === 'daily'
            ? ['Tanggal', 'Transaksi', 'Berat (kg)', 'Nilai kotor (Rp)', 'Potongan (Rp)', 'Nilai bersih (Rp)', 'Keterangan']
            : ['Jenis barang', 'Transaksi', 'Berat (kg)', 'Nilai kotor (Rp)', 'Potongan (Rp)', 'Nilai bersih (Rp)', 'Keterangan'];
        $recapNotes = $this->recapNotes($report);
        $recapRows = [
            ['KSM Kedung randu'],
            ['Laporan dan Rekapitulasi'],
            ['Periode laporan', $report['monthLabel']],
            ['Jenis barang', $report['selectedType']?->name ?? 'Semua jenis barang'],
            ['Arus barang', $report['directionLabel']],
            ['Jumlah transaksi', $report['summary']['transaction_count']],
            ['Total berat (kg)', $report['summary']['total_weight']],
            ['Nilai kotor (Rp)', $report['summary']['gross_total']],
            ['Total potongan (Rp)', $report['summary']['discount_total']],
            ['Nilai bersih (Rp)', $report['summary']['net_total']],
            [],
            $recapHeaders,
        ];

        foreach ($report['recapRows'] as $row) {
            $recapRows[] = [
                $report['filters']['grouping'] === 'daily' ? $row['period'] : $row['name'],
                $row['transaction_count'],
                $row['total_weight'],
                $row['gross_total'],
                $row['discount_total'],
                $row['net_total'],
                $recapNotes[$report['filters']['grouping'] === 'daily'
                    ? $row['period']
                    : $row['name']] ?? '',
            ];
        }

        $transactionRows = [[
            'No',
            'Tanggal',
            'Nama Pembeli',
            'Jenis Sampah',
            'Berat (kg)',
            'Harga Satuan (Rp)',
            'Potongan (%)',
            'Total Bersih (Rp)',
            'Keterangan',
        ]];

        foreach ($report['allTransactions'] as $index => $transaction) {
            $transactionRows[] = $this->transactionRow($transaction, $index + 1);
        }

        return $this->zipStored([
            '[Content_Types].xml' => $this->contentTypesXml(),
            '_rels/.rels' => $this->rootRelationshipsXml(),
            'xl/workbook.xml' => $this->workbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelationshipsXml(),
            'xl/worksheets/sheet1.xml' => $this->worksheetXml($recapRows),
            'xl/worksheets/sheet2.xml' => $this->worksheetXml($transactionRows),
        ]);
    }

    private function recapNotes(array $report): array
    {
        $notes = [];

        foreach ($report['allTransactions'] as $transaction) {
            $key = $report['filters']['grouping'] === 'daily'
                ? $transaction->transaction_date->toDateString()
                : $transaction->waste_type_name;

            if ($transaction->notes) {
                $notes[$key][] = $transaction->notes;
            }
        }

        foreach ($notes as $key => $values) {
            $notes[$key] = implode('; ', array_unique($values));
        }

        return $notes;
    }

    public function pdf(array $report): string
    {
        $detailLines = [];
        foreach ($report['allTransactions'] as $transaction) {
            $detailLines[] = sprintf(
                '%s | %s | %s | %s | %s kg | Rp%s | Rp%s | Rp%s',
                $transaction->transaction_date->format('d/m/Y'),
                $transaction->direction === 'in' ? 'Masuk' : 'Keluar',
                $transaction->direction === 'in' ? ($transaction->supplier_name ?: '-') : ($transaction->buyer_name ?: '-'),
                $transaction->waste_type_name,
                $this->number((float) $transaction->weight_kg, 3),
                $this->number((float) $transaction->gross_amount),
                $this->number((float) $transaction->discount_amount),
                $this->number((float) $transaction->net_amount),
            );
        }

        $summaryLines = [
            'LAPORAN DAN REKAPITULASI',
            'Periode: '.$report['monthLabel'],
            'Jenis barang: '.($report['selectedType']?->name ?? 'Semua jenis barang'),
            'Arus barang: '.$report['directionLabel'],
            'Transaksi: '.$report['summary']['transaction_count']
                .' | Berat: '.$this->number($report['summary']['total_weight'], 3).' kg',
            'Nilai kotor: Rp'.$this->number($report['summary']['gross_total'])
                .' | Potongan: Rp'.$this->number($report['summary']['discount_total'])
                .' | Bersih: Rp'.$this->number($report['summary']['net_total']),
            '',
            'RINCIAN TRANSAKSI',
            'Tanggal | Arus | Pembeli/pemasok | Jenis barang | Berat | Nilai kotor | Potongan | Nilai bersih',
            ...($detailLines ?: ['Tidak ada transaksi pada filter ini.']),
        ];

        $pages = array_chunk($summaryLines, 52);

        return $this->pdfDocument($pages);
    }

    private function transactionRow(WasteTransaction $transaction, int $number): array
    {
        return [
            $number,
            $transaction->transaction_date->format('Y-m-d'),
            $transaction->buyer_name ?? '',
            $transaction->waste_type_name,
            (float) $transaction->weight_kg,
            (float) $transaction->unit_price,
            (float) $transaction->discount_percent,
            (float) $transaction->net_amount,
            $transaction->notes ?? '',
        ];
    }

    private function worksheetXml(array $rows): string
    {
        $sheetData = '';

        foreach ($rows as $rowIndex => $row) {
            $number = $rowIndex + 1;
            $cells = '';

            foreach (array_values($row) as $columnIndex => $value) {
                $reference = $this->columnName($columnIndex + 1).$number;
                if (is_int($value) || is_float($value)) {
                    $cells .= '<c r="'.$reference.'"><v>'.(string) $value.'</v></c>';
                } else {
                    $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $cells .= '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
                }
            }

            $sheetData .= '<row r="'.$number.'">'.$cells.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$sheetData.'</sheetData></worksheet>';
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $name = chr(65 + $remainder).$name;
            $number = intdiv($number - 1, 26);
        }

        return $name;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private function rootRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Rekap" sheetId="1" r:id="rId1"/>'
            .'<sheet name="Transaksi" sheetId="2" r:id="rId2"/></sheets></workbook>';
    }

    private function workbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .'</Relationships>';
    }

    private function zipStored(array $files): string
    {
        $body = '';
        $centralDirectory = '';
        $fileCount = 0;

        foreach ($files as $name => $contents) {
            $nameLength = strlen($name);
            $size = strlen($contents);
            $crc = crc32($contents);
            $offset = strlen($body);
            $localHeader = pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 0, 0, 0, $crc, $size, $size, $nameLength, 0);
            $body .= $localHeader.$name.$contents;

            $centralDirectory .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                0,
                0,
                0,
                $crc,
                $size,
                $size,
                $nameLength,
                0,
                0,
                0,
                0,
                0,
                $offset,
            ).$name;
            $fileCount++;
        }

        $end = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $fileCount,
            $fileCount,
            strlen($centralDirectory),
            strlen($body),
            0,
        );

        return $body.$centralDirectory.$end;
    }

    private function pdfDocument(array $pages): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $pageReferences = [];

        foreach ($pages as $index => $lines) {
            $pageId = 4 + ($index * 2);
            $contentId = $pageId + 1;
            $pageReferences[] = $pageId.' 0 R';
            $stream = "BT\n/F1 8 Tf\n42 800 Td\n11 TL\n";

            foreach ($lines as $lineIndex => $line) {
                $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $line);
                if ($encoded === false) {
                    throw new RuntimeException('Teks laporan tidak dapat dikonversi untuk berkas PDF.');
                }
                $encoded = substr($encoded, 0, 150);
                $encoded = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
                $stream .= ($lineIndex === 0 ? '' : "T*\n").'('.$encoded.") Tj\n";
            }

            $stream .= 'ET';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageReferences).'] /Count '.count($pageReferences).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($id = 1; $id <= count($objects); $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    private function number(float $value, int $decimals = 0): string
    {
        return number_format($value, $decimals, ',', '.');
    }
}
