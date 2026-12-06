@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">RINGKASAN BULANAN</p>
            <h1>Dashboard</h1>
        </div>
        <div class="dashboard-actions">
            <form class="month-filter" method="GET" action="{{ route('dashboard') }}">
                <label class="sr-only" for="dashboard-month">Pilih bulan laporan</label>
                <input id="dashboard-month" type="month" name="month" value="{{ $monthValue }}">
                <button class="button button-outline" type="submit">Tampilkan</button>
            </form>
            <a class="button button-primary" href="{{ route('incoming-transactions.create') }}">
                <span aria-hidden="true">＋</span> Catat sampah masuk
            </a>
        </div>
    </div>

    <section class="dashboard-stat-grid" aria-label="Ringkasan {{ $monthLabel }}">
        <article class="dashboard-stat-card">
            <p>Total sampah terkumpul</p>
            <strong>{{ rtrim(rtrim(number_format($stats['total_weight'], 1, ',', '.'), '0'), ',') }}<small> kg</small></strong>
            <small>
                @if ($stats['weight_change_percent'] === null)
                    {{ $stats['total_weight'] > 0 ? 'Belum ada pembanding' : 'Belum ada data bulan lalu' }}
                @else
                    {{ $stats['weight_change_percent'] > 0 ? '↑' : ($stats['weight_change_percent'] < 0 ? '↓' : '→') }}
                    {{ number_format(abs($stats['weight_change_percent']), 1, ',', '.') }}% dari {{ $previousMonthLabel }}
                @endif
            </small>
        </article>
        <article class="dashboard-stat-card">
            <p>Transaksi tercatat</p>
            <strong>{{ number_format($stats['transaction_count'], 0, ',', '.') }}<small> transaksi</small></strong>
            <small>Dari {{ number_format($stats['type_count'], 0, ',', '.') }} jenis sampah</small>
        </article>
        <article class="dashboard-stat-card dashboard-stat-card-dark">
            <p>Total nilai bersih</p>
            <strong>Rp{{ number_format($stats['total_net'], 0, ',', '.') }}</strong>
            <small>Setelah potongan per jenis</small>
        </article>
    </section>

    <section class="dashboard-content-grid">
        <article class="panel weekly-panel">
            <div class="panel-heading">
                <div>
                    <h2>Sampah terkumpul</h2>
                    <p>Distribusi berat setiap minggu di bulan {{ $monthLabel }}</p>
                </div>
                <strong class="panel-total">{{ rtrim(rtrim(number_format($stats['total_weight'], 1, ',', '.'), '0'), ',') }} kg</strong>
            </div>
            <div class="weekly-chart" role="img" aria-label="Grafik berat transaksi keluar per minggu">
                @foreach ($weeklyWeights as $week)
                    <div class="weekly-column">
                        <span class="weekly-value">{{ rtrim(rtrim(number_format($week['weight'], 1, ',', '.'), '0'), ',') }} kg</span>
                        <div class="weekly-bar-track">
                            <span class="weekly-bar {{ $week['weight'] === $maxWeeklyWeight && $week['weight'] > 0 ? 'weekly-bar-highlight' : '' }}"
                                style="height: {{ $maxWeeklyWeight > 0 ? ($week['weight'] / $maxWeeklyWeight * 100) : 0 }}%"
                                aria-label="{{ $week['label'] }}: {{ $week['weight'] }} kg"></span>
                        </div>
                        <span class="weekly-label">{{ $week['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <aside class="panel popular-panel">
            <p class="eyebrow">PILIHAN TERBANYAK</p>
            @if ($popularType)
                <h2>{{ $popularType['name'] }} memimpin bulan ini.</h2>
                <strong class="popular-weight">{{ rtrim(rtrim(number_format($popularType['total_weight'], 1, ',', '.'), '0'), ',') }} kg</strong>
                <p class="popular-share">
                    {{ $stats['total_weight'] > 0 ? number_format($popularType['total_weight'] / $stats['total_weight'] * 100, 1, ',', '.') : '0' }}% dari total berat
                </p>
            @else
                <h2>Belum ada jenis sampah teratas.</h2>
                <strong class="popular-weight">0 kg</strong>
                <p class="popular-share">0% dari total berat</p>
            @endif
        </aside>
    </section>

    <section class="panel recap-panel" id="rekap-bulanan">
        <div class="panel-heading">
            <div>
                <h2>Rekap per jenis sampah</h2>
                <p>Akumulasi transaksi keluar · {{ $monthLabel }}</p>
            </div>
            <a class="button button-outline" href="{{ route('dashboard.export', ['month' => $monthValue]) }}">
                <span aria-hidden="true">↓</span> Unduh laporan
            </a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Jenis sampah</th><th>Jumlah transaksi</th><th>Total berat</th><th>Nilai bersih</th></tr>
                </thead>
                <tbody>
                    @forelse ($recapRows as $row)
                        <tr>
                            <td class="primary-cell">{{ $row['name'] }}</td>
                            <td>{{ number_format($row['transaction_count'], 0, ',', '.') }} transaksi</td>
                            <td>{{ rtrim(rtrim(number_format($row['total_weight'], 1, ',', '.'), '0'), ',') }} kg</td>
                            <td class="amount">Rp{{ number_format($row['total_net'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="dashboard-empty-cell">Belum ada jenis sampah atau transaksi untuk bulan ini.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total bulan ini</th>
                        <th>{{ number_format($stats['transaction_count'], 0, ',', '.') }} transaksi</th>
                        <th>{{ rtrim(rtrim(number_format($stats['total_weight'], 1, ',', '.'), '0'), ',') }} kg</th>
                        <th>Rp{{ number_format($stats['total_net'], 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <div class="dashboard-footnote">
        <span>Ringkasan dihitung dari transaksi keluar yang tersimpan.</span>
        <span>Terakhir diperbarui {{ now()->translatedFormat('d M Y, H:i') }}</span>
    </div>
@endsection
