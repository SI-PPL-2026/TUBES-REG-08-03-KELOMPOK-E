@extends('layouts.app')

@section('title', 'Nota Penjualan')

@section('content')
    <div class="invoice-actions">
        <a class="button button-outline" href="{{ route('transactions.index') }}">Kembali ke riwayat</a>
        <button class="button button-primary" type="button" onclick="window.print()">Cetak nota</button>
    </div>

    <article class="panel invoice-document">
        <header class="invoice-header">
            <div>
                <p class="eyebrow">BUKTI PENJUALAN</p>
                <h1>Nota Penjualan</h1>
            </div>
            <dl>
                <div><dt>Tanggal</dt><dd>{{ $transactionDate->translatedFormat('d F Y') }}</dd></div>
                <div><dt>Nama pembeli</dt><dd>{{ $buyerName }}</dd></div>
            </dl>
        </header>

        <div class="table-wrap">
            <table class="invoice-items-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Jenis barang</th>
                        <th>Berat (kg)</th>
                        <th>Harga satuan</th>
                        <th>Potongan (%)</th>
                        <th>Total bersih</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="primary-cell">{{ $item->waste_type_name }}</td>
                            <td>{{ rtrim(rtrim(number_format((float) $item->weight_kg, 3, ',', '.'), '0'), ',') }}</td>
                            <td>Rp{{ number_format((float) $item->unit_price, 2, ',', '.') }}</td>
                            <td>{{ rtrim(rtrim(number_format((float) $item->discount_percent, 2, ',', '.'), '0'), ',') }}%</td>
                            <td class="amount">Rp{{ number_format((float) $item->net_amount, 2, ',', '.') }}</td>
                            <td>{{ $item->notes ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="invoice-total">
            <span>Grand total</span>
            <strong>Rp{{ number_format($grandTotal, 2, ',', '.') }}</strong>
        </div>
        <p class="invoice-thank-you">Terima kasih atas transaksi Anda.</p>
    </article>
@endsection
