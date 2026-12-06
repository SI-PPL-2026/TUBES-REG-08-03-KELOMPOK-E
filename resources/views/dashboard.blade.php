@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">RUANG KELOLA</p>
            <h1>Dashboard</h1>
            <p class="page-description">Ringkasan otomatis seluruh berat dan penjualan bersih barang keluar.</p>
        </div>
    </div>

    <section class="dashboard-stat-grid dashboard-overview-grid"
        aria-label="Ringkasan barang keluar"
        data-dashboard-summary
        data-summary-url="{{ route('dashboard.summary') }}">
        <article class="dashboard-stat-card">
            <p>Total berat keluar</p>
            <strong><span data-dashboard-total-weight>{{ rtrim(rtrim(number_format((float) $summary->total_weight, 3, ',', '.'), '0'), ',') }}</span><small> kg</small></strong>
            <small>Akumulasi seluruh transaksi keluar</small>
        </article>
        <article class="dashboard-stat-card dashboard-stat-card-dark">
            <p>Total penjualan bersih</p>
            <strong>Rp<span data-dashboard-total-sales>{{ number_format((float) $summary->total_sales, 2, ',', '.') }}</span></strong>
            <small>Setelah potongan transaksi</small>
        </article>
    </section>
    <small class="dashboard-summary-status" data-dashboard-summary-status role="status" aria-live="polite"></small>

    <section class="dashboard-content-grid dashboard-feature-grid" aria-label="Fitur utama">
        <a class="panel help-quick-link" href="{{ route('incoming-transactions.index') }}">
            Pencatatan barang masuk
            <span>Catat, ubah, atau hapus setoran secara opsional.</span>
        </a>
        <a class="panel help-quick-link" href="{{ route('transactions.index') }}">
            Pencatatan barang keluar
            <span>Catat beberapa item untuk satu pembeli dalam satu nota.</span>
        </a>
        <a class="panel help-quick-link" href="{{ route('waste-types.index') }}">
            Pengelolaan data barang
            <span>Atur jenis barang, harga acuan, dan potongan default.</span>
        </a>
        <a class="panel help-quick-link" href="{{ route('reports.index') }}">
            Laporan dan rekapitulasi
            <span>Filter penjualan bulanan berdasarkan jenis barang.</span>
        </a>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/dashboard-summary.js') }}" defer></script>
@endpush
