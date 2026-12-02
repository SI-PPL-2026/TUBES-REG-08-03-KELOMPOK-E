@extends('layouts.app')

@section('title', 'Barang masuk')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">BARANG MASUK</p><h1>Catatan barang masuk</h1><p class="page-description">Pencatatan ini bersifat opsional dan tidak membatasi transaksi keluar.</p></div>
        <a class="button button-primary" href="{{ route('incoming-transactions.create') }}">Catat barang masuk</a>
    </div>
    @if ($transactions->isEmpty())
        <div class="panel empty-state"><span aria-hidden="true">M</span><strong>Belum ada catatan barang masuk</strong><p>Anda dapat mencatat barang masuk di halaman ini bila diperlukan.</p><a class="button button-primary" href="{{ route('incoming-transactions.create') }}">Tambah catatan</a></div>
    @else
        <section class="panel">
            <div class="panel-heading"><div><h2>Riwayat barang masuk</h2><p>{{ number_format($transactions->total(), 0, ',', '.') }} catatan tersimpan</p></div></div>
            <div class="table-wrap"><table>
                <thead><tr><th>Tanggal</th><th>Nama pemasok</th><th>Jenis sampah</th><th>Berat</th><th>Keterangan</th><th>Aksi</th></tr></thead>
                <tbody>
                @foreach ($transactions as $transaction)
                    <tr>
                        <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                        <td>{{ $transaction->supplier_name ?: '-' }}</td>
                        <td class="primary-cell">{{ $transaction->waste_type_name }}</td>
                        <td>{{ number_format((float) $transaction->weight_kg, 3, ',', '.') }} kg</td>
                        <td>{{ $transaction->notes ?: '-' }}</td>
                        <td><div class="row-actions">
                            <a class="button button-small button-outline" href="{{ route('incoming-transactions.edit', $transaction) }}">Ubah</a>
                            <form method="POST" action="{{ route('incoming-transactions.destroy', $transaction) }}" data-confirm="Hapus catatan barang masuk ini?">@csrf @method('DELETE')<button class="button button-small button-danger" type="submit">Hapus</button></form>
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="pagination-wrap">{{ $transactions->links() }}</div>
        </section>
    @endif
@endsection
