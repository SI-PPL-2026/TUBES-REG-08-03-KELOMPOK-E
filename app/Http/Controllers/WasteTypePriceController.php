<?php

namespace App\Http\Controllers;

use App\Models\WasteType;
use Illuminate\Http\JsonResponse;

class WasteTypePriceController extends Controller
{
    public function quote(WasteType $wasteType): JsonResponse
    {
        $rate = $wasteType->currentPrice;

        return response()->json([
            'unit_price' => $rate ? (float) $rate->buy_price : null,
            'discount_percent' => $rate ? (float) $rate->discount_percent : null,
        ]);
    }
}
