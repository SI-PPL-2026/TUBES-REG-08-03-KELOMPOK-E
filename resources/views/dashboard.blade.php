@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">RINGKASAN KEGIATAN</p>
            <h1>Beranda</h1>
            <p class="page-description">Mulai pencatatan barang KSM Kedung Randu dari halaman ini.</p>
        </div>
        <a class="button button-primary" href="{{ route('transactions.create') }}">Catat penjualan</a>
    </div>

    <div class="stat-grid">
        <article class="stat-card">
            <span class="stat-icon mint" aria-hidden="true">J</span>
            <div><p>Jenis sampah aktif</p><strong>{{ number_format($typeCount, 0, ',', '.') }}</strong><small>jenis tersedia</small></div>
        </article>
    </div>

    <section class="panel">
        <div class="panel-heading">
            <div><h2>Penimbangan keluar terbaru</h2><p>Riwayat transaksi yang baru dicatat</p></div>
            <a class="text-link" href="{{ route('transactions.index') }}">Lihat riwayat</a>
        </div>
        @if ($latestTransactions->isEmpty())
            <div class="empty-state"><span aria-hidden="true">K</span><strong>Belum ada transaksi keluar</strong><p>Catat penjualan pertama untuk mulai mengisi riwayat.</p><a class="button button-soft" href="{{ route('transactions.create') }}">Catat penjualan</a></div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Tanggal</th><th>Pembeli</th><th>Jenis sampah</th><th>Berat</th><th>Total bersih</th></tr></thead>
                    <tbody>
                    @foreach ($latestTransactions as $transaction)
                        <tr>
                            <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                            <td>{{ $transaction->buyer_name ?: 'Tidak tercatat' }}</td>
                            <td>{{ $transaction->waste_type_name }}</td>
                            <td>{{ number_format((float) $transaction->weight_kg, 2, ',', '.') }} kg</td>
                            <td class="amount">Rp{{ number_format((float) $transaction->net_amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="quick-actions">
        <h2>Menu cepat</h2>
        <div class="quick-grid">
            <a href="{{ route('transactions.create') }}"><span aria-hidden="true">K</span><strong>Catat penjualan</strong><small>Masukkan penimbangan barang keluar</small></a>
            <a href="{{ route('incoming-transactions.create') }}"><span aria-hidden="true">M</span><strong>Catat barang masuk</strong><small>Catatan masuk tersedia bila diperlukan</small></a>
            <a href="{{ route('waste-types.index') }}"><span aria-hidden="true">J</span><strong>Kelola jenis sampah</strong><small>Atur harga acuan dan potongan default</small></a>
        </div>
    </section>
@endsection
