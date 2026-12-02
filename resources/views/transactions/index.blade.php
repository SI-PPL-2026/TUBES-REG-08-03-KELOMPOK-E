@extends('layouts.app')

@section('title', 'Barang keluar')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">BARANG KELUAR</p><h1>Riwayat penimbangan</h1><p class="page-description">Daftar rincian barang yang dijual, diurutkan dari tanggal terbaru.</p></div>
        <a class="button button-primary" href="{{ route('transactions.create') }}">Catat penjualan</a>
    </div>

    @if ($transactions->isEmpty())
        <div class="panel empty-state"><span aria-hidden="true">K</span><strong>Belum ada barang keluar</strong><p>Transaksi yang sudah dicatat akan muncul di halaman ini.</p><a class="button button-primary" href="{{ route('transactions.create') }}">Catat penjualan</a></div>
    @else
        <section class="panel">
            <div class="panel-heading">
                <div><h2>Riwayat transaksi keluar</h2><p>{{ number_format($transactions->total(), 0, ',', '.') }} rincian penimbangan</p></div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Tanggal</th><th>Nama pembeli</th><th>Jenis sampah</th><th>Berat</th><th>Harga / kg</th><th>Potongan</th><th>Total bersih</th><th>Keterangan</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @foreach ($transactions as $transaction)
                        <tr>
                            <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                            <td>{{ $transaction->buyer_name ?: 'Tidak tercatat' }}</td>
                            <td class="primary-cell">{{ $transaction->waste_type_name }}</td>
                            <td>{{ number_format((float) $transaction->weight_kg, 3, ',', '.') }} kg</td>
                            <td>Rp{{ number_format((float) $transaction->unit_price, 0, ',', '.') }}</td>
                            <td>{{ number_format((float) $transaction->discount_percent, 2, ',', '.') }}%</td>
                            <td class="amount">Rp{{ number_format((float) $transaction->net_amount, 0, ',', '.') }}</td>
                            <td>{{ $transaction->notes ?: '-' }}</td>
                            <td><div class="row-actions">
                                <a class="button button-small button-soft" href="{{ route('transactions.show', $transaction) }}">Lihat</a>
                                <a class="button button-small button-outline" href="{{ route('transactions.edit', $transaction) }}">Ubah</a>
                                <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" data-confirm="Hapus rincian penimbangan ini?">@csrf @method('DELETE')<button class="button button-small button-danger" type="submit">Hapus</button></form>
                            </div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $transactions->links() }}</div>
        </section>
    @endif
@endsection
