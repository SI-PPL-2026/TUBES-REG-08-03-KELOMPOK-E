<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\WasteTransaction;
use App\Models\WasteType;
use App\Services\ReportFileBuilder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $report = $this->report($request);
        $transactions = $this->transactionQuery($report['filters'], $report['start'], $report['end']);

        return view('reports.index', [
            ...$report,
            'types' => WasteType::withTrashed()->orderBy('name')->get(['id', 'name']),
            'transactions' => $transactions
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function excel(Request $request, ReportFileBuilder $files): StreamedResponse
    {
        $report = $this->report($request, includeTransactions: true);
        $filename = 'laporan-rekap-'.$report['filters']['month'].'.xlsx';
        $content = $files->excel($report);

        return response()->streamDownload(
            static fn () => print $content,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function pdf(Request $request, ReportFileBuilder $files): StreamedResponse
    {
        $report = $this->report($request, includeTransactions: true);
        $filename = 'laporan-rekap-'.$report['filters']['month'].'.pdf';
        $content = $files->pdf($report);

        return response()->streamDownload(
            static fn () => print $content,
            $filename,
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * @return array{
     *     filters: array{month: string, waste_type_id: ?int, direction: string, grouping: string, tab: string},
     *     monthLabel: string,
     *     start: Carbon,
     *     end: Carbon,
     *     selectedType: ?WasteType,
     *     directionLabel: string,
     *     summary: array{transaction_count: int, total_weight: float, gross_total: float, discount_total: float, net_total: float},
     *     recapRows: Collection<int, array{period: ?string, name: string, transaction_count: int, total_weight: float, gross_total: float, discount_total: float, net_total: float}>,
     *     allTransactions: Collection<int, WasteTransaction>
     * }
     */
    private function report(Request $request, bool $includeTransactions = false): array
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'waste_type_id' => ['nullable', 'integer', 'exists:waste_types,id'],
            'direction' => ['nullable', Rule::in(['all', 'in', 'out'])],
            'grouping' => ['nullable', Rule::in(['monthly', 'daily'])],
            'tab' => ['nullable', Rule::in(['types', 'transactions'])],
        ]);
        $month = $validated['month'] ?? now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $typeId = isset($validated['waste_type_id']) ? (int) $validated['waste_type_id'] : null;
        $settings = AppSetting::query()->find(1);
        $filters = [
            'month' => $month,
            'waste_type_id' => $typeId,
            'direction' => $validated['direction'] ?? $settings?->report_default_direction ?? 'in',
            'grouping' => $validated['grouping'] ?? $settings?->report_default_grouping ?? 'monthly',
            'tab' => $validated['tab'] ?? 'types',
        ];
        $selectedType = $typeId ? WasteType::withTrashed()->findOrFail($typeId) : null;
        $query = $this->transactionQuery($filters, $start, $end);
        $aggregate = (clone $query)->selectRaw(
            'COUNT(DISTINCT batch_code) + COALESCE(SUM(CASE WHEN batch_code IS NULL THEN 1 ELSE 0 END), 0) as transaction_count,
            COALESCE(SUM(weight_kg), 0) as total_weight,
            COALESCE(SUM(gross_amount), 0) as gross_total,
            COALESCE(SUM(discount_amount), 0) as discount_total,
            COALESCE(SUM(net_amount), 0) as net_total'
        )->first();

        $summary = [
            'transaction_count' => (int) $aggregate->transaction_count,
            'total_weight' => (float) $aggregate->total_weight,
            'gross_total' => (float) $aggregate->gross_total,
            'discount_total' => (float) $aggregate->discount_total,
            'net_total' => (float) $aggregate->net_total,
        ];
        $recapRows = $this->recapRows($query, $filters, $selectedType);

        return [
            'filters' => $filters,
            'monthLabel' => $start->translatedFormat('F Y'),
            'start' => $start,
            'end' => $end,
            'selectedType' => $selectedType,
            'directionLabel' => match ($filters['direction']) {
                'in' => 'Barang masuk',
                'out' => 'Barang keluar',
                default => 'Semua arus',
            },
            'summary' => $summary,
            'recapRows' => $recapRows,
            'allTransactions' => $includeTransactions
                ? (clone $query)->orderBy('transaction_date')->orderBy('id')->get()
                : collect(),
        ];
    }

    private function transactionQuery(array $filters, Carbon $start, Carbon $end): Builder
    {
        return WasteTransaction::query()
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->when($filters['waste_type_id'], fn (Builder $query, int $typeId) => $query->where('waste_type_id', $typeId))
            ->when($filters['direction'] !== 'all', fn (Builder $query) => $query->where('direction', $filters['direction']));
    }

    /**
     * @return Collection<int, array{period: ?string, name: string, transaction_count: int, total_weight: float, gross_total: float, discount_total: float, net_total: float}>
     */
    private function recapRows(Builder $query, array $filters, ?WasteType $selectedType): Collection
    {
        $rows = collect();

        if ($filters['grouping'] === 'daily') {
            $aggregates = (clone $query)
                ->select('transaction_date')
                ->selectRaw(
                    'COUNT(DISTINCT batch_code) + COALESCE(SUM(CASE WHEN batch_code IS NULL THEN 1 ELSE 0 END), 0) as transaction_count,
                    COALESCE(SUM(weight_kg), 0) as total_weight,
                    COALESCE(SUM(gross_amount), 0) as gross_total,
                    COALESCE(SUM(discount_amount), 0) as discount_total,
                    COALESCE(SUM(net_amount), 0) as net_total'
                )
                ->groupBy('transaction_date')
                ->orderBy('transaction_date')
                ->get();

            foreach ($aggregates as $aggregate) {
                $rows->push($this->row(
                    $aggregate,
                    Carbon::parse($aggregate->transaction_date)->toDateString(),
                    '',
                ));
            }

            return $rows;
        }

        $names = $selectedType
            ? collect()
            : WasteType::withTrashed()->orderBy('name')->pluck('name');

        foreach ($names as $name) {
            $rows->put($name, [
                'period' => null,
                'name' => $name,
                'transaction_count' => 0,
                'total_weight' => 0.0,
                'gross_total' => 0.0,
                'discount_total' => 0.0,
                'net_total' => 0.0,
            ]);
        }

        $aggregates = (clone $query)
            ->select('waste_type_name')
            ->selectRaw(
                'COUNT(DISTINCT batch_code) + COALESCE(SUM(CASE WHEN batch_code IS NULL THEN 1 ELSE 0 END), 0) as transaction_count,
                COALESCE(SUM(weight_kg), 0) as total_weight,
                COALESCE(SUM(gross_amount), 0) as gross_total,
                COALESCE(SUM(discount_amount), 0) as discount_total,
                COALESCE(SUM(net_amount), 0) as net_total'
            )
            ->groupBy('waste_type_name')
            ->get();

        foreach ($aggregates as $aggregate) {
            $rows->put($aggregate->waste_type_name, $this->row($aggregate, null, $aggregate->waste_type_name));
        }

        if ($selectedType && $rows->isEmpty()) {
            $rows->put($selectedType->name, [
                'period' => null,
                'name' => $selectedType->name,
                'transaction_count' => 0,
                'total_weight' => 0.0,
                'gross_total' => 0.0,
                'discount_total' => 0.0,
                'net_total' => 0.0,
            ]);
        }

        return $rows->sort(function (array $left, array $right): int {
            $weightOrder = $right['total_weight'] <=> $left['total_weight'];

            return $weightOrder !== 0 ? $weightOrder : strcasecmp($left['name'], $right['name']);
        })->values();
    }

    private function row(object $aggregate, ?string $period, string $name): array
    {
        return [
            'period' => $period,
            'name' => $name,
            'transaction_count' => (int) $aggregate->transaction_count,
            'total_weight' => (float) $aggregate->total_weight,
            'gross_total' => (float) $aggregate->gross_total,
            'discount_total' => (float) $aggregate->discount_total,
            'net_total' => (float) $aggregate->net_total,
        ];
    }
}
