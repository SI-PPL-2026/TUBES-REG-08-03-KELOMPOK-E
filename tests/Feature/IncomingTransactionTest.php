<?php

namespace Tests\Feature;

use App\Models\WastePrice;
use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncomingTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_incoming_form_starts_with_an_empty_zero_value_draft(): void
    {
        WasteType::create(['name' => 'Kardus', 'is_active' => true]);

        $this->get(route('incoming-transactions.create'))
            ->assertOk()
            ->assertSee('Pencatatan Barang Masuk')
            ->assertSee('Draf setoran')
            ->assertSee('0 kg')
            ->assertSee('Rp0')
            ->assertDontSee('Manajemen Pengguna')
            ->assertDontSee('Ibu Sari')
            ->assertDontSee('20 kg');

        $this->assertSame(0, WasteTransaction::where('direction', 'in')->count());
    }

    public function test_it_saves_multiple_incoming_items_using_rates_effective_on_the_transaction_date(): void
    {
        $cardboard = WasteType::create(['name' => 'Kardus', 'is_active' => true]);
        $paper = WasteType::create(['name' => 'HVS', 'is_active' => true]);
        $plastic = WasteType::create(['name' => 'Plastik putih bening', 'is_active' => true]);

        $this->addPrice($cardboard, 2500, 5, '2026-10-10');
        $this->addPrice($cardboard, 3000, 10, '2026-10-20');
        $this->addPrice($paper, 3000, 5, '2026-10-01');
        $this->addPrice($plastic, 4000, 5, '2026-10-01');

        $this->getJson(route('waste-types.quote', ['wasteType' => $cardboard->id, 'date' => '2026-10-15']))
            ->assertOk()
            ->assertExactJson(['unit_price' => 2500, 'discount_percent' => 5]);

        $this->post(route('incoming-transactions.store'), [
            'transaction_date' => '2026-10-15',
            'supplier_name' => 'Ibu Sari',
            'items' => [
                ['waste_type_id' => $cardboard->id, 'weight_kg' => 20],
                ['waste_type_id' => $paper->id, 'weight_kg' => 5],
                ['waste_type_id' => $plastic->id, 'weight_kg' => 8],
            ],
        ])->assertRedirect(route('incoming-transactions.index'));

        $items = WasteTransaction::where('direction', 'in')->orderBy('id')->get();
        $this->assertCount(3, $items);
        $this->assertCount(1, $items->pluck('batch_code')->unique());
        $this->assertSame(33.0, (float) $items->sum('weight_kg'));
        $this->assertSame(97000.0, (float) $items->sum('gross_amount'));
        $this->assertSame(4850.0, (float) $items->sum('discount_amount'));
        $this->assertSame(92150.0, (float) $items->sum('net_amount'));
        $this->assertSame('2500.00', $items[0]->unit_price);
        $this->assertSame('5.00', $items[0]->discount_percent);

        $this->get(route('incoming-transactions.index'))
            ->assertOk()
            ->assertSee('3 jenis')
            ->assertSee('33 kg')
            ->assertDontSee('33,000 kg')
            ->assertSee('92.150');
    }

    public function test_it_edits_and_deletes_the_whole_incoming_setoran_as_one_transaction(): void
    {
        $cardboard = WasteType::create(['name' => 'Kardus', 'is_active' => true]);
        $paper = WasteType::create(['name' => 'HVS', 'is_active' => true]);
        $plastic = WasteType::create(['name' => 'Plastik', 'is_active' => true]);
        $this->addPrice($cardboard, 1000, 0, '2026-10-01');
        $this->addPrice($paper, 2000, 0, '2026-10-01');
        $this->addPrice($plastic, 1500, 5, '2026-10-01');

        $this->post(route('incoming-transactions.store'), [
            'transaction_date' => '2026-10-15',
            'supplier_name' => 'Warga',
            'items' => [
                ['waste_type_id' => $cardboard->id, 'weight_kg' => 2],
                ['waste_type_id' => $paper->id, 'weight_kg' => 3],
            ],
        ])->assertRedirect();
        $items = WasteTransaction::where('direction', 'in')->orderBy('id')->get();
        $representative = $items->first();
        $cardboard->prices()->whereDate('effective_from', '2026-10-01')
            ->update(['buy_price' => 9999, 'discount_percent' => 25]);

        $this->get(route('incoming-transactions.edit', $representative))
            ->assertOk()
            ->assertSee('Ubah Setoran Barang Masuk')
            ->assertSee('items[0][weight_kg]', false);

        $this->put(route('incoming-transactions.update', $representative), [
            'transaction_date' => '2026-10-15',
            'supplier_name' => 'Ibu Sari',
            'items' => [
                ['id' => $items[0]->id, 'waste_type_id' => $cardboard->id, 'weight_kg' => 4],
                ['waste_type_id' => $plastic->id, 'weight_kg' => 1],
            ],
        ])->assertRedirect(route('incoming-transactions.index'));

        $updatedItems = WasteTransaction::where('direction', 'in')->orderBy('id')->get();
        $this->assertCount(2, $updatedItems);
        $this->assertSame('1000.00', $updatedItems[0]->unit_price);
        $this->assertSame('4000.00', $updatedItems[0]->net_amount);
        $this->assertSame('1425.00', $updatedItems[1]->net_amount);
        $this->assertSame('Ibu Sari', $updatedItems[0]->supplier_name);
        $this->assertSame($updatedItems[0]->batch_code, $updatedItems[1]->batch_code);

        $this->delete(route('incoming-transactions.destroy', $updatedItems[0]))
            ->assertRedirect(route('incoming-transactions.index'));
        $this->assertSame(0, WasteTransaction::where('direction', 'in')->count());
    }

    public function test_it_rejects_non_positive_weights_and_duplicate_types_in_one_setoran(): void
    {
        $type = WasteType::create(['name' => 'Kardus', 'is_active' => true]);

        $this->from(route('incoming-transactions.create'))
            ->post(route('incoming-transactions.store'), [
                'transaction_date' => '2026-10-15',
                'items' => [
                    ['waste_type_id' => $type->id, 'weight_kg' => 0],
                    ['waste_type_id' => $type->id, 'weight_kg' => 2],
                ],
            ])
            ->assertRedirect(route('incoming-transactions.create'))
            ->assertSessionHasErrors(['items.0.weight_kg', 'items.1.waste_type_id']);

        $this->assertSame(0, WasteTransaction::where('direction', 'in')->count());
    }

    private function addPrice(WasteType $type, float $price, float $discount, string $effectiveFrom): void
    {
        WastePrice::create([
            'waste_type_id' => $type->id,
            'buy_price' => $price,
            'discount_percent' => $discount,
            'effective_from' => $effectiveFrom,
        ]);
    }
}
