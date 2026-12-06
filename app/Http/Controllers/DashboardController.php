<?php

namespace App\Http\Controllers;

use App\Models\WasteTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', ['summary' => $this->outgoingSummary()]);
    }

    public function summary(): JsonResponse
    {
        $summary = $this->outgoingSummary();

        return response()->json([
            'total_weight' => (float) $summary->total_weight,
            'total_sales' => (float) $summary->total_sales,
        ]);
    }

    private function outgoingSummary(): object
    {
        return WasteTransaction::query()
            ->where('direction', 'out')
            ->selectRaw('COALESCE(SUM(weight_kg), 0) as total_weight, COALESCE(SUM(net_amount), 0) as total_sales')
            ->first();
    }
}
