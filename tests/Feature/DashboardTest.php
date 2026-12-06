<?php

namespace Tests\Feature;

use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_starts_with_zero_totals_when_there_are_no_transactions(): void
    {
        WasteType::create(['name' => 'Kardus', 'is_active' => true]);

        $response = $this->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Total sampah terkumpul')
            ->assertSee('0 kg')
            ->assertSee('Rp0')
            ->assertSee('Kardus')
            ->assertViewHas('stats', fn (array $stats): bool => $stats['transaction_count'] === 0
                && $stats['total_weight'] === 0.0
                && $stats['total_net'] === 0.0)
            ->assertViewHas('weeklyWeights', fn ($weeks): bool => $weeks->sum('weight') === 0.0);
    }

    public function test_dashboard_summarizes_outgoing_transactions_for_the_selected_month(): void
    {
        $cardboard = WasteType::create(['name' => 'Kardus', 'is_active' => true]);
        $paper = WasteType::create(['name' => 'HVS', 'is_active' => true]);

        $this->createTransaction($cardboard, 'out', '2026-10-03', 10, 2500);
        $this->createTransaction($paper, 'out', '2026-10-15', 4, 1000);
        $this->createTransaction($cardboard, 'in', '2026-10-10', 80, 0);
        $this->createTransaction($cardboard, 'out', '2026-09-10', 2, 2000);

        $response = $this->get(route('dashboard', ['month' => '2026-10']));

        $response->assertOk()
            ->assertSee('Oktober 2026')
            ->assertViewHas('stats', fn (array $stats): bool => $stats['transaction_count'] === 2
                && $stats['type_count'] === 2
                && $stats['total_weight'] === 14.0
                && $stats['total_net'] === 29000.0)
            ->assertViewHas('weeklyWeights', fn ($weeks): bool => $weeks[0]['weight'] === 10.0
                && $weeks[2]['weight'] === 4.0)
            ->assertViewHas('popularType', fn (?array $type): bool => $type !== null
                && $type['name'] === 'Kardus'
                && $type['total_weight'] === 10.0);
    }

    public function test_dashboard_export_downloads_the_selected_month_recap(): void
    {
        $type = WasteType::create(['name' => '=2+2', 'is_active' => true]);
        $this->createTransaction($type, 'out', '2026-10-03', 3, 1500);
        $this->createTransaction($type, 'out', '2026-11-03', 7, 1500);

        $response = $this->get(route('dashboard.export', ['month' => '2026-10']));

        $response->assertOk()
            ->assertDownload('rekap-jenis-sampah-2026-10.csv');

        $csv = $response->streamedContent();
        $lines = array_values(array_filter(explode("\n", ltrim($csv, "\xEF\xBB\xBF"))));
        $this->assertSame(
            ['Jenis sampah', 'Jumlah transaksi', 'Total berat (kg)', 'Nilai bersih (Rp)'],
            str_getcsv($lines[1], ';', '"', '\\'),
        );
        $this->assertSame(["'=2+2", '1', '3,000', '4.500,00'], str_getcsv($lines[2], ';', '"', '\\'));
        $this->assertSame(['Total bulan ini', '1', '3,000', '4.500,00'], str_getcsv($lines[3], ';', '"', '\\'));
        $this->assertStringNotContainsString('7,000', $csv);
    }

    private function createTransaction(WasteType $type, string $direction, string $date, float $weight, float $price): WasteTransaction
    {
        $grossAmount = $weight * $price;

        return WasteTransaction::create([
            'direction' => $direction,
            'waste_type_id' => $type->id,
            'waste_type_name' => $type->name,
            'supplier_name' => $direction === 'in' ? 'Pemasok' : null,
            'buyer_name' => $direction === 'out' ? 'Pembeli' : null,
            'weight_kg' => $weight,
            'unit_price' => $price,
            'discount_percent' => 0,
            'gross_amount' => $grossAmount,
            'discount_amount' => 0,
            'net_amount' => $grossAmount,
            'transaction_date' => $date,
        ]);
    }
}
