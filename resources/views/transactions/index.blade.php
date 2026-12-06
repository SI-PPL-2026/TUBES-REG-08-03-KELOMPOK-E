@extends('layouts.app')

@section('title', 'Barang keluar')

@section('content')
    <div class="incoming-page-heading">
        <div>
            <p class="eyebrow">PERGERAKAN STOK</p>
            <h1>Pencatatan Barang Keluar</h1>
            <p class="page-description">Riwayat sampah yang dijual, dikirim, atau dipindahkan dari penyimpanan.</p>
        </div>
        <a class="button button-primary" href="{{ route('transactions.create') }}">＋ Catat barang keluar</a>
    </div>

    <div class="incoming-notice outgoing-history-notice">
        <strong aria-hidden="true">i</strong>
        <div>
            <b>Stok tidak mengunci pencatatan barang keluar</b>
            <p>Data stok ditampilkan sebagai informasi. Transaksi tetap dapat dicatat meski stok tersedia 0 kg.</p>
        </div>
    </div>

    @if ($transactions->isEmpty())
        <div class="panel empty-state outgoing-empty-state">
            <span aria-hidden="true">↑</span>
            <strong>Belum ada barang keluar</strong>
            <p>Pencatatan yang sudah disimpan akan muncul di riwayat ini.</p>
            <a class="button button-primary" href="{{ route('transactions.create') }}">Catat barang keluar</a>
        </div>
    @else
        <section class="panel outgoing-history-panel">
            <div class="panel-heading">
                <div><h2>Riwayat sampah keluar</h2><p>{{ number_format($transactions->total(), 0, ',', '.') }} pencatatan</p></div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Tanggal</th><th>Tujuan / penerima</th><th>Jumlah jenis</th><th>Total berat</th><th>Total bersih</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($transactions as $transaction)
                        <tr>
                            <td>{{ $transaction->transaction_date->format('d M Y') }}</td>
                            <td class="primary-cell">{{ $transaction->buyer_name ?: 'Tidak tercatat' }}</td>
                            <td>{{ number_format((int) $transaction->type_count, 0, ',', '.') }} jenis</td>
                            <td>{{ number_format((float) $transaction->total_weight, 3, ',', '.') }} kg</td>
                            <td class="amount">Rp{{ number_format((float) $transaction->total_net, 0, ',', '.') }}</td>
                            <td>
                                <a class="button button-small button-soft" href="{{ route('transactions.show', $transaction->id) }}">Lihat</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $transactions->links() }}</div>
        </section>
    @endif
@endsection
