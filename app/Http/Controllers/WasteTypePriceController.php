<?php

namespace App\Http\Controllers;

use App\Models\WastePrice;
use App\Models\WasteType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WasteTypePriceController extends Controller
{
    public function index(Request $request): View
    {
        return $this->page($request);
    }

    public function create(Request $request): View
    {
        return $this->page($request, creating: true);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $type = WasteType::find($data['waste_type_id']);

        if (! $type) {
            throw ValidationException::withMessages([
                'waste_type_id' => 'Jenis barang tidak tersedia untuk pengaturan harga.',
            ]);
        }

        $price = $type->prices()->create([
            'buy_price' => $data['buy_price'],
            'discount_percent' => $data['discount_percent'],
            'effective_from' => $data['effective_from'],
        ]);

        return redirect()->route('waste-prices.index', [
            'waste_type' => $type->id,
            'price' => $price->id,
        ])->with('success', 'Harga barang berhasil ditambahkan.');
    }

    public function edit(Request $request, int $wastePrice): View
    {
        $price = WastePrice::findOrFail($wastePrice);
        $type = WasteType::findOrFail($price->waste_type_id);

        return $this->page($request, $type, $price);
    }

    public function update(Request $request, int $wastePrice): RedirectResponse
    {
        $price = WastePrice::findOrFail($wastePrice);
        $type = WasteType::findOrFail($price->waste_type_id);
        $data = $this->validated($request, $price);

        $price->update([
            'buy_price' => $data['buy_price'],
            'discount_percent' => $data['discount_percent'],
            'effective_from' => $data['effective_from'],
        ]);

        return redirect()->route('waste-prices.index', [
            'waste_type' => $type->id,
            'price' => $price->id,
        ])->with('success', 'Harga barang berhasil diperbarui.');
    }

    public function quote(int $wasteType, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $type = WasteType::withTrashed()->findOrFail($wasteType);
        $rate = $type->priceAt($validated['date'] ?? today()->toDateString());

        return response()->json([
            'unit_price' => $rate ? (float) $rate->buy_price : null,
            'discount_percent' => $rate ? (float) $rate->discount_percent : null,
        ]);
    }

    private function page(
        Request $request,
        ?WasteType $selectedType = null,
        ?WastePrice $selectedPrice = null,
        bool $creating = false,
    ): View {
        $search = trim((string) $request->query('search', ''));
        $query = WasteType::with('currentPrice')->orderBy('name');

        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $types = $query->paginate(12)->withQueryString();

        if (! $selectedType && $request->filled('waste_type')) {
            $selectedType = WasteType::findOrFail($request->query('waste_type'));
        }

        $selectedType ??= $types->first();

        if (! $selectedPrice && $selectedType && ! $creating && $request->filled('price')) {
            $selectedPrice = $selectedType->prices()->findOrFail($request->query('price'));
        }

        $selectedPrice ??= $creating
            ? new WastePrice(['effective_from' => today()])
            : $selectedType?->priceAt(today());

        return view('waste-prices.index', [
            'types' => $types,
            'selectedType' => $selectedType,
            'selectedPrice' => $selectedPrice,
            'priceHistory' => $selectedType
                ? $selectedType->prices()->orderByDesc('effective_from')->orderByDesc('id')->get()
                : collect(),
            'search' => $search,
            'creating' => $creating,
        ]);
    }

    private function validated(Request $request, ?WastePrice $price = null): array
    {
        $typeId = $price?->waste_type_id ?? $request->input('waste_type_id');

        $rules = [
            'buy_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'effective_from' => [
                'required',
                'date_format:Y-m-d',
                function ($attribute, $value, $fail) use ($typeId, $price): void {
                    $query = WastePrice::query()
                        ->where('waste_type_id', $typeId)
                        ->whereDate('effective_from', $value);

                    if ($price) {
                        $query->where('id', '!=', $price->id);
                    }

                    if ($query->exists()) {
                        $fail('Sudah ada harga barang untuk tanggal berlaku tersebut.');
                    }
                },
            ],
        ];

        if (! $price) {
            $rules['waste_type_id'] = ['required', 'integer', 'exists:waste_types,id'];
        }

        return $request->validate($rules);
    }
}
