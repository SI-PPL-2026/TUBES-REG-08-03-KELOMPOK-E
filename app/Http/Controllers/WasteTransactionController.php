<?php

namespace App\Http\Controllers;

use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WasteTransactionController extends Controller
{
    public function index(): View
    {
        return view('transactions.index', [
            'transactions' => WasteTransaction::with('wasteType')
                ->where('direction', 'out')
                ->latest('transaction_date')
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('transactions.form', [
            'transaction' => new WasteTransaction,
            'types' => WasteType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'buyer_name' => ['required', 'string', 'max:150'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'waste_type_id' => ['required', 'integer', 'exists:waste_types,id'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $type = $this->activeWasteType($validated['waste_type_id']);

        $transaction = WasteTransaction::create($this->amounts($validated) + [
            'direction' => 'out',
            'buyer_name' => $validated['buyer_name'],
            'transaction_date' => $validated['transaction_date'],
            'waste_type_id' => $type->id,
            'waste_type_name' => $type->name,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Penimbangan keluar berhasil disimpan.');
    }

    public function show(WasteTransaction $wasteTransaction): View
    {
        abort_unless($wasteTransaction->direction === 'out', 404);
        $wasteTransaction->load('wasteType');

        return view('transactions.show', ['transaction' => $wasteTransaction]);
    }

    public function edit(WasteTransaction $wasteTransaction): View
    {
        abort_unless($wasteTransaction->direction === 'out', 404);

        return view('transactions.form', [
            'transaction' => $wasteTransaction,
            'types' => WasteType::withTrashed()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, WasteTransaction $wasteTransaction): RedirectResponse
    {
        abort_unless($wasteTransaction->direction === 'out', 404);

        $validated = $request->validate([
            'buyer_name' => ['required', 'string', 'max:150'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'waste_type_id' => ['required', 'integer', 'exists:waste_types,id'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $type = $this->activeWasteType($validated['waste_type_id'], $wasteTransaction->waste_type_id);

        DB::transaction(function () use ($wasteTransaction, $validated, $type): void {
            $wasteTransaction->update($this->amounts($validated) + [
                'buyer_name' => $validated['buyer_name'],
                'transaction_date' => $validated['transaction_date'],
                'waste_type_id' => $type->id,
                'waste_type_name' => $type->name,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return redirect()->route('transactions.show', $wasteTransaction)
            ->with('success', 'Penimbangan keluar berhasil diperbarui.');
    }

    public function destroy(WasteTransaction $wasteTransaction): RedirectResponse
    {
        abort_unless($wasteTransaction->direction === 'out', 404);
        $wasteTransaction->delete();

        return redirect()->route('transactions.index')
            ->with('success', 'Catatan penimbangan berhasil dihapus.');
    }

    private function activeWasteType(int|string $id, ?int $existingId = null): WasteType
    {
        $type = WasteType::where('is_active', true)->find($id);

        if (! $type && $existingId === (int) $id) {
            $type = WasteType::withTrashed()->find($id);
        }

        if (! $type) {
            throw ValidationException::withMessages([
                'waste_type_id' => 'Jenis sampah tidak tersedia untuk transaksi baru.',
            ]);
        }

        return $type;
    }

    private function amounts(array $data): array
    {
        $gross = round((float) $data['weight_kg'] * (float) $data['unit_price'], 2);

        if ($gross > 999999999999.99) {
            throw ValidationException::withMessages([
                'weight_kg' => 'Nilai transaksi melebihi batas penyimpanan. Periksa kembali berat dan harga per kg.',
            ]);
        }

        $discount = round($gross * ((float) $data['discount_percent'] / 100), 2);

        return [
            'weight_kg' => $data['weight_kg'],
            'unit_price' => $data['unit_price'],
            'discount_percent' => $data['discount_percent'],
            'gross_amount' => $gross,
            'discount_amount' => $discount,
            'net_amount' => round($gross - $discount, 2),
        ];
    }
}
