<?php

namespace Tests\Feature;

use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_starts_with_zero_totals_and_keeps_master_types_visible(): void
    {
        WasteType::create(['name' => 'Kardus', 'is_active' => true]);

        $this->get(route('reports.index', ['month' => '2026-10']))
            ->assertOk()
            ->assertSee('Laporan dan Rekapitulasi')
            ->assertSee('Kardus')
            ->assertSee('Rp0')
            ->assertViewHas('summary', fn (array $summary): bool => $summary['transaction_count'] === 0
                && $summary['total_weight'] === 0.0
                && $summary['gross_total'] === 0.0
                && $summary['discount_total'] === 0.0
                && $summary['net_total'] === 0.0);
    }

    public function test_report_filters_month_type_and_direction_for_summary_and_rows(): void
    {
        $cardboard = WasteType::create(['name' => 'Kardus', 'is_active' => true]);
        $paper = WasteType::create(['name' => 'HVS', 'is_active' => true]);

        $this->createTransaction($cardboard, 'out', '2026-10-03', 10, 2500, 10, 'outgoing-1');
        $this->createTransaction($paper, 'out', '2026-10-03', 2, 1000, 0, 'outgoing-1');
        $this->createTransaction($cardboard, 'in', '2026-10-10', 5, 800, 0, 'incoming-1');
        $this->createTransaction($cardboard, 'out', '2026-09-10', 7, 1500, 0, 'outgoing-2');

        $this->get(route('reports.index', [
            'month' => '2026-10',
            'waste_type_id' => $cardboard->id,
            'direction' => 'out',
        ]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['transaction_count'] === 1
                && $summary['total_weight'] === 10.0
                && $summary['gross_total'] === 25000.0
                && $summary['discount_total'] === 2500.0
                && $summary['net_total'] === 22500.0)
            ->assertViewHas('recapRows', fn ($rows): bool => $rows->count() === 1
                && $rows[0]['name'] === 'Kardus'
                && $rows[0]['transaction_count'] === 1);
    }

    public function test_report_can_group_daily_and_open_transaction_details(): void
    {
        $type = WasteType::create(['name' => 'Kardus', 'is_active' => true]);
        $this->createTransaction($type, 'in', '2026-10-03', 4, 1000, 0, 'incoming-1');

        $this->get(route('reports.index', [
            'month' => '2026-10',
            'direction' => 'in',
            'grouping' => 'daily',
            'tab' => 'types',
        ]))
            ->assertOk()
            ->assertSee('Rekap per hari')
            ->assertViewHas('recapRows', fn ($rows): bool => $rows->count() === 1
                && $rows[0]['period'] === '2026-10-03'
                && $rows[0]['total_weight'] === 4.0);

        $this->get(route('reports.index', [
            'month' => '2026-10',
            'direction' => 'in',
            'tab' => 'transactions',
        ]))
            ->assertOk()
            ->assertSee('Rincian transaksi')
            ->assertSee('Masuk')
            ->assertSee('Kardus');
    }

    public function test_report_exports_valid_xlsx_and_pdf_documents(): void
    {
        $type = WasteType::create(['name' => 'Kardus', 'is_active' => true]);
        $this->createTransaction($type, 'out', '2026-10-03', 3, 1500, 0, 'outgoing-1');
        $filters = ['month' => '2026-10', 'direction' => 'out'];

        $excel = $this->get(route('reports.excel', $filters));
        $excel->assertOk()->assertDownload('laporan-rekap-2026-10.xlsx');
        $xlsx = $excel->streamedContent();
        $this->assertStringStartsWith("PK\x03\x04", $xlsx);
        $entries = $this->storedZipEntries($xlsx);
        $this->assertArrayHasKey('xl/workbook.xml', $entries);
        $this->assertArrayHasKey('xl/worksheets/sheet1.xml', $entries);
        $this->assertArrayHasKey('xl/worksheets/sheet2.xml', $entries);
        $this->assertStringContainsString('Kardus', $entries['xl/worksheets/sheet1.xml']);

        $pdf = $this->get(route('reports.pdf', $filters));
        $pdf->assertOk()->assertDownload('laporan-rekap-2026-10.pdf');
        $pdfContent = $pdf->streamedContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfContent);
        $this->assertStringContainsString('LAPORAN DAN REKAPITULASI', $pdfContent);
        $this->assertStringContainsString('Kardus', $pdfContent);
        $this->assertStringEndsWith('%%EOF', $pdfContent);
        $xrefPosition = (int) substr($pdfContent, strrpos($pdfContent, "startxref\n") + 10);
        $this->assertSame("xref\n", substr($pdfContent, $xrefPosition, 5));
    }

    private function storedZipEntries(string $archive): array
    {
        $endOffset = strrpos($archive, "PK\x05\x06");
        $this->assertNotFalse($endOffset);
        $entryCount = unpack('vcount', substr($archive, $endOffset + 10, 2))['count'];
        $centralOffset = unpack('Voffset', substr($archive, $endOffset + 16, 4))['offset'];
        $entries = [];

        for ($entry = 0; $entry < $entryCount; $entry++) {
            $this->assertSame("PK\x01\x02", substr($archive, $centralOffset, 4));
            $nameLength = unpack('vlength', substr($archive, $centralOffset + 28, 2))['length'];
            $extraLength = unpack('vlength', substr($archive, $centralOffset + 30, 2))['length'];
            $commentLength = unpack('vlength', substr($archive, $centralOffset + 32, 2))['length'];
            $localOffset = unpack('Voffset', substr($archive, $centralOffset + 42, 4))['offset'];
            $name = substr($archive, $centralOffset + 46, $nameLength);

            $this->assertSame("PK\x03\x04", substr($archive, $localOffset, 4));
            $localNameLength = unpack('vlength', substr($archive, $localOffset + 26, 2))['length'];
            $localExtraLength = unpack('vlength', substr($archive, $localOffset + 28, 2))['length'];
            $contentsOffset = $localOffset + 30 + $localNameLength + $localExtraLength;
            $contentsLength = unpack('Vlength', substr($archive, $centralOffset + 24, 4))['length'];
            $expectedCrc = unpack('Vcrc', substr($archive, $centralOffset + 16, 4))['crc'];
            $contents = substr($archive, $contentsOffset, $contentsLength);

            $this->assertSame($contentsLength, strlen($contents));
            $this->assertSame(sprintf('%u', $expectedCrc), sprintf('%u', crc32($contents)));
            $entries[$name] = $contents;
            $centralOffset += 46 + $nameLength + $extraLength + $commentLength;
        }

        return $entries;
    }

    private function createTransaction(
        WasteType $type,
        string $direction,
        string $date,
        float $weight,
        float $price,
        float $discountPercent,
        string $batchCode,
    ): WasteTransaction {
        $grossAmount = round($weight * $price, 2);
        $discountAmount = round($grossAmount * $discountPercent / 100, 2);

        return WasteTransaction::create([
            'direction' => $direction,
            'batch_code' => $batchCode,
            'supplier_name' => $direction === 'in' ? 'Pemasok' : null,
            'buyer_name' => $direction === 'out' ? 'Pembeli' : null,
            'waste_type_id' => $type->id,
            'waste_type_name' => $type->name,
            'weight_kg' => $weight,
            'unit_price' => $price,
            'discount_percent' => $discountPercent,
            'gross_amount' => $grossAmount,
            'discount_amount' => $discountAmount,
            'net_amount' => $grossAmount - $discountAmount,
            'transaction_date' => $date,
        ]);
    }
}
