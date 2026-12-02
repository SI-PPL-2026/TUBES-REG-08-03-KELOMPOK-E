<?php

namespace App\Http\Controllers;

use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InboundTransactionController extends Controller
{
    public function index(): View
    {
        return view('incoming.index', [
            'transactions' => WasteTransaction::with('wasteType')
                ->where('direction', 'in')
                ->latest('transaction_date')
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('incoming.form', [
            'transaction' => new WasteTransaction(['transaction_date' => today()]),
            'types' => WasteType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        WasteTransaction::create($this->validated($request));

        return redirect()->route('incoming-transactions.index')->with('success', 'Barang masuk berhasil dicatat.');
    }

    public function edit(WasteTransaction $wasteTransaction): View
    {
        abort_unless($wasteTransaction->direction === 'in', 404);

        return view('incoming.form', [
            'transaction' => $wasteTransaction,
            'types' => WasteType::withTrashed()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, WasteTransaction $wasteTransaction): RedirectResponse
    {
        abort_unless($wasteTransaction->direction === 'in', 404);
        $wasteTransaction->update($this->validated($request, $wasteTransaction));

        return redirect()->route('incoming-transactions.index')->with('success', 'Data barang masuk berhasil diperbarui.');
    }

    public function destroy(WasteTransaction $wasteTransaction): RedirectResponse
    {
        abort_unless($wasteTransaction->direction === 'in', 404);
        $wasteTransaction->delete();

        return redirect()->route('incoming-transactions.index')->with('success', 'Catatan barang masuk berhasil dihapus.');
    }

    private function validated(Request $request, ?WasteTransaction $existing = null): array
    {
        $data = $request->validate([
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'waste_type_id' => ['required', 'integer', 'exists:waste_types,id'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $type = WasteType::where('is_active', true)->find($data['waste_type_id']);
        if (! $type && $existing?->waste_type_id === (int) $data['waste_type_id']) {
            $type = WasteType::withTrashed()->find($data['waste_type_id']);
        }
        if (! $type) {
            throw ValidationException::withMessages(['waste_type_id' => 'Jenis sampah tidak tersedia untuk pencatatan baru.']);
        }

        return $data + [
            'direction' => 'in',
            'waste_type_name' => $type->name,
            'unit_price' => 0,
            'discount_percent' => 0,
            'gross_amount' => 0,
            'discount_amount' => 0,
            'net_amount' => 0,
        ];
    }
}
