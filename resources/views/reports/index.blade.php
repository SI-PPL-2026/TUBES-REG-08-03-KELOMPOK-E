@extends('layouts.app')

@section('title', 'Laporan dan Rekapitulasi')

@section('content')
    <div class="dashboard-heading report-heading">
        <div>
            <p class="eyebrow">RINGKASAN PER PERIODE</p>
            <h1>Laporan dan Rekapitulasi</h1>
        </div>
        <div class="report-export-actions">
            <a class="button button-primary" href="{{ route('reports.excel', $filters) }}"><span aria-hidden="true">↓</span> Unduh Excel</a>
        </div>
    </div>

    <form class="panel report-filter-panel" method="GET" action="{{ route('reports.index') }}">
        <div class="report-filter-grid">
            <div class="form-field">
                <label for="report-month">Periode laporan</label>
                <input id="report-month" name="month" type="month" value="{{ $filters['month'] }}" required>
            </div>
            <div class="form-field">
                <label for="report-type">Jenis barang</label>
                <select id="report-type" name="waste_type_id">
                    <option value="">Semua jenis barang</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->id }}" @selected($filters['waste_type_id'] === $type->id)>{{ $type->name }}{{ $type->trashed() ? ' (Diarsipkan)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <button class="button button-primary report-filter-button" type="submit">Terapkan filter</button>
        </div>
    </form>

    <section class="dashboard-stat-grid report-stat-grid" aria-label="Ringkasan {{ $monthLabel }}">
        <article class="dashboard-stat-card">
            <p>Nilai kotor</p>
            <strong>Rp{{ number_format($summary['gross_total'], 0, ',', '.') }}</strong>
            <small>Sebelum potongan</small>
        </article>
        <article class="dashboard-stat-card">
            <p>Total potongan</p>
            <strong>Rp{{ number_format($summary['discount_total'], 0, ',', '.') }}</strong>
            <small>Akumulasi potongan seluruh jenis</small>
        </article>
        <article class="dashboard-stat-card dashboard-stat-card-dark">
            <p>Nilai bersih</p>
            <strong>Rp{{ number_format($summary['net_total'], 0, ',', '.') }}</strong>
            <small>{{ number_format($summary['transaction_count'], 0, ',', '.') }} nota · {{ rtrim(rtrim(number_format($summary['total_weight'], 3, ',', '.'), '0'), ',') }} kg</small>
        </article>
    </section>

    <section class="panel recap-panel report-results-panel">
        <div class="panel-heading report-results-heading">
            <div>
                <h2>Laporan {{ $monthLabel }}</h2>
                <p>{{ $start->format('d') }}–{{ $end->translatedFormat('d F Y') }} · {{ $directionLabel }} · {{ $selectedType?->name ?? 'Semua jenis' }}</p>
            </div>
            <span class="badge badge-green">{{ number_format($summary['transaction_count'], 0, ',', '.') }} nota tercatat</span>
        </div>

        <div class="table-wrap">
            <table class="report-table">
                <thead>
                    <tr><th>Jenis barang</th><th>Nota</th><th>Berat (kg)</th><th>Nilai kotor</th><th>Potongan</th><th>Nilai bersih</th></tr>
                </thead>
                <tbody>
                    @forelse ($recapRows as $row)
                        <tr>
                            <td class="primary-cell">{{ $row['name'] }}</td>
                            <td>{{ number_format($row['transaction_count'], 0, ',', '.') }}</td>
                            <td>{{ rtrim(rtrim(number_format($row['total_weight'], 3, ',', '.'), '0'), ',') }}</td>
                            <td>Rp{{ number_format($row['gross_total'], 0, ',', '.') }}</td>
                            <td>Rp{{ number_format($row['discount_total'], 0, ',', '.') }}</td>
                            <td class="amount">Rp{{ number_format($row['net_total'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="dashboard-empty-cell">Belum ada transaksi pada periode dan filter ini.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total</th>
                        <th>{{ number_format($summary['transaction_count'], 0, ',', '.') }}</th>
                        <th>{{ rtrim(rtrim(number_format($summary['total_weight'], 3, ',', '.'), '0'), ',') }}</th>
                        <th>Rp{{ number_format($summary['gross_total'], 0, ',', '.') }}</th>
                        <th>Rp{{ number_format($summary['discount_total'], 0, ',', '.') }}</th>
                        <th>Rp{{ number_format($summary['net_total'], 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <div class="dashboard-footnote report-footnote">
        <span>Nilai bersih = nilai kotor − potongan. Nominal mengikuti harga pada tanggal masing-masing transaksi.</span>
        <span>Ringkasan hanya menghitung transaksi tersimpan.</span>
    </div>
@endsection
