<?php

namespace Tests\Feature;

use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_opens_the_dashboard_without_a_login_page(): void
    {
        $this->get('/')
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Pencatatan barang masuk')
            ->assertSee('Pencatatan barang keluar')
            ->assertSee('Pengelolaan data barang')
            ->assertSee('Total berat keluar')
            ->assertSee('Total penjualan bersih')
            ->assertSee('data-dashboard-total-sales>0,00', false)
            ->assertSee(route('dashboard.summary'), false)
            ->assertSee('dashboard-summary.js')
            ->assertDontSee('Total sampah terkumpul')
            ->assertDontSee('Unduh laporan')
            ->assertDontSee('login');

        $this->getJson(route('dashboard.summary'))
            ->assertOk()
            ->assertJson(['total_weight' => 0, 'total_sales' => 0]);
    }

    public function test_dashboard_sums_all_outgoing_weight_and_net_sales_excluding_incoming(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->createTransaction($type, 'out', 2.5, 2500, 4);
        $this->createTransaction($type, 'out', 3, 1500, 0);
        $this->createTransaction($type, 'in', 50, 9000, 0);

        $response = $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('5,5')
            ->assertSee('data-dashboard-total-sales>10.500,00', false);

        $summary = $response->viewData('summary');
        $this->assertSame(5.5, (float) $summary->total_weight);
        $this->assertSame(10500.0, (float) $summary->total_sales);

        $this->getJson(route('dashboard.summary'))
            ->assertOk()
            ->assertJson(['total_weight' => 5.5, 'total_sales' => 10500]);
    }

    private function createTransaction(WasteType $type, string $direction, float $weight, float $price, float $discountPercent): void
    {
        $gross = round($weight * $price, 2);
        $discount = round($gross * $discountPercent / 100, 2);

        WasteTransaction::create([
            'direction' => $direction,
            'batch_code' => (string) \Illuminate\Support\Str::uuid(),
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
            'transaction_date' => today()->toDateString(),
        ]);
    }
}
