<?php

namespace App\Http\Controllers;

use App\Models\WasteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WasteTypeController extends Controller
{
    public function index(Request $request): View
    {
        return $this->page($request);
    }

    public function create(Request $request): View
    {
        return $this->page($request, new WasteType(['unit' => 'kg', 'is_active' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $type = DB::transaction(function () use ($data): WasteType {
            $type = WasteType::create($data);
            $this->saveCurrentPrice($type, $data);

            return $type;
        });

        return redirect()->route('waste-types.index', ['edit' => $type->id])
            ->with('success', 'Jenis barang berhasil ditambahkan.');
    }

    public function edit(Request $request, int $wasteType): View
    {
        $type = WasteType::withTrashed()->findOrFail($wasteType);

        return $this->page($request, $type);
    }

    public function update(Request $request, int $wasteType): RedirectResponse
    {
        $type = WasteType::withTrashed()->findOrFail($wasteType);
        $data = $this->validated($request, $type);

        DB::transaction(function () use ($type, $data): void {
            $type->update($data);
            $this->saveCurrentPrice($type, $data);
        });

        return redirect()->route('waste-types.index', [
            'edit' => $type->id,
            'status' => $type->trashed() ? 'archived' : 'all',
        ])->with('success', 'Data barang berhasil diperbarui.');
    }

    public function destroy(int $wasteType): RedirectResponse
    {
        $type = WasteType::findOrFail($wasteType);
        $type->delete();

        return redirect()->route('waste-types.index', [
            'edit' => $type->id,
            'status' => 'archived',
        ])->with('success', 'Jenis barang diarsipkan. Riwayat transaksi tetap tersimpan.');
    }

    public function restore(int $wasteType): RedirectResponse
    {
        $type = WasteType::onlyTrashed()->findOrFail($wasteType);
        $type->restore();

        return redirect()->route('waste-types.index', [
            'edit' => $type->id,
            'status' => 'all',
        ])->with('success', 'Jenis barang berhasil dipulihkan.');
    }

    private function page(Request $request, ?WasteType $selectedType = null): View
    {
        $status = $request->query('status', 'all');
        if (! in_array($status, ['all', 'active', 'archived'], true)) {
            $status = 'all';
        }

        $search = trim((string) $request->query('search', ''));
        $query = WasteType::withTrashed()
            ->with('currentPrice')
            ->withCount('transactions')
            ->orderBy('name');

        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        if ($status === 'active') {
            $query->whereNull('deleted_at')->where('is_active', true);
        } elseif ($status === 'archived') {
            $query->onlyTrashed();
        }

        $types = $query->paginate(12)->withQueryString();

        if (! $selectedType && $request->filled('edit')) {
            $selectedType = WasteType::withTrashed()
                ->with('currentPrice')
                ->findOrFail($request->query('edit'));
        }

        $selectedType ??= $types->first() ?? new WasteType(['unit' => 'kg', 'is_active' => true]);

        return view('waste-types.index', [
            'types' => $types,
            'type' => $selectedType,
            'status' => $status,
            'search' => $search,
            'currentPrice' => $selectedType->priceAt(today()),
            'counts' => [
                'all' => WasteType::withTrashed()->count(),
                'active' => WasteType::where('is_active', true)->count(),
                'archived' => WasteType::onlyTrashed()->count(),
            ],
        ]);
    }

    private function validated(Request $request, ?WasteType $type = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('waste_types', 'name')->ignore($type?->id)],
            'unit' => ['required', Rule::in(['kg'])],
            'buy_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function saveCurrentPrice(WasteType $type, array $data): void
    {
        $price = $type->prices()
            ->whereDate('effective_from', today()->toDateString())
            ->first();

        if ($price) {
            $price->update([
                'buy_price' => $data['buy_price'],
                'discount_percent' => $data['discount_percent'],
            ]);

            return;
        }

        $type->prices()->create([
            'buy_price' => $data['buy_price'],
            'discount_percent' => $data['discount_percent'],
            'effective_from' => today()->toDateString(),
        ]);
    }
}
