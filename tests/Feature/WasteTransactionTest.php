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

    public function test_it_creates_a_goods_type_and_separate_effective_dated_price(): void
    {
        $this->post(route('waste-types.store'), [
            'name' => 'Plastik',
            'unit' => 'kg',
            'is_active' => 1,
        ])->assertRedirect();

        $type = WasteType::sole();
        $this->assertSame('kg', $type->unit);
        $this->assertSame(0, WastePrice::count());

        $this->post(route('waste-prices.store'), [
            'waste_type_id' => $type->id,
            'buy_price' => 2500,
            'discount_percent' => 4,
            'effective_from' => today()->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('waste_prices', [
            'waste_type_id' => $type->id,
            'buy_price' => 2500,
            'discount_percent' => 4,
        ]);
        $this->get(route('waste-types.index'))
            ->assertOk()
            ->assertSee('Pengelolaan Data Barang')
            ->assertSee('JS-001')
            ->assertSee('Plastik');
        $this->get(route('waste-prices.index'))
            ->assertOk()
            ->assertSee('Harga Barang')
            ->assertSee('Rp2.500')
            ->assertSee('4,00%');
    }

    public function test_waste_type_name_must_be_present_and_unique(): void
    {
        WasteType::create(['name' => 'Kardus']);

        $this->from(route('waste-types.create'))
            ->post(route('waste-types.store'), [
                'name' => 'Kardus',
                'unit' => 'kg',
                'is_active' => 1,
            ])
            ->assertRedirect(route('waste-types.create'))
            ->assertSessionHasErrors('name');

        $this->post(route('waste-types.store'), [
            'name' => '',
            'unit' => 'kg',
            'is_active' => 1,
        ])->assertSessionHasErrors('name');
    }

    public function test_goods_can_be_archived_and_restored_without_changing_transaction_history(): void
    {
        $type = WasteType::create(['name' => 'Kardus', 'unit' => 'kg']);
        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'items' => [[
                'waste_type_id' => $type->id,
                'weight_kg' => 2,
                'unit_price' => 1000,
                'discount_percent' => 0,
            ]],
        ]);
        $transaction = WasteTransaction::sole();

        $this->delete(route('waste-types.destroy', $type))
            ->assertRedirect();
        $this->assertSoftDeleted('waste_types', ['id' => $type->id]);
        $this->get(route('waste-types.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('Diarsipkan')
            ->assertSee('JS-001');

        $this->post(route('waste-types.restore', $type->id))
            ->assertRedirect();
        $this->assertDatabaseHas('waste_types', [
            'id' => $type->id,
            'name' => 'Kardus',
            'unit' => 'kg',
            'deleted_at' => null,
        ]);
        $this->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Kardus');
    }

    public function test_goods_price_history_uses_effective_dates_and_rejects_duplicate_dates(): void
    {
        $type = WasteType::create(['name' => 'Kardus', 'unit' => 'kg']);
        $firstDate = '2026-10-01';
        $this->post(route('waste-prices.store'), [
            'waste_type_id' => $type->id,
            'buy_price' => 2400,
            'discount_percent' => 5,
            'effective_from' => $firstDate,
        ])->assertRedirect();

        $this->from(route('waste-prices.create', ['waste_type' => $type->id]))
            ->post(route('waste-prices.store'), [
                'waste_type_id' => $type->id,
                'buy_price' => 2600,
                'discount_percent' => 4,
                'effective_from' => $firstDate,
            ])
            ->assertRedirect(route('waste-prices.create', ['waste_type' => $type->id]))
            ->assertSessionHasErrors('effective_from');

        $this->post(route('waste-prices.store'), [
            'waste_type_id' => $type->id,
            'buy_price' => 2500,
            'discount_percent' => 4,
            'effective_from' => '2026-11-01',
        ])->assertRedirect();

        $this->getJson(route('waste-types.quote', $type).'?date=2026-10-15')
            ->assertOk()
            ->assertExactJson(['unit_price' => 2400, 'discount_percent' => 5]);
        $this->get(route('waste-prices.index', ['waste_type' => $type->id]))
            ->assertOk()
            ->assertSee('Harga Barang')
            ->assertSee('01 Nov 2026')
            ->assertSee('01 Okt 2026');
        $this->assertSame(2, WastePrice::count());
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
            'items' => [[
                'waste_type_id' => $type->id,
                'weight_kg' => 10,
                'unit_price' => 2000,
                'discount_percent' => 5,
            ]],
        ])->assertRedirect();
        $transaction = WasteTransaction::sole();

        $this->post(route('waste-prices.store'), [
            'waste_type_id' => $type->id,
            'buy_price' => 3000,
            'discount_percent' => 7,
            'effective_from' => today()->toDateString(),
        ])->assertRedirect();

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

        $this->get(route('transactions.create'))
            ->assertOk()
            ->assertSee('placeholder="Contoh: Mitra Daur Ulang"', false)
            ->assertSee('Stok tersedia ditampilkan sebagai informasi')
            ->assertSee('Harga barang dan potongan diisi otomatis dari pengaturan harga, lalu dapat diedit.');
    }

    public function test_outgoing_transaction_calculates_and_displays_the_net_amount(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'items' => [[
                'waste_type_id' => $type->id,
                'weight_kg' => 10,
                'unit_price' => 2500,
                'discount_percent' => 4,
                'notes' => 'Kardus tebal',
            ]],
        ])->assertRedirect();

        $transaction = WasteTransaction::sole();
        $this->assertSame('out', $transaction->direction);
        $this->assertSame('24000.00', $transaction->net_amount);
        $this->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Pak Nono')
            ->assertSee('Rp24.000');
    }

    public function test_multi_item_outgoing_can_exceed_available_stock_and_is_listed_as_one_record(): void
    {
        $cardboard = WasteType::create(['name' => 'Kardus']);
        $plastic = WasteType::create(['name' => 'Plastik']);
        $this->post(route('incoming-transactions.store'), [
            'transaction_date' => '2026-10-14',
            'items' => [[
                'waste_type_id' => $cardboard->id,
                'weight_kg' => 5,
            ]],
        ])->assertRedirect(route('incoming-transactions.index'));

        $this->get(route('transactions.create'))
            ->assertOk()
            ->assertSee('"'.$cardboard->id.'":5', false)
            ->assertSee('Pencatatan tetap dapat disimpan meski stok masuk 0 kg');

        $this->post(route('transactions.store'), [
            'buyer_name' => 'Mitra Daur Ulang',
            'transaction_date' => '2026-10-15',
            'items' => [
                [
                    'waste_type_id' => $cardboard->id,
                    'weight_kg' => 8,
                    'unit_price' => 2000,
                    'discount_percent' => 5,
                ],
                [
                    'waste_type_id' => $plastic->id,
                    'weight_kg' => 3,
                    'unit_price' => 1000,
                    'discount_percent' => 0,
                ],
            ],
        ])->assertRedirect();

        $items = WasteTransaction::where('direction', 'out')->orderBy('id')->get();
        $this->assertCount(2, $items);
        $this->assertSame($items[0]->batch_code, $items[1]->batch_code);
        $this->assertSame('15200.00', $items[0]->net_amount);
        $this->assertSame('3000.00', $items[1]->net_amount);
        $this->assertEquals(18200, $items->sum('net_amount'));

        $this->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Mitra Daur Ulang')
            ->assertSee('2 jenis')
            ->assertSee('11,000 kg')
            ->assertSee('Rp18.200');

        $this->get(route('transactions.show', $items[0]))
            ->assertOk()
            ->assertSee('Kardus')
            ->assertSee('Plastik')
            ->assertSee('Rp18.200');
    }

    public function test_legacy_outgoing_rows_are_kept_as_separate_history_records(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $attributes = [
            'direction' => 'out',
            'buyer_name' => 'Pengepul Mitra',
            'waste_type_id' => $type->id,
            'waste_type_name' => $type->name,
            'weight_kg' => 2,
            'unit_price' => 1000,
            'discount_percent' => 0,
            'gross_amount' => 2000,
            'discount_amount' => 0,
            'net_amount' => 2000,
            'transaction_date' => '2026-10-15',
            'batch_code' => null,
        ];
        $first = WasteTransaction::create($attributes);
        $second = WasteTransaction::create($attributes);

        $migration = require base_path('database/migrations/2026_12_06_000014_assign_legacy_outgoing_batch_codes.php');
        $migration->up();

        $this->assertSame('LEGACY-OUT-'.$first->id, $first->fresh()->batch_code);
        $this->assertSame('LEGACY-OUT-'.$second->id, $second->fresh()->batch_code);
        $this->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('2 pencatatan');
    }

    public function test_non_positive_weight_is_rejected(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->from(route('transactions.create'))
            ->post(route('transactions.store'), [
                'buyer_name' => 'Pak Nono',
                'transaction_date' => '2026-10-15',
                'items' => [[
                    'waste_type_id' => $type->id,
                    'weight_kg' => 0,
                    'unit_price' => 2500,
                    'discount_percent' => 0,
                ]],
            ])
            ->assertRedirect(route('transactions.create'))
            ->assertSessionHasErrors('items.0.weight_kg');

        $this->assertSame(0, WasteTransaction::count());
    }

    public function test_duplicate_waste_types_in_one_outgoing_record_are_rejected(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->from(route('transactions.create'))
            ->post(route('transactions.store'), [
                'buyer_name' => 'Pak Nono',
                'transaction_date' => '2026-10-15',
                'items' => [
                    ['waste_type_id' => $type->id, 'weight_kg' => 1, 'unit_price' => 1000, 'discount_percent' => 0],
                    ['waste_type_id' => $type->id, 'weight_kg' => 2, 'unit_price' => 1000, 'discount_percent' => 0],
                ],
            ])
            ->assertRedirect(route('transactions.create'))
            ->assertSessionHasErrors('items.1.waste_type_id');

        $this->assertSame(0, WasteTransaction::count());
    }

    public function test_outgoing_transaction_can_be_edited_and_deleted(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $secondType = WasteType::create(['name' => 'Plastik']);
        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'items' => [
                [
                    'waste_type_id' => $type->id,
                    'weight_kg' => 10,
                    'unit_price' => 2000,
                    'discount_percent' => 5,
                ],
                [
                    'waste_type_id' => $secondType->id,
                    'weight_kg' => 2,
                    'unit_price' => 1000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $items = WasteTransaction::where('direction', 'out')->orderBy('id')->get();
        $transaction = $items->first();

        $this->put(route('transactions.update', $transaction), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-16',
            'items' => [
                [
                    'id' => $transaction->id,
                    'waste_type_id' => $type->id,
                    'weight_kg' => 6,
                    'unit_price' => 2000,
                    'discount_percent' => 0,
                ],
            ],
        ])->assertRedirect(route('transactions.show', $transaction));
        $this->assertSame('12000.00', $transaction->fresh()->net_amount);
        $this->assertDatabaseMissing('waste_transactions', ['id' => $items[1]->id]);

        $this->delete(route('transactions.destroy', $transaction))
            ->assertRedirect(route('transactions.index'));
        $this->assertDatabaseMissing('waste_transactions', ['id' => $transaction->id]);
        $this->assertSame(0, WasteTransaction::where('direction', 'out')->count());
    }

    public function test_optional_incoming_transactions_do_not_block_outgoing_records(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->post(route('incoming-transactions.store'), [
            'transaction_date' => '2026-10-14',
            'supplier_name' => 'Warga',
            'items' => [[
                'waste_type_id' => $type->id,
                'weight_kg' => 5,
                'notes' => 'Setoran tambahan',
            ]],
        ])->assertRedirect(route('incoming-transactions.index'));

        $incoming = WasteTransaction::where('direction', 'in')->sole();
        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'items' => [[
                'waste_type_id' => $type->id,
                'weight_kg' => 2,
                'unit_price' => 2000,
                'discount_percent' => 0,
            ]],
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
            'items' => [[
                'waste_type_id' => $type->id,
                'weight_kg' => 10,
                'unit_price' => 2000,
                'discount_percent' => 5,
            ]],
        ]);
        $transaction = WasteTransaction::sole();

        $this->put(route('waste-types.update', $type), [
            'name' => 'Kardus pilihan',
            'unit' => 'kg',
            'is_active' => 1,
        ])->assertRedirect();
        $this->delete(route('waste-types.destroy', $type->fresh()));
        $this->assertSoftDeleted('waste_types', ['id' => $type->id]);

        foreach ([
            route('dashboard'),
            route('waste-types.index'),
            route('waste-types.create'),
            route('waste-prices.index'),
            route('waste-prices.create'),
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
