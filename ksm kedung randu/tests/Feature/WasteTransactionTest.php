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

    public function test_goods_type_form_saves_reference_price_and_discount_and_lists_both(): void
    {
        $this->post(route('waste-types.store'), [
            'name' => 'Plastik',
            'unit' => 'kg',
            'buy_price' => 2500,
            'discount_percent' => 4,
            'is_active' => 1,
        ])->assertRedirect();

        $type = WasteType::sole();
        $this->assertSame('kg', $type->unit);
        $this->assertDatabaseHas('waste_prices', [
            'waste_type_id' => $type->id,
            'buy_price' => 2500,
            'discount_percent' => 4,
        ]);

        $this->get(route('waste-types.index'))
            ->assertOk()
            ->assertSee('Pengelolaan Data Barang')
            ->assertSee('Harga acuan / kg')
            ->assertSee('Potongan default')
            ->assertSee('JS-001')
            ->assertSee('Plastik')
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
                'buy_price' => 0,
                'discount_percent' => 0,
                'is_active' => 1,
            ])
            ->assertRedirect(route('waste-types.create'))
            ->assertSessionHasErrors('name');

        $this->post(route('waste-types.store'), [
            'name' => '',
            'unit' => 'kg',
            'buy_price' => 0,
            'discount_percent' => 0,
            'is_active' => 1,
        ])->assertSessionHasErrors('name');
    }

    public function test_master_price_updates_do_not_change_saved_transaction_snapshots(): void
    {
        $type = $this->createTypeWithPrice('Kardus', 2000, 5);
        $transaction = $this->createOutgoing($type, [
            'transaction_date' => today()->toDateString(),
            'weight_kg' => 10,
            'unit_price' => 2000,
            'discount_percent' => 5,
        ]);

        $this->put(route('waste-types.update', $type), [
            'name' => 'Kardus pilihan',
            'unit' => 'kg',
            'buy_price' => 3000,
            'discount_percent' => 7,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertSame('2000.00', $transaction->fresh()->unit_price);
        $this->assertSame('5.00', $transaction->fresh()->discount_percent);
        $this->assertSame('19000.00', $transaction->fresh()->net_amount);
        $this->assertSame('Kardus', $transaction->fresh()->waste_type_name);
        $this->assertSame('3000.00', $type->priceAt(today())?->buy_price);
        $this->assertSame('7.00', $type->priceAt(today())?->discount_percent);
    }

    public function test_goods_can_be_archived_and_restored_without_changing_transaction_history(): void
    {
        $type = $this->createTypeWithPrice('Kardus', 1000, 0);
        $transaction = $this->createOutgoing($type);

        $this->get(route('waste-types.index', ['edit' => $type->id]))
            ->assertOk()
            ->assertSee('data-confirm="Arsipkan jenis Kardus?', false);

        $this->delete(route('waste-types.destroy', $type))
            ->assertRedirect();
        $this->assertSoftDeleted('waste_types', ['id' => $type->id]);
        $this->get(route('waste-types.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('Diarsipkan')
            ->assertSee('JS-001');
        $this->get(route('transactions.create'))
            ->assertOk()
            ->assertDontSee('<option value="'.$type->id.'"', false);

        $this->post(route('waste-types.restore', $type->id))
            ->assertRedirect();
        $this->assertDatabaseHas('waste_types', [
            'id' => $type->id,
            'name' => 'Kardus',
            'deleted_at' => null,
        ]);
        $this->assertSame('Kardus', $transaction->fresh()->waste_type_name);
    }

    public function test_default_price_quote_returns_master_values_for_the_selected_date(): void
    {
        $type = $this->createTypeWithPrice('Beling', 3500, 4);

        $this->getJson(route('waste-types.quote', $type).'?date='.today()->toDateString())
            ->assertOk()
            ->assertExactJson(['unit_price' => 3500, 'discount_percent' => 4]);

        $this->get(route('transactions.create'))
            ->assertOk()
            ->assertSee('Nama pembeli / pengepul')
            ->assertSee('Harga satuan per kg')
            ->assertSee('window.defaultPriceUrlTemplate', false)
            ->assertSee('data-add-outgoing-item', false)
            ->assertSee('Tambah baris item')
            ->assertSee('items[0][unit_price]', false)
            ->assertSee('data-outgoing-invoice-lines', false)
            ->assertSee('data-outgoing-grand-total', false)
            ->assertSee('Grand total nota')
            ->assertDontSee('Tambah jenis sampah')
            ->assertDontSee('Cetak nota');
    }

    public function test_legacy_single_item_payload_is_supported_and_calculates_net_amount(): void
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
        ])->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success', 'Nota barang keluar berhasil disimpan. Grand total: Rp24.000.');

        $transaction = WasteTransaction::sole();
        $this->assertSame('out', $transaction->direction);
        $this->assertSame('25000.00', $transaction->gross_amount);
        $this->assertSame('1000.00', $transaction->discount_amount);
        $this->assertSame('24000.00', $transaction->net_amount);
        $this->assertSame(1, WasteTransaction::where('direction', 'out')->count());
    }

    public function test_multiple_outgoing_items_are_saved_under_one_buyer_date_and_batch(): void
    {
        $cardboard = WasteType::create(['name' => 'Kardus']);
        $glass = WasteType::create(['name' => 'Beling']);

        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'items' => [
                [
                    'waste_type_id' => $cardboard->id,
                    'weight_kg' => 2.5,
                    'unit_price' => 3000,
                    'discount_percent' => 4,
                    'notes' => 'Kardus tebal',
                ],
                [
                    'waste_type_id' => $glass->id,
                    'weight_kg' => 4,
                    'unit_price' => 1500,
                    'discount_percent' => 10,
                    'notes' => 'Beling bening',
                ],
            ],
        ])->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success', 'Nota barang keluar berhasil disimpan. Grand total: Rp12.600.');

        $transactions = WasteTransaction::where('direction', 'out')->orderBy('id')->get();
        $this->assertCount(2, $transactions);
        $this->assertNotEmpty($transactions[0]->batch_code);
        $this->assertSame($transactions[0]->batch_code, $transactions[1]->batch_code);
        $this->assertSame(['Pak Nono', 'Pak Nono'], $transactions->pluck('buyer_name')->all());
        $this->assertSame(['2026-10-15', '2026-10-15'], $transactions->map(
            fn (WasteTransaction $item): string => $item->transaction_date->toDateString(),
        )->all());
        $this->assertSame(['7200.00', '5400.00'], $transactions->pluck('net_amount')->all());
        $this->assertSame(['Kardus tebal', 'Beling bening'], $transactions->pluck('notes')->all());
    }

    public function test_selected_outgoing_rows_can_be_combined_into_one_invoice_for_same_buyer_and_date(): void
    {
        $cardboard = WasteType::create(['name' => 'Kardus']);
        $glass = WasteType::create(['name' => 'Beling']);
        $first = $this->createOutgoing($cardboard, [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'weight_kg' => 2,
            'unit_price' => 1000,
            'discount_percent' => 5,
        ]);
        $second = $this->createOutgoing($glass, [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'weight_kg' => 3,
            'unit_price' => 2000,
            'discount_percent' => 10,
        ]);

        $this->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('transaction_ids[]', false)
            ->assertSee('Gabungkan pilihan');

        $this->post(route('transactions.invoice.selected'), [
            'transaction_ids' => [$first->id, $second->id],
        ])
            ->assertOk()
            ->assertSee('Nota Penjualan')
            ->assertSee('Pak Nono')
            ->assertSee('Kardus')
            ->assertSee('Beling')
            ->assertSee('Grand total')
            ->assertSee('Rp7.300,00')
            ->assertSee('Cetak nota');
    }

    public function test_selected_invoice_rejects_mixed_buyers_or_dates(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $first = $this->createOutgoing($type, [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
        ]);
        $second = $this->createOutgoing($type, [
            'buyer_name' => 'Bu Sari',
            'transaction_date' => '2026-10-16',
        ]);

        $this->from(route('transactions.index'))
            ->post(route('transactions.invoice.selected'), [
                'transaction_ids' => [$first->id, $second->id],
            ])
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHasErrors('transaction_ids');
    }

    public function test_invoice_page_groups_the_saved_batch_and_prints_each_line(): void
    {
        $cardboard = WasteType::create(['name' => 'Kardus']);
        $glass = WasteType::create(['name' => 'Beling']);
        $first = $this->createOutgoing($cardboard, [
            'batch_code' => 'INVOICE-BATCH',
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'weight_kg' => 2,
            'unit_price' => 1000,
            'discount_percent' => 5,
            'notes' => 'Kardus tebal',
        ]);
        $second = $this->createOutgoing($glass, [
            'batch_code' => 'INVOICE-BATCH',
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'weight_kg' => 3,
            'unit_price' => 2000,
            'discount_percent' => 10,
            'notes' => 'Beling bersih',
        ]);
        $unrelated = $this->createOutgoing($cardboard, [
            'batch_code' => 'INVOICE-BATCH',
            'buyer_name' => 'Bu Sari',
            'transaction_date' => '2026-10-16',
        ]);

        $this->get(route('transactions.invoice', $first))
            ->assertOk()
            ->assertSee('Pak Nono')
            ->assertSee('Kardus tebal')
            ->assertSee('Beling bersih')
            ->assertSee('Rp7.300,00')
            ->assertDontSee('Bu Sari')
            ->assertSee('Cetak nota')
            ->assertSee('window.print()', false);

        $this->get(route('transactions.invoice', $unrelated))
            ->assertOk()
            ->assertSee('Bu Sari')
            ->assertDontSee('Beling bersih');

        $this->assertDatabaseHas('waste_transactions', ['id' => $second->id]);
    }

    public function test_outgoing_weights_display_without_unnecessary_trailing_zeros(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $this->createOutgoing($type, [
            'weight_kg' => 55,
            'unit_price' => 1000,
        ]);

        $this->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('<td>55</td>', false)
            ->assertSee('55<small> kg', false)
            ->assertDontSee('<td>55,000</td>', false);
    }

    public function test_outgoing_history_lists_each_row_with_all_pbi_columns_newest_first(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $batchCode = 'LEGACY-MULTI-ITEM';
        $older = $this->createOutgoing($type, [
            'transaction_date' => '2026-10-01',
            'weight_kg' => 2,
            'unit_price' => 1000,
            'batch_code' => $batchCode,
            'notes' => 'Catatan lama',
        ]);
        $newer = $this->createOutgoing($type, [
            'transaction_date' => '2026-10-02',
            'weight_kg' => 3,
            'unit_price' => 2000,
            'batch_code' => $batchCode,
            'notes' => 'Catatan baru',
        ]);

        $response = $this->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Nama pembeli / pengepul')
            ->assertSee('Jenis barang')
            ->assertSee('Berat (kg)')
            ->assertSee('Harga satuan')
            ->assertSee('Potongan (%)')
            ->assertSee('Total bersih')
            ->assertSee('Keterangan')
            ->assertSee('Catatan lama')
            ->assertSee('Catatan baru');

        $this->assertSame(
            [$newer->id, $older->id],
            array_map(fn (WasteTransaction $item): int => $item->id, $response->viewData('transactions')->items()),
        );
        $this->assertSame(2, $response->viewData('transactions')->total());
    }

    public function test_outgoing_transaction_can_be_reopened_edited_and_recalculated(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $transaction = $this->createOutgoing($type, [
            'buyer_name' => 'Pak Nono',
            'weight_kg' => 10,
            'unit_price' => 2000,
            'discount_percent' => 5,
        ]);

        $this->get(route('transactions.edit', $transaction))
            ->assertOk()
            ->assertSee('Ubah Nota Barang Keluar')
            ->assertSee('name="items[0][unit_price]"', false);

        $this->put(route('transactions.update', $transaction), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-16',
            'waste_type_id' => $type->id,
            'weight_kg' => 6,
            'unit_price' => 3000,
            'discount_percent' => 10,
            'notes' => 'Koreksi berat dan harga',
        ])->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success', 'Nota barang keluar berhasil diperbarui. Grand total: Rp16.200.');

        $this->assertSame('18000.00', $transaction->fresh()->gross_amount);
        $this->assertSame('1800.00', $transaction->fresh()->discount_amount);
        $this->assertSame('16200.00', $transaction->fresh()->net_amount);
        $this->assertSame('Koreksi berat dan harga', $transaction->fresh()->notes);
    }

    public function test_editing_a_multi_item_note_updates_existing_rows_without_creating_duplicates(): void
    {
        $cardboard = WasteType::create(['name' => 'Kardus']);
        $glass = WasteType::create(['name' => 'Beling']);
        $first = $this->createOutgoing($cardboard, ['batch_code' => 'EDIT-MULTI-NOTE']);
        $second = $this->createOutgoing($glass, ['batch_code' => 'EDIT-MULTI-NOTE']);

        $this->get(route('transactions.edit', $first))
            ->assertOk()
            ->assertSee('name="items[0][id]"', false)
            ->assertSee('name="items[1][id]"', false);

        $this->put(route('transactions.update', $first), [
            'buyer_name' => 'Pak Nono Baru',
            'transaction_date' => '2026-10-16',
            'items' => [
                [
                    'id' => $first->id,
                    'waste_type_id' => $cardboard->id,
                    'weight_kg' => 3,
                    'unit_price' => 2000,
                    'discount_percent' => 5,
                    'notes' => 'Baris pertama',
                ],
                [
                    'id' => $second->id,
                    'waste_type_id' => $glass->id,
                    'weight_kg' => 4,
                    'unit_price' => 2500,
                    'discount_percent' => 10,
                    'notes' => 'Baris kedua',
                ],
            ],
        ])->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success', 'Nota barang keluar berhasil diperbarui. Grand total: Rp14.700.');

        $this->assertSame(2, WasteTransaction::where('direction', 'out')->count());
        $this->assertSame('5700.00', $first->fresh()->net_amount);
        $this->assertSame('9000.00', $second->fresh()->net_amount);
        $this->assertSame('EDIT-MULTI-NOTE', $first->fresh()->batch_code);
        $this->assertSame($first->fresh()->batch_code, $second->fresh()->batch_code);
        $this->assertSame('Pak Nono Baru', $second->fresh()->buyer_name);
        $this->assertSame('2026-10-16', $second->fresh()->transaction_date->toDateString());
    }

    public function test_non_positive_weight_and_multi_item_payload_are_rejected(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);

        $this->from(route('transactions.create'))
            ->post(route('transactions.store'), [
                'buyer_name' => '',
                'transaction_date' => '2026-10-15',
                'waste_type_id' => $type->id,
                'weight_kg' => 0,
                'unit_price' => 2500,
                'discount_percent' => 0,
            ])
            ->assertRedirect(route('transactions.create'))
            ->assertSessionHasErrors(['buyer_name', 'weight_kg']);

        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'items' => [
                [
                    'waste_type_id' => $type->id,
                    'weight_kg' => 2,
                    'unit_price' => 2500,
                    'discount_percent' => 0,
                ],
                [
                    'waste_type_id' => $type->id,
                    'weight_kg' => 0,
                    'discount_percent' => 0,
                ],
            ],
        ])->assertSessionHasErrors([
            'items.1.weight_kg',
            'items.1.unit_price',
        ]);

        $this->assertSame(0, WasteTransaction::where('direction', 'out')->count());
    }

    public function test_deletion_confirmation_and_single_record_delete_preserve_other_legacy_items(): void
    {
        $type = WasteType::create(['name' => 'Kardus']);
        $first = $this->createOutgoing($type, ['batch_code' => 'LEGACY-GROUP']);
        $second = $this->createOutgoing($type, ['batch_code' => 'LEGACY-GROUP']);

        $beforeDelete = $this->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Rp4.000')
            ->assertSee('data-confirm="Hapus transaksi barang keluar ini?"', false);
        $this->assertSame(4.0, (float) $beforeDelete->viewData('summary')->total_weight);

        $this->delete(route('transactions.destroy', $first))
            ->assertRedirect(route('transactions.index'));

        $this->assertDatabaseMissing('waste_transactions', ['id' => $first->id]);
        $this->assertDatabaseHas('waste_transactions', ['id' => $second->id]);
        $this->assertSame(1, WasteTransaction::where('direction', 'out')->count());
        $afterDelete = $this->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Rp2.000');
        $this->assertSame(2.0, (float) $afterDelete->viewData('summary')->total_weight);
    }

    public function test_outgoing_records_are_not_blocked_when_incoming_stock_is_empty_or_insufficient(): void
    {
        $emptyStockType = WasteType::create(['name' => 'Kardus']);
        $insufficientStockType = WasteType::create(['name' => 'Beling']);

        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'waste_type_id' => $emptyStockType->id,
            'weight_kg' => 5,
            'unit_price' => 1000,
            'discount_percent' => 0,
        ])->assertRedirect(route('transactions.index'));

        WasteTransaction::create([
            'direction' => 'in',
            'waste_type_id' => $insufficientStockType->id,
            'waste_type_name' => $insufficientStockType->name,
            'weight_kg' => 1,
            'unit_price' => 0,
            'discount_percent' => 0,
            'gross_amount' => 0,
            'discount_amount' => 0,
            'net_amount' => 0,
            'transaction_date' => '2026-10-14',
        ]);

        $this->post(route('transactions.store'), [
            'buyer_name' => 'Pak Nono',
            'transaction_date' => '2026-10-15',
            'waste_type_id' => $insufficientStockType->id,
            'weight_kg' => 5,
            'unit_price' => 1000,
            'discount_percent' => 0,
        ])->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('waste_transactions', [
            'direction' => 'out',
            'waste_type_id' => $emptyStockType->id,
            'weight_kg' => 5,
        ]);
        $this->assertDatabaseHas('waste_transactions', [
            'direction' => 'out',
            'waste_type_id' => $insufficientStockType->id,
            'weight_kg' => 5,
        ]);
    }

    public function test_main_pages_are_available_without_login_and_sprint_two_invoice_detail_is_unavailable(): void
    {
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

        $this->get('/transaksi/1')->assertStatus(405);
    }

    private function createTypeWithPrice(string $name, float $price, float $discount): WasteType
    {
        $type = WasteType::create(['name' => $name, 'unit' => 'kg']);
        WastePrice::create([
            'waste_type_id' => $type->id,
            'buy_price' => $price,
            'discount_percent' => $discount,
            'effective_from' => today()->toDateString(),
        ]);

        return $type;
    }

    private function createOutgoing(WasteType $type, array $attributes = []): WasteTransaction
    {
        $weight = (float) ($attributes['weight_kg'] ?? 2);
        $price = (float) ($attributes['unit_price'] ?? 1000);
        $discountPercent = (float) ($attributes['discount_percent'] ?? 0);
        $gross = round($weight * $price, 2);
        $discount = round($gross * $discountPercent / 100, 2);

        return WasteTransaction::create(array_merge([
            'direction' => 'out',
            'batch_code' => 'test-'.uniqid(),
            'buyer_name' => 'Pak Nono',
            'waste_type_id' => $type->id,
            'waste_type_name' => $type->name,
            'weight_kg' => $weight,
            'unit_price' => $price,
            'discount_percent' => $discountPercent,
            'gross_amount' => $gross,
            'discount_amount' => $discount,
            'net_amount' => round($gross - $discount, 2),
            'transaction_date' => '2026-10-15',
            'notes' => null,
        ], $attributes));
    }
}
