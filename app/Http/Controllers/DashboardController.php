<?php

namespace App\Http\Controllers;

use App\Models\WasteTransaction;
use App\Models\WasteType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        [$monthValue, $monthStart, $monthEnd] = $this->selectedMonth($request);
        $monthTransactions = $this->outgoingTransactions($monthStart, $monthEnd);
        $summary = (clone $monthTransactions)
            ->selectRaw('COUNT(*) as transaction_count, COUNT(DISTINCT waste_type_name) as type_count, COALESCE(SUM(weight_kg), 0) as total_weight, COALESCE(SUM(net_amount), 0) as total_net')
            ->first();

        $previousMonthStart = $monthStart->copy()->subMonthNoOverflow();
        $previousMonthEnd = $previousMonthStart->copy()->endOfMonth();
        $previousWeight = $this->outgoingTransactions($previousMonthStart, $previousMonthEnd)
            ->sum('weight_kg');
        $weightChangePercent = (float) $previousWeight > 0
            ? (((float) $summary->total_weight - (float) $previousWeight) / (float) $previousWeight) * 100
            : null;

        $weeklyWeights = array_fill(0, 5, 0.0);
        foreach ($monthTransactions->get(['transaction_date', 'weight_kg']) as $transaction) {
            $weekIndex = min(4, intdiv($transaction->transaction_date->day - 1, 7));
            $weeklyWeights[$weekIndex] += (float) $transaction->weight_kg;
        }

        $recapRows = $this->recapRows($monthStart, $monthEnd);
        $popularType = $recapRows->first(fn (array $row): bool => $row['total_weight'] > 0);

        return view('dashboard', [
            'monthValue' => $monthValue,
            'monthLabel' => $monthStart->translatedFormat('F Y'),
            'previousMonthLabel' => $previousMonthStart->translatedFormat('F Y'),
            'stats' => [
                'transaction_count' => (int) $summary->transaction_count,
                'type_count' => (int) $summary->type_count,
                'total_weight' => (float) $summary->total_weight,
                'total_net' => (float) $summary->total_net,
                'weight_change_percent' => $weightChangePercent,
            ],
            'weeklyWeights' => collect($weeklyWeights)->map(fn (float $weight, int $index): array => [
                'label' => 'Minggu '.($index + 1),
                'weight' => round($weight, 3),
            ]),
            'maxWeeklyWeight' => max($weeklyWeights),
            'recapRows' => $recapRows,
            'popularType' => $popularType,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$monthValue, $monthStart, $monthEnd] = $this->selectedMonth($request);
        $recapRows = $this->recapRows($monthStart, $monthEnd);
        $filename = 'rekap-jenis-sampah-'.$monthValue.'.csv';

        return response()->streamDownload(function () use ($recapRows, $monthStart): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new RuntimeException('Berkas laporan tidak dapat dibuat.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                $this->writeCsvRow($output, ['Rekap per jenis sampah - '.$monthStart->translatedFormat('F Y')]);
                $this->writeCsvRow($output, ['Jenis sampah', 'Jumlah transaksi', 'Total berat (kg)', 'Nilai bersih (Rp)']);

                foreach ($recapRows as $row) {
                    $this->writeCsvRow($output, [
                        $this->safeSpreadsheetText($row['name']),
                        $row['transaction_count'],
                        number_format($row['total_weight'], 3, ',', '.'),
                        number_format($row['total_net'], 2, ',', '.'),
                    ]);
                }

                $this->writeCsvRow($output, [
                    'Total bulan ini',
                    $recapRows->sum('transaction_count'),
                    number_format($recapRows->sum('total_weight'), 3, ',', '.'),
                    number_format($recapRows->sum('total_net'), 2, ',', '.'),
                ]);
            } finally {
                fclose($output);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{string, Carbon, Carbon}
     */
    private function selectedMonth(Request $request): array
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $monthValue = $validated['month'] ?? now()->format('Y-m');
        $monthStart = Carbon::createFromFormat('Y-m-d', $monthValue.'-01')->startOfMonth();

        return [$monthValue, $monthStart, $monthStart->copy()->endOfMonth()];
    }

    private function outgoingTransactions(Carbon $start, Carbon $end): Builder
    {
        return WasteTransaction::query()
            ->where('direction', 'out')
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()]);
    }

    /**
     * @return Collection<int, array{name: string, transaction_count: int, total_weight: float, total_net: float}>
     */
    private function recapRows(Carbon $start, Carbon $end): Collection
    {
        $rows = WasteType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name')
            ->mapWithKeys(fn (string $name): array => [$name => [
                'name' => $name,
                'transaction_count' => 0,
                'total_weight' => 0.0,
                'total_net' => 0.0,
            ]]);

        $aggregates = $this->outgoingTransactions($start, $end)
            ->select('waste_type_name')
            ->selectRaw('COUNT(*) as transaction_count, COALESCE(SUM(weight_kg), 0) as total_weight, COALESCE(SUM(net_amount), 0) as total_net')
            ->groupBy('waste_type_name')
            ->orderByDesc(DB::raw('SUM(weight_kg)'))
            ->get();

        foreach ($aggregates as $aggregate) {
            $name = $aggregate->waste_type_name;
            $rows[$name] = [
                'name' => $name,
                'transaction_count' => (int) $aggregate->transaction_count,
                'total_weight' => (float) $aggregate->total_weight,
                'total_net' => (float) $aggregate->total_net,
            ];
        }

        return $rows->sortByDesc('total_weight')->values();
    }

    /**
     * @param  resource  $output
     * @param  array<int, string|int|float>  $row
     */
    private function writeCsvRow($output, array $row): void
    {
        if (fputcsv($output, $row, ';', '"', '\\') === false) {
            throw new RuntimeException('Baris laporan tidak dapat ditulis.');
        }
    }

    private function safeSpreadsheetText(string $value): string
    {
        return preg_match('/^[\t\r ]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }
}
