<?php

namespace App\Http\Controllers;

use App\Models\WastePrice;
use App\Models\WasteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WasteTypeController extends Controller
{
    public function index(): View
    {
        return view('waste-types.index', [
            'types' => WasteType::with('currentPrice')->withCount('transactions')->orderBy('name')->paginate(12),
        ]);
    }

    public function create(): View
    {
        return view('waste-types.form', [
            'type' => new WasteType,
            'price' => new WastePrice,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $price = [
            'buy_price' => $data['buy_price'],
            'discount_percent' => $data['discount_percent'],
        ];
        unset($data['buy_price'], $data['discount_percent']);

        DB::transaction(function () use ($data, $price): void {
            $type = WasteType::create($data);
            $this->saveDefaultPrice($type, $price);
        });

        return redirect()->route('waste-types.index')->with('success', 'Jenis sampah berhasil ditambahkan.');
    }

    public function edit(WasteType $wasteType): View
    {
        return view('waste-types.form', [
            'type' => $wasteType,
            'price' => $wasteType->currentPrice ?? new WastePrice,
        ]);
    }

    public function update(Request $request, WasteType $wasteType): RedirectResponse
    {
        $data = $this->validated($request, $wasteType);
        $price = [
            'buy_price' => $data['buy_price'],
            'discount_percent' => $data['discount_percent'],
        ];
        unset($data['buy_price'], $data['discount_percent']);

        DB::transaction(function () use ($data, $price, $wasteType): void {
            $wasteType->update($data);
            $this->saveDefaultPrice($wasteType, $price);
        });

        return redirect()->route('waste-types.index')->with('success', 'Jenis sampah berhasil diperbarui.');
    }

    public function destroy(WasteType $wasteType): RedirectResponse
    {
        $wasteType->delete();

        return redirect()->route('waste-types.index')->with('success', 'Jenis sampah dihapus dari daftar aktif. Riwayat transaksi tetap tersimpan.');
    }

    private function validated(Request $request, ?WasteType $type = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('waste_types', 'name')->ignore($type?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'buy_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
    }

    private function saveDefaultPrice(WasteType $type, array $price): void
    {
        $effectiveFrom = today()->toDateString();
        $currentPrice = $type->prices()->whereDate('effective_from', $effectiveFrom)->first();

        if ($currentPrice) {
            $currentPrice->update($price);

            return;
        }

        $type->prices()->create([
            ...$price,
            'effective_from' => $effectiveFrom,
        ]);
    }
}
