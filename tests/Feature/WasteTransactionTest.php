<?php

namespace Tests\Feature;

use App\Models\WastePrice;
use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WasteTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_waste_type_with_reference_price_and_default_discount(): void
    {
        $this->post(route('waste-types.store'), [
            'name' => 'Plastik',
            'is_active' => 1,
            'buy_price' => 2500,
            'discount_percent' => 4,
        ])->assertRedirect(route('waste-types.index'));

        $type = WasteType::sole();
        $this->assertDatabaseHas('waste_prices', [
            'waste_type_id' => $type->id,
            'buy_price' => 2500,
            'discount_percent' => 4,
        ]);
        $this->get(route('waste-types.index'))
            ->assertOk()
            ->assertSee('Rp2.500')
            ->assertSee('4,00%');
    }

    public function test_waste_type_name_must_be_present_and_unique(): void
    {
        WasteType::create(['name' => 'Kardus']);

        $this->from(route('waste-types.create'))
            ->post(route('waste-types.store'), [
                'name' => 'Kardus',
                'is_active' => 1,
                'buy_price' => 2000,
                'discount_percent' => 0,
            ])
            ->assertRedirect(route('waste-types.create'))
            ->assertSessionHasErrors('name');

        $this->post(route('waste-types.store'), [
            'name' => '',
            'is_active' => 1,
            'buy_price' => 2000,
            'discount_percent' => 0,
        ])->assertSessionHasErrors('name');
    }

    public function test_master_price_changes_do_not_change_saved_transaction_values(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        WastePrice::create([
            'waste_type_id' => $type->id,
            'buy_price' => 2000,
            'discount_percent' => 5,
            'effective_from' => today()->subDay(),
        ]);
        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => today()->toDateString(),
            'waste_type_id' => $type->id,
            'weight_kg' => 10,
            'unit_price' => 2000,
            'discount_percent' => 5,
        ])->assertRedirect();
        $transaction = WasteTransaction::sole();

        $this->put(route('waste-types.update', $type), [
            'name' => 'Kardus',
            'is_active' => 1,
            'buy_price' => 3000,
            'discount_percent' => 7,
        ])->assertRedirect(route('waste-types.index'));

        $this->assertSame('2000.00', $transaction->fresh()->unit_price);
        $this->assertSame('5.00', $transaction->fresh()->discount_percent);
        $this->assertSame('19000.00', $transaction->fresh()->net_amount);
    }

    public function test_master_price_is_returned_for_default_transaction_form_values(): void
    {
        $type = WasteType::create(['name' => 'Beling']);
        WastePrice::create([
            'waste_type_id' => $type->id,
            'buy_price' => 3500,
            'discount_percent' => 4,
            'effective_from' => today(),
        ]);

        $this->getJson(route('waste-types.quote', $type))
            ->assertOk()
            ->assertExactJson(['unit_price' => 3500, 'discount_percent' => 4]);
    }

    public function test_outgoing_transaction_calculates_and_displays_the_net_amount(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'waste_type_id' => $type->id,
            'weight_kg' => 10,
            'unit_price' => 2500,
            'discount_percent' => 4,
            'notes' => 'Kardus tebal',
        ])->assertRedirect();

        $transaction = WasteTransaction::sole();
        $this->assertSame('out', $transaction->direction);
        $this->assertSame('24000.00', $transaction->net_amount);
        $this->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Pak Nono')
            ->assertSee('Rp24.000');
    }

    public function test_non_positive_weight_is_rejected(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->from(route('transactions.create'))
            ->post(route('transactions.store'), [
                'buyer_name' => 'Pak Nono',
                'transaction_date' => '2026-10-15',
                'waste_type_id' => $type->id,
                'weight_kg' => 0,
                'unit_price' => 2500,
                'discount_percent' => 0,
            ])
            ->assertRedirect(route('transactions.create'))
            ->assertSessionHasErrors('weight_kg');

        $this->assertSame(0, WasteTransaction::count());
    }

    public function test_outgoing_transaction_can_be_edited_and_deleted(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'waste_type_id' => $type->id,
            'weight_kg' => 10,
            'unit_price' => 2000,
            'discount_percent' => 5,
        ]);
        $transaction = WasteTransaction::sole();

        $this->put(route('transactions.update', $transaction), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-16',
            'waste_type_id' => $type->id,
            'weight_kg' => 6,
            'unit_price' => 2000,
            'discount_percent' => 0,
        ])->assertRedirect(route('transactions.show', $transaction));
        $this->assertSame('12000.00', $transaction->fresh()->net_amount);

        $this->delete(route('transactions.destroy', $transaction))
            ->assertRedirect(route('transactions.index'));
        $this->assertDatabaseMissing('waste_transactions', ['id' => $transaction->id]);
    }

    public function test_optional_incoming_transactions_do_not_block_outgoing_records(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->post(route('incoming-transactions.store'), [
            'transaction_date' => '2026-10-14',
            'supplier_name' => 'Warga',
            'waste_type_id' => $type->id,
            'weight_kg' => 5,
            'notes' => 'Setoran tambahan',
        ])->assertRedirect(route('incoming-transactions.index'));

        $incoming = WasteTransaction::where('direction', 'in')->sole();
        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'waste_type_id' => $type->id,
            'weight_kg' => 2,
            'unit_price' => 2000,
            'discount_percent' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('waste_transactions', ['id' => $incoming->id, 'direction' => 'in']);
        $this->assertDatabaseHas('waste_transactions', ['direction' => 'out', 'buyer_name' => 'Pak Nono']);
    }

    public function test_main_pages_are_available_without_login_and_archived_type_keeps_history(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'waste_type_id' => $type->id,
            'weight_kg' => 10,
            'unit_price' => 2000,
            'discount_percent' => 5,
        ]);
        $transaction = WasteTransaction::sole();

        $this->put(route('waste-types.update', $type), [
            'name' => 'Kardus pilihan',
            'is_active' => 1,
            'buy_price' => 2500,
            'discount_percent' => 4,
        ])->assertRedirect(route('waste-types.index'));
        $this->delete(route('waste-types.destroy', $type->fresh()));
        $this->assertSoftDeleted('waste_types', ['id' => $type->id]);

        foreach ([
            route('dashboard'),
            route('waste-types.index'),
            route('waste-types.create'),
            route('transactions.index'),
            route('transactions.create'),
            route('incoming-transactions.index'),
            route('incoming-transactions.create'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Kardus');
    }
}
