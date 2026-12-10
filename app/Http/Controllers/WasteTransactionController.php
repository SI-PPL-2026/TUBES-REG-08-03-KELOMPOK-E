<?php

namespace App\Http\Controllers;

use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WasteTransactionController extends Controller
{
    public function index(): View
    {
        return view('transactions.index', [
            'transactions' => WasteTransaction::query()
                ->where('direction', 'out')
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'summary' => WasteTransaction::query()
                ->where('direction', 'out')
                ->selectRaw('COUNT(*) as transaction_count, COALESCE(SUM(weight_kg), 0) as total_weight, COALESCE(SUM(net_amount), 0) as total_net')
                ->first(),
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
        $grandTotal = DB::transaction(fn (): float => $this->saveItems($data, $batchCode, collect()));

        return redirect()->route('transactions.index')
            ->with('success', 'Nota barang keluar berhasil disimpan. Grand total: '.$this->formatRupiah($grandTotal).'.');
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
        $existingItems = $this->batchItems($wasteTransaction);

        if (count($data['items']) === 1
            && ! isset($data['items'][0]['id'])
            && $existingItems->count() === 1) {
            $data['items'][0]['id'] = $existingItems->first()->id;
        }
        if ($existingItems->count() > 1
            && collect($data['items'])->every(fn (array $item): bool => ! isset($item['id']))) {
            throw ValidationException::withMessages([
                'items' => 'Muat ulang nota sebelum menyimpan perubahan agar item lain tidak terhapus.',
            ]);
        }
        $batchCode = $wasteTransaction->batch_code ?: (string) Str::uuid();

        $grandTotal = DB::transaction(fn (): float => $this->saveItems($data, $batchCode, $existingItems));

        return redirect()->route('transactions.index')
            ->with('success', 'Nota barang keluar berhasil diperbarui. Grand total: '.$this->formatRupiah($grandTotal).'.');
    }

    public function invoiceSelected(Request $request): View
    {
        $validated = $request->validate([
            'transaction_ids' => ['required', 'array', 'min:2', 'max:100'],
            'transaction_ids.*' => ['required', 'integer', 'distinct', 'exists:waste_transactions,id'],
        ]);
        $items = WasteTransaction::query()
            ->where('direction', 'out')
            ->whereIn('id', $validated['transaction_ids'])
            ->orderBy('id')
            ->get();

        if ($items->count() !== count($validated['transaction_ids'])) {
            throw ValidationException::withMessages([
                'transaction_ids' => 'Pilih hanya transaksi barang keluar.',
            ]);
        }

        return $this->invoiceView($items);
    }

    public function invoice(WasteTransaction $wasteTransaction): View
    {
        abort_unless($wasteTransaction->direction === 'out', 404);

        $query = WasteTransaction::query()->where('direction', 'out');
        if ($wasteTransaction->batch_code) {
            $query->where('batch_code', $wasteTransaction->batch_code)
                ->where('buyer_name', $wasteTransaction->buyer_name)
                ->whereDate('transaction_date', $wasteTransaction->transaction_date);
        } else {
            $query->whereKey($wasteTransaction->id);
        }

        return $this->invoiceView($query->orderBy('id')->get());
    }

    public function destroy(WasteTransaction $wasteTransaction): RedirectResponse
    {
        abort_unless($wasteTransaction->direction === 'out', 404);

        $wasteTransaction->delete();

        return redirect()->route('transactions.index')
            ->with('success', 'Pencatatan barang keluar berhasil dihapus.');
    }

    /**
     * @param  Collection<int, WasteTransaction>  $items
     */
    private function invoiceView(Collection $items): View
    {
        $first = $items->first();
        abort_if(! $first, 404);
        $transactionDate = $first->transaction_date->toDateString();

        if ($items->contains(fn (WasteTransaction $item): bool => $item->buyer_name !== $first->buyer_name
            || $item->transaction_date->toDateString() !== $transactionDate)) {
            throw ValidationException::withMessages([
                'transaction_ids' => 'Gabungkan transaksi dengan pembeli dan tanggal yang sama.',
            ]);
        }

        return view('transactions.invoice', [
            'items' => $items,
            'buyerName' => $first->buyer_name,
            'transactionDate' => $first->transaction_date,
            'grandTotal' => round($items->sum(fn (WasteTransaction $item): float => (float) $item->net_amount), 2),
        ]);
    }

    private function validated(Request $request): array
    {
        $commonRules = [
            'buyer_name' => ['required', 'string', 'max:150'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
        ];

        if ($request->has('items')) {
            return $request->validate($commonRules + [
                'items' => ['required', 'array', 'min:1', 'max:25'],
                'items.*.id' => ['nullable', 'integer', 'distinct'],
                'items.*.waste_type_id' => ['required', 'integer', 'exists:waste_types,id'],
                'items.*.weight_kg' => ['required', 'numeric', 'gt:0', 'max:9999999'],
                'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
                'items.*.discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
                'items.*.notes' => ['nullable', 'string', 'max:2000'],
            ]);
        }

        $validated = $request->validate($commonRules + [
            'waste_type_id' => ['required', 'integer', 'exists:waste_types,id'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $itemFields = ['waste_type_id', 'weight_kg', 'unit_price', 'discount_percent', 'notes'];

        return [
            'buyer_name' => $validated['buyer_name'],
            'transaction_date' => $validated['transaction_date'],
            'items' => [array_intersect_key($validated, array_flip($itemFields))],
        ];
    }

    /**
     * @param  array{buyer_name: string, transaction_date: string, items: array<int, array<string, mixed>>}  $data
     * @param  Collection<int, WasteTransaction>  $existingItems
     */
    private function saveItems(array $data, string $batchCode, Collection $existingItems): float
    {
        $existingItemsById = $existingItems->keyBy('id');
        $retainedIds = [];
        $grandTotal = 0.0;

        foreach ($data['items'] as $index => $item) {
            $existingItem = isset($item['id'])
                ? $existingItemsById->get((int) $item['id'])
                : null;

            if (isset($item['id']) && ! $existingItem) {
                throw ValidationException::withMessages([
                    "items.$index.id" => 'Baris barang tidak ditemukan pada nota ini.',
                ]);
            }

            $savedItem = $this->saveItem($data, $item, $batchCode, $existingItem, $index);
            $retainedIds[] = $savedItem->id;
            $grandTotal = round($grandTotal + (float) $savedItem->net_amount, 2);
        }

        $idsToDelete = $existingItems->pluck('id')->diff($retainedIds);
        if ($idsToDelete->isNotEmpty()) {
            WasteTransaction::query()->whereIn('id', $idsToDelete)->delete();
        }

        return $grandTotal;
    }

    private function formatRupiah(float $amount): string
    {
        $decimals = $amount === round($amount) ? 0 : 2;

        return 'Rp'.number_format($amount, $decimals, ',', '.');
    }

    private function saveItem(
        array $data,
        array $item,
        string $batchCode,
        ?WasteTransaction $existing,
        int $index,
    ): WasteTransaction {
        $type = WasteType::where('is_active', true)->find($item['waste_type_id']);
        if (! $type && $existing?->waste_type_id === (int) $item['waste_type_id']) {
            $type = WasteType::withTrashed()->find($item['waste_type_id']);
        }
        if (! $type) {
            throw ValidationException::withMessages([
                "items.$index.waste_type_id" => 'Jenis barang tidak tersedia untuk nota baru.',
            ]);
        }

        $gross = round((float) $item['weight_kg'] * (float) $item['unit_price'], 2);
        if ($gross > 999999999999.99) {
            throw ValidationException::withMessages([
                "items.$index.weight_kg" => 'Nilai transaksi melebihi batas penyimpanan. Periksa kembali berat dan harga per kg.',
            ]);
        }
        $discount = round($gross * ((float) $item['discount_percent'] / 100), 2);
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
            'gross_amount' => $gross,
            'discount_amount' => $discount,
            'net_amount' => round($gross - $discount, 2),
        ];

        if ($existing) {
            $existing->update($attributes);

            return $existing;
        }

        return WasteTransaction::create($attributes);
    }

    /**
     * @return Collection<int, WasteTransaction>
     */
    private function batchItems(WasteTransaction $transaction): Collection
    {
        $query = WasteTransaction::query()->where('direction', 'out');

        if ($transaction->batch_code) {
            $query->where('batch_code', $transaction->batch_code);
        } else {
            $query->whereKey($transaction->id);
        }

        return $query->orderBy('id')->get();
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
