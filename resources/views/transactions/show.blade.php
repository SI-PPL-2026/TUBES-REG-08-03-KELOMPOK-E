@extends('layouts.app')

@section('title', 'Detail barang keluar')

@section('content')
    <div class="page-heading outgoing-detail-heading">
        <div>
            <p class="eyebrow">PERGERAKAN STOK</p>
            <h1>Detail Barang Keluar</h1>
            <p class="page-description">{{ $transaction->buyer_name ?: 'Penerima tidak tercatat' }} · {{ $transaction->transaction_date->format('d M Y') }}</p>
        </div>
        <div class="heading-actions no-print">
            <a class="button button-outline" href="{{ route('transactions.index') }}">Kembali</a>
            <button class="button button-soft" type="button" onclick="window.print()">Cetak nota</button>
            <a class="button button-primary" href="{{ route('transactions.edit', $transaction) }}">Ubah</a>
            <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" data-confirm="Hapus seluruh pencatatan barang keluar ini?">
                @csrf
                @method('DELETE')
                <button class="button button-danger" type="submit">Hapus</button>
            </form>
        </div>
    </div>

    <section class="panel outgoing-invoice-panel">
        <div class="outgoing-invoice-header">
            <div>
                <p class="eyebrow">SISTEM PENGELOLAAN BARANG</p>
                <h2>Rincian barang keluar</h2>
            </div>
            <dl>
                <div><dt>Tanggal</dt><dd>{{ $transaction->transaction_date->format('d/m/Y') }}</dd></div>
                <div><dt>Tujuan / penerima</dt><dd>{{ $transaction->buyer_name ?: 'Tidak tercatat' }}</dd></div>
            </dl>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>No.</th><th>Jenis sampah</th><th>Berat</th><th>Harga / kg</th><th>Potongan</th><th>Total bersih</th><th>Keterangan</th></tr>
                </thead>
                <tbody>
                @foreach ($items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="primary-cell">{{ $item->waste_type_name }}</td>
                        <td>{{ number_format((float) $item->weight_kg, 3, ',', '.') }} kg</td>
                        <td>Rp{{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                        <td>{{ number_format((float) $item->discount_percent, 2, ',', '.') }}%</td>
                        <td class="amount">Rp{{ number_format((float) $item->net_amount, 0, ',', '.') }}</td>
                        <td>{{ $item->notes ?: '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                    <tr><th colspan="2">Total</th><th>{{ number_format($totalWeight, 3, ',', '.') }} kg</th><th></th><th></th><th>Rp{{ number_format($totalNet, 0, ',', '.') }}</th><th></th></tr>
                </tfoot>
            </table>
        </div>
        <dl class="outgoing-invoice-totals">
            <div><dt>Nilai kotor</dt><dd>Rp{{ number_format($totalGross, 0, ',', '.') }}</dd></div>
            <div><dt>Total potongan</dt><dd>− Rp{{ number_format($totalDiscount, 0, ',', '.') }}</dd></div>
            <div class="outgoing-invoice-net"><dt>Total bersih</dt><dd>Rp{{ number_format($totalNet, 0, ',', '.') }}</dd></div>
        </dl>
    </section>
@endsection
