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

class WasteTransactionController extends Controller
{
    public function index(): View
    {
        return view('transactions.index', [
            'transactions' => $this->outgoingBatches()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $types = WasteType::where('is_active', true)->orderBy('name')->get();

        return view('transactions.form', [
            'transaction' => new WasteTransaction(['transaction_date' => today()]),
            'items' => collect([[
                'id' => null,
                'waste_type_id' => '',
                'weight_kg' => '',
                'unit_price' => 0,
                'discount_percent' => 0,
                'notes' => '',
            ]]),
            'types' => $types,
            'availableStockByType' => $this->availableStockByType($types),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $batchCode = (string) Str::uuid();

        $firstItem = DB::transaction(
            fn (): WasteTransaction => $this->saveItems($data, $batchCode, collect()),
        );

        return redirect()->route('transactions.show', $firstItem)
            ->with('success', 'Pencatatan barang keluar berhasil disimpan.');
    }

    public function show(WasteTransaction $wasteTransaction): View
    {
        abort_unless($wasteTransaction->direction === 'out', 404);
        $items = $this->batchItems($wasteTransaction);

        return view('transactions.show', [
            'transaction' => $wasteTransaction,
            'items' => $items,
            'totalWeight' => $items->sum(fn (WasteTransaction $item): float => (float) $item->weight_kg),
            'totalGross' => $items->sum(fn (WasteTransaction $item): float => (float) $item->gross_amount),
            'totalDiscount' => $items->sum(fn (WasteTransaction $item): float => (float) $item->discount_amount),
            'totalNet' => $items->sum(fn (WasteTransaction $item): float => (float) $item->net_amount),
        ]);
    }

    public function edit(WasteTransaction $wasteTransaction): View
    {
        abort_unless($wasteTransaction->direction === 'out', 404);
        $items = $this->batchItems($wasteTransaction);
        $types = WasteType::withTrashed()->orderBy('name')->get();
        $availableStockByType = $this->availableStockByType($types);

        foreach ($items as $item) {
            $availableStockByType[$item->waste_type_id] = round(
                ($availableStockByType[$item->waste_type_id] ?? 0) + (float) $item->weight_kg,
                3,
            );
        }

        return view('transactions.form', [
            'transaction' => $wasteTransaction,
            'items' => $items,
            'types' => $types,
            'availableStockByType' => $availableStockByType,
        ]);
    }

    public function update(Request $request, WasteTransaction $wasteTransaction): RedirectResponse
    {
        abort_unless($wasteTransaction->direction === 'out', 404);

        $data = $this->validated($request);
        $items = $this->batchItems($wasteTransaction);
        $batchCode = $wasteTransaction->batch_code ?: (string) Str::uuid();

        $firstItem = DB::transaction(
            fn (): WasteTransaction => $this->saveItems($data, $batchCode, $items),
        );

        return redirect()->route('transactions.show', $firstItem)
            ->with('success', 'Pencatatan barang keluar berhasil diperbarui.');
    }

    public function destroy(WasteTransaction $wasteTransaction): RedirectResponse
    {
        abort_unless($wasteTransaction->direction === 'out', 404);

        DB::transaction(function () use ($wasteTransaction): void {
            $this->batchQuery($wasteTransaction)->delete();
        });

        return redirect()->route('transactions.index')
            ->with('success', 'Pencatatan barang keluar berhasil dihapus.');
    }

    private function outgoingBatches(): Builder
    {
        return WasteTransaction::query()
            ->where('direction', 'out')
            ->selectRaw('MIN(id) as id, batch_code, transaction_date, buyer_name, COUNT(*) as item_count, COUNT(DISTINCT waste_type_id) as type_count, SUM(weight_kg) as total_weight, SUM(net_amount) as total_net')
            ->groupBy('batch_code', 'transaction_date', 'buyer_name')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');
    }

    /**
     * @return array{buyer_name: string, transaction_date: string, items: array<int, array<string, mixed>>}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'buyer_name' => ['required', 'string', 'max:150'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'items' => ['required', 'array', 'min:1', 'max:25'],
            'items.*.id' => ['nullable', 'integer', 'distinct'],
            'items.*.waste_type_id' => ['required', 'integer', 'distinct', 'exists:waste_types,id'],
            'items.*.weight_kg' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'items.*.discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /**
     * @param  array{buyer_name: string, transaction_date: string, items: array<int, array<string, mixed>>}  $data
     * @param  Collection<int, WasteTransaction>  $existingItems
     */
    private function saveItems(array $data, string $batchCode, Collection $existingItems): WasteTransaction
    {
        $retainedIds = [];
        $existingItemsById = $existingItems->keyBy('id');
        $firstItem = null;

        foreach ($data['items'] as $index => $item) {
            $existingItem = isset($item['id']) ? $existingItemsById->get((int) $item['id']) : null;

            if (isset($item['id']) && ! $existingItem) {
                throw ValidationException::withMessages([
                    "items.$index.id" => 'Baris barang keluar tidak ditemukan pada pencatatan ini.',
                ]);
            }

            $type = WasteType::where('is_active', true)->find($item['waste_type_id']);
            if (! $type && $existingItem?->waste_type_id === (int) $item['waste_type_id']) {
                $type = WasteType::withTrashed()->find($item['waste_type_id']);
            }
            if (! $type) {
                throw ValidationException::withMessages([
                    "items.$index.waste_type_id" => 'Jenis sampah tidak tersedia untuk pencatatan baru.',
                ]);
            }

            $attributes = [
                'direction' => 'out',
                'batch_code' => $batchCode,
                'buyer_name' => $data['buyer_name'],
                'transaction_date' => $data['transaction_date'],
                'waste_type_id' => $type->id,
                'waste_type_name' => $type->name,
                'weight_kg' => $item['weight_kg'],
                'unit_price' => $item['unit_price'],
                'discount_percent' => $item['discount_percent'],
                'notes' => $item['notes'] ?? null,
            ] + $this->amounts($item, $index);

            if ($existingItem) {
                $existingItem->update($attributes);
                $savedItem = $existingItem;
            } else {
                $savedItem = WasteTransaction::create($attributes);
            }

            $firstItem ??= $savedItem;
            $retainedIds[] = $savedItem->id;
        }

        $this->batchQueryByCode($batchCode)
            ->whereNotIn('id', $retainedIds)
            ->delete();

        if (! $firstItem) {
            throw ValidationException::withMessages([
                'items' => 'Tambahkan minimal satu jenis sampah.',
            ]);
        }

        return $firstItem;
    }

    private function amounts(array $data, int $index): array
    {
        $gross = round((float) $data['weight_kg'] * (float) $data['unit_price'], 2);

        if ($gross > 999999999999.99) {
            throw ValidationException::withMessages([
                "items.$index.weight_kg" => 'Nilai transaksi melebihi batas penyimpanan. Periksa kembali berat dan harga per kg.',
            ]);
        }

        $discount = round($gross * ((float) $data['discount_percent'] / 100), 2);

        return [
            'gross_amount' => $gross,
            'discount_amount' => $discount,
            'net_amount' => round($gross - $discount, 2),
        ];
    }

    /**
     * @return Collection<int, WasteTransaction>
     */
    private function batchItems(WasteTransaction $transaction): Collection
    {
        return $this->batchQuery($transaction)
            ->orderBy('id')
            ->get();
    }

    private function batchQuery(WasteTransaction $transaction): Builder
    {
        $query = WasteTransaction::query()->where('direction', 'out');

        return $transaction->batch_code
            ? $query->where('batch_code', $transaction->batch_code)
            : $query->whereKey($transaction->id);
    }

    private function batchQueryByCode(string $batchCode): Builder
    {
        return WasteTransaction::query()
            ->where('direction', 'out')
            ->where('batch_code', $batchCode);
    }

    /**
     * @param  Collection<int, WasteType>  $types
     * @return array<int, float>
     */
    private function availableStockByType(Collection $types): array
    {
        $incoming = WasteTransaction::query()
            ->where('direction', 'in')
            ->selectRaw('waste_type_id, SUM(weight_kg) as total_weight')
            ->groupBy('waste_type_id')
            ->pluck('total_weight', 'waste_type_id');
        $outgoing = WasteTransaction::query()
            ->where('direction', 'out')
            ->selectRaw('waste_type_id, SUM(weight_kg) as total_weight')
            ->groupBy('waste_type_id')
            ->pluck('total_weight', 'waste_type_id');

        return $types->mapWithKeys(fn (WasteType $type): array => [
            $type->id => round(max(0, (float) ($incoming[$type->id] ?? 0) - (float) ($outgoing[$type->id] ?? 0)), 3),
        ])->all();
    }
}
