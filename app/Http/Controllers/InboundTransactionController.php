<?php

namespace App\Http\Controllers;

use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InboundTransactionController extends Controller
{
    public function index(): View
    {
        return view('incoming.index', [
            'transactions' => WasteTransaction::query()
                ->where('direction', 'in')
                ->selectRaw('MIN(id) as id, batch_code, transaction_date, supplier_name, COUNT(*) as item_count, COUNT(DISTINCT waste_type_id) as type_count, SUM(weight_kg) as total_weight, SUM(net_amount) as total_net')
                ->groupBy('batch_code', 'transaction_date', 'supplier_name')
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('incoming.form', [
            'transaction' => new WasteTransaction(['transaction_date' => today()]),
            'items' => collect([[
                'id' => null,
                'waste_type_id' => '',
                'weight_kg' => '',
                'unit_price' => 0,
                'discount_percent' => 0,
                'gross_amount' => 0,
                'discount_amount' => 0,
                'net_amount' => 0,
            ]]),
            'types' => WasteType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $batchCode = (string) Str::uuid();

        DB::transaction(function () use ($data, $batchCode): void {
            $this->saveItems($data, $batchCode, collect());
        });

        return redirect()->route('incoming-transactions.index')->with('success', 'Setoran barang masuk berhasil dicatat.');
    }

    public function edit(WasteTransaction $wasteTransaction): View
    {
        abort_unless($wasteTransaction->direction === 'in', 404);
        $items = $this->batchItems($wasteTransaction);

        return view('incoming.form', [
            'transaction' => $wasteTransaction,
            'items' => $items,
            'types' => WasteType::withTrashed()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, WasteTransaction $wasteTransaction): RedirectResponse
    {
        abort_unless($wasteTransaction->direction === 'in', 404);
        $data = $this->validated($request);
        $items = $this->batchItems($wasteTransaction);

        DB::transaction(function () use ($data, $wasteTransaction, $items): void {
            $this->saveItems($data, $wasteTransaction->batch_code, $items);
        });

        return redirect()->route('incoming-transactions.index')->with('success', 'Setoran barang masuk berhasil diperbarui.');
    }

    public function destroy(WasteTransaction $wasteTransaction): RedirectResponse
    {
        abort_unless($wasteTransaction->direction === 'in', 404);

        $batch = WasteTransaction::query()->where('direction', 'in');
        if ($wasteTransaction->batch_code) {
            $batch->where('batch_code', $wasteTransaction->batch_code);
        } else {
            $batch->whereKey($wasteTransaction->id);
        }
        $batch->delete();

        return redirect()->route('incoming-transactions.index')->with('success', 'Setoran barang masuk berhasil dihapus.');
    }

    /**
     * @return array{transaction_date: string, supplier_name: ?string, items: array<int, array<string, mixed>>}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'items' => ['required', 'array', 'min:1', 'max:25'],
            'items.*.id' => ['nullable', 'integer', 'distinct'],
            'items.*.waste_type_id' => ['required', 'integer', 'distinct', 'exists:waste_types,id'],
            'items.*.weight_kg' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /**
     * @param  array{transaction_date: string, supplier_name: ?string, items: array<int, array<string, mixed>>}  $data
     * @param  Collection<int, WasteTransaction>  $existingItems
     */
    private function saveItems(array $data, string $batchCode, Collection $existingItems): void
    {
        $retainedIds = [];
        $existingItemsById = $existingItems->keyBy('id');

        foreach ($data['items'] as $index => $item) {
            $existingItem = isset($item['id']) ? $existingItemsById->get((int) $item['id']) : null;

            if (isset($item['id']) && ! $existingItem) {
                throw ValidationException::withMessages([
                    "items.$index.id" => 'Baris setoran tidak ditemukan pada transaksi ini.',
                ]);
            }

            $type = WasteType::where('is_active', true)->find($item['waste_type_id']);
            if (! $type && $existingItem?->waste_type_id === (int) $item['waste_type_id']) {
                $type = WasteType::withTrashed()->find($item['waste_type_id']);
            }
            if (! $type) {
                throw ValidationException::withMessages([
                    "items.$index.waste_type_id" => 'Jenis sampah tidak tersedia untuk setoran baru.',
                ]);
            }

            $sameRateSnapshot = $existingItem
                && (int) $existingItem->waste_type_id === (int) $type->id
                && $existingItem->transaction_date->toDateString() === $data['transaction_date'];
            $rate = $sameRateSnapshot ? null : $type->priceAt($data['transaction_date']);
            $unitPrice = $sameRateSnapshot ? (float) $existingItem->unit_price : (float) ($rate?->buy_price ?? 0);
            $discountPercent = $sameRateSnapshot ? (float) $existingItem->discount_percent : (float) ($rate?->discount_percent ?? 0);
            $grossAmount = round((float) $item['weight_kg'] * $unitPrice, 2);

            if ($grossAmount > 999999999999.99) {
                throw ValidationException::withMessages([
                    "items.$index.weight_kg" => 'Nilai setoran melebihi batas penyimpanan. Periksa kembali berat dan harga acuan.',
                ]);
            }

            $discountAmount = round($grossAmount * ($discountPercent / 100), 2);
            $attributes = [
                'direction' => 'in',
                'batch_code' => $batchCode,
                'supplier_name' => $data['supplier_name'] ?? null,
                'waste_type_id' => $type->id,
                'waste_type_name' => $type->name,
                'weight_kg' => $item['weight_kg'],
                'unit_price' => $unitPrice,
                'discount_percent' => $discountPercent,
                'gross_amount' => $grossAmount,
                'discount_amount' => $discountAmount,
                'net_amount' => round($grossAmount - $discountAmount, 2),
                'transaction_date' => $data['transaction_date'],
                'notes' => $item['notes'] ?? $existingItem?->notes,
            ];

            if ($existingItem) {
                $existingItem->update($attributes);
                $retainedIds[] = $existingItem->id;
            } else {
                $retainedIds[] = WasteTransaction::create($attributes)->id;
            }
        }

        $this->batchQuery($batchCode)
            ->whereNotIn('id', $retainedIds)
            ->delete();
    }

    /**
     * @return Collection<int, WasteTransaction>
     */
    private function batchItems(WasteTransaction $transaction): Collection
    {
        $query = WasteTransaction::query()->where('direction', 'in');

        if ($transaction->batch_code) {
            $query->where('batch_code', $transaction->batch_code);
        } else {
            $query->whereKey($transaction->id);
        }

        return $query->orderBy('id')->get();
    }

    private function batchQuery(string $batchCode): Builder
    {
        return WasteTransaction::query()
            ->where('direction', 'in')
            ->where('batch_code', $batchCode);
    }
}
