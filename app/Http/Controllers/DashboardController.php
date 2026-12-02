<?php

namespace App\Http\Controllers;

use App\Models\WasteTransaction;
use App\Models\WasteType;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'typeCount' => WasteType::where('is_active', true)->count(),
            'latestTransactions' => WasteTransaction::query()
                ->where('direction', 'out')
                ->latest('transaction_date')
                ->latest('id')
                ->limit(8)
                ->get(),
        ]);
    }
}
