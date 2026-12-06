<?php

namespace Tests\Feature;

use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_month_and_waste_type_filters_update_the_sales_recap_and_totals(): void
    {
        $cardboard = WasteType::create(['name' => 'Kardus']);
        $glass = WasteType::create(['name' => 'Beling']);
        $this->createTransaction($cardboard, 'out', 2.5, 2000, 10, '2026-10-12');
        $this->createTransaction($glass, 'out', 3, 1000, 0, '2026-10-15');
        $this->createTransaction($cardboard, 'out', 10, 1500, 0, '2026-11-01');
        $this->createTransaction($cardboard, 'in', 50, 9000, 0, '2026-10-20');

        $filtered = $this->get(route('reports.index', [
            'month' => '2026-10',
            'waste_type_id' => $cardboard->id,
            'direction' => 'in',
            'grouping' => 'daily',
            'tab' => 'transactions',
        ]))
            ->assertOk()
            ->assertSee('Laporan dan Rekapitulasi')
        ->assertSee('topbar-title">Laporan dan Rekapitulasi', false)
            ->assertSee('Kardus')
            ->assertSee('4.500')
            ->assertSee('2,5')
            ->assertDontSee('Ekspor Excel')
            ->assertDontSee('Unduh PDF')
            ->assertDontSee('Rincian transaksi');

        $this->assertSame([
            'month' => '2026-10',
            'waste_type_id' => $cardboard->id,
            'direction' => 'out',
            'grouping' => 'monthly',
            'tab' => 'types',
        ], $filtered->viewData('filters'));
        $this->assertSame(1, $filtered->viewData('summary')['transaction_count']);
        $this->assertSame(2.5, $filtered->viewData('summary')['total_weight']);
        $this->assertSame(4500.0, $filtered->viewData('summary')['net_total']);
        $this->assertSame(['Kardus'], $filtered->viewData('recapRows')->pluck('name')->all());

        $monthly = $this->get(route('reports.index', ['month' => '2026-10']))
            ->assertOk();
        $this->assertSame(2, $monthly->viewData('summary')['transaction_count']);
        $this->assertSame(5.5, $monthly->viewData('summary')['total_weight']);
        $this->assertSame(7500.0, $monthly->viewData('summary')['net_total']);
    }

    public function test_pbi_19_and_pbi_20_exports_remain_unavailable(): void
    {
        $this->get('/laporan/ekspor/excel')->assertNotFound();
        $this->get('/laporan/ekspor/pdf')->assertNotFound();
        $this->get('/transaksi/1/nota')->assertNotFound();
    }

    private function createTransaction(
        WasteType $type,
        string $direction,
        float $weight,
        float $price,
        float $discountPercent,
        string $date,
    ): void {
        $gross = round($weight * $price, 2);
        $discount = round($gross * $discountPercent / 100, 2);

        WasteTransaction::create([
            'direction' => $direction,
            'batch_code' => (string) Str::uuid(),
            'buyer_name' => $direction === 'out' ? 'Pak Nono' : null,
            'supplier_name' => $direction === 'in' ? 'Warga' : null,
            'waste_type_id' => $type->id,
            'waste_type_name' => $type->name,
            'weight_kg' => $weight,
            'unit_price' => $price,
            'discount_percent' => $discountPercent,
            'gross_amount' => $gross,
            'discount_amount' => $discount,
            'net_amount' => round($gross - $discount, 2),
            'transaction_date' => $date,
        ]);
    }
}
