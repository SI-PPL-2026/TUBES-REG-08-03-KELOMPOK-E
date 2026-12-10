@extends('layouts.app')

@section('title', 'Barang masuk')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">RIWAYAT SETORAN</p>
            <h1>Pencatatan Barang Masuk</h1>
            <p class="page-description">Kelola setoran sampah yang dicatat dari warga atau sumber lainnya.</p>
        </div>
        <a class="button button-primary" href="{{ route('incoming-transactions.create') }}">＋ Catat barang masuk</a>
    </div>

    @if ($transactions->isEmpty())
        <div class="panel empty-state">
            <span aria-hidden="true">↓</span>
            <strong>Belum ada catatan barang masuk</strong>
            <p>Form setoran siap digunakan. Catatan yang disimpan akan muncul di sini.</p>
            <a class="button button-primary" href="{{ route('incoming-transactions.create') }}">Catat setoran pertama</a>
        </div>
    @else
        <section class="panel">
            <div class="panel-heading">
                <div><h2>Riwayat setoran</h2><p>{{ number_format($transactions->total(), 0, ',', '.') }} setoran tersimpan</p></div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Tanggal</th><th>No. setoran</th><th>Nama penyetor</th><th>Jenis sampah</th><th>Total berat</th><th>Nilai bersih</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                                <td class="primary-cell">TRX-{{ $transaction->transaction_date->format('Ymd') }}-{{ str_pad((string) $transaction->id, 3, '0', STR_PAD_LEFT) }}</td>
                                <td>{{ $transaction->supplier_name ?: 'Tidak tercatat' }}</td>
                                <td>{{ number_format($transaction->type_count, 0, ',', '.') }} jenis</td>
                                <td>{{ rtrim(rtrim(number_format((float) $transaction->total_weight, 3, ',', '.'), '0'), ',') }} kg</td>
                                <td class="amount">Rp{{ number_format((float) $transaction->total_net, 0, ',', '.') }}</td>
                                <td>
                                    <div class="row-actions">
                                        <a class="button button-small button-outline" href="{{ route('incoming-transactions.edit', $transaction) }}">Ubah</a>
                                        <form method="POST" action="{{ route('incoming-transactions.destroy', $transaction) }}" data-confirm="Hapus seluruh rincian setoran ini?">
                                            @csrf @method('DELETE')
                                            <button class="button button-small button-danger" type="submit">Hapus</button>
                                        </form>
                                    </div>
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
