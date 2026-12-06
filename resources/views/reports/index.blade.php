@extends('layouts.app')

@section('title', 'Laporan dan Rekapitulasi')

@section('content')
    <div class="dashboard-heading report-heading">
        <div>
            <p class="eyebrow">RINGKASAN PER PERIODE</p>
            <h1>Laporan dan Rekapitulasi</h1>
        </div>
        <div class="report-export-actions">
            <a class="button button-outline" href="{{ route('reports.excel', $filters) }}"><span aria-hidden="true">↓</span> Ekspor Excel</a>
            <a class="button button-primary" href="{{ route('reports.pdf', $filters) }}"><span aria-hidden="true">↓</span> Unduh PDF</a>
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
            <div class="form-field">
                <label for="report-direction">Arus barang</label>
                <select id="report-direction" name="direction">
                    <option value="all" @selected($filters['direction'] === 'all')>Semua arus</option>
                    <option value="in" @selected($filters['direction'] === 'in')>Barang masuk</option>
                    <option value="out" @selected($filters['direction'] === 'out')>Barang keluar</option>
                </select>
            </div>
            <div class="form-field">
                <label for="report-grouping">Tampilan</label>
                <select id="report-grouping" name="grouping">
                    <option value="monthly" @selected($filters['grouping'] === 'monthly')>Bulanan</option>
                    <option value="daily" @selected($filters['grouping'] === 'daily')>Harian</option>
                </select>
            </div>
            <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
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
            <small>{{ number_format($summary['transaction_count'], 0, ',', '.') }} transaksi · {{ rtrim(rtrim(number_format($summary['total_weight'], 3, ',', '.'), '0'), ',') }} kg</small>
        </article>
    </section>

    <section class="panel recap-panel report-results-panel">
        <div class="panel-heading report-results-heading">
            <div>
                <h2>Laporan {{ $monthLabel }}</h2>
                <p>{{ $start->format('d') }}–{{ $end->translatedFormat('d F Y') }} · {{ $directionLabel }} · {{ $selectedType?->name ?? 'Semua jenis' }}</p>
            </div>
            <span class="badge badge-green">{{ number_format($summary['transaction_count'], 0, ',', '.') }} transaksi tercatat</span>
        </div>

        <nav class="master-tabs report-tabs" aria-label="Jenis laporan">
            <a class="{{ $filters['tab'] === 'types' ? 'active' : '' }}" href="{{ route('reports.index', array_merge($filters, ['tab' => 'types'])) }}">{{ $filters['grouping'] === 'daily' ? 'Rekap per hari' : 'Rekap per jenis' }}</a>
            <a class="{{ $filters['tab'] === 'transactions' ? 'active' : '' }}" href="{{ route('reports.index', array_merge($filters, ['tab' => 'transactions'])) }}">Rincian transaksi</a>
        </nav>

        @if ($filters['tab'] === 'types')
            <div class="table-wrap">
                <table class="report-table">
                    <thead>
                        @if ($filters['grouping'] === 'daily')
                            <tr><th>Tanggal</th><th>Transaksi</th><th>Berat (kg)</th><th>Nilai kotor</th><th>Potongan</th><th>Nilai bersih</th></tr>
                        @else
                            <tr><th>Jenis barang</th><th>Transaksi</th><th>Berat (kg)</th><th>Nilai kotor</th><th>Potongan</th><th>Nilai bersih</th></tr>
                        @endif
                    </thead>
                    <tbody>
                        @forelse ($recapRows as $row)
                            <tr>
                                <td class="primary-cell">{{ $filters['grouping'] === 'daily' ? \Illuminate\Support\Carbon::parse($row['period'])->translatedFormat('d M Y') : $row['name'] }}</td>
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
        @else
            <div class="table-wrap">
                <table class="report-table report-detail-table">
                    <thead>
                        <tr><th>Tanggal</th><th>Arus</th><th>Nama pembeli/pemasok</th><th>Jenis barang</th><th>Berat (kg)</th><th>Harga satuan</th><th>Nilai kotor</th><th>Potongan</th><th>Nilai bersih</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $transaction)
                            <tr>
                                <td>{{ $transaction->transaction_date->translatedFormat('d M Y') }}</td>
                                <td>{{ $transaction->direction === 'in' ? 'Masuk' : 'Keluar' }}</td>
                                <td>{{ $transaction->direction === 'in' ? ($transaction->supplier_name ?: '—') : ($transaction->buyer_name ?: '—') }}</td>
                                <td class="primary-cell">{{ $transaction->waste_type_name }}</td>
                                <td>{{ rtrim(rtrim(number_format((float) $transaction->weight_kg, 3, ',', '.'), '0'), ',') }}</td>
                                <td>Rp{{ number_format((float) $transaction->unit_price, 0, ',', '.') }}</td>
                                <td>Rp{{ number_format((float) $transaction->gross_amount, 0, ',', '.') }}</td>
                                <td>Rp{{ number_format((float) $transaction->discount_amount, 0, ',', '.') }}</td>
                                <td class="amount">Rp{{ number_format((float) $transaction->net_amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="dashboard-empty-cell">Belum ada transaksi pada periode dan filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($transactions->hasPages())
                <div class="pagination-wrap">{{ $transactions->links() }}</div>
            @endif
        @endif
    </section>

    <div class="dashboard-footnote report-footnote">
        <span>Nilai bersih = nilai kotor − potongan. Nominal mengikuti harga pada tanggal masing-masing transaksi.</span>
        <span>Ringkasan hanya menghitung transaksi tersimpan.</span>
    </div>
@endsection
