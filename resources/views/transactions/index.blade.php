@extends('layouts.app')

@section('title', 'Barang keluar')

@section('content')
    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Periksa pilihan transaksi.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="incoming-page-heading">
        <div>
            <p class="eyebrow">RIWAYAT PENIMBANGAN</p>
            <h1>Pencatatan Barang Keluar</h1>
            <p class="page-description">Riwayat transaksi keluar, diurutkan dari tanggal terbaru.</p>
        </div>
        <a class="button button-primary" href="{{ route('transactions.create') }}">＋ Catat barang keluar</a>
    </div>

    <div class="incoming-notice outgoing-history-notice">
        <strong aria-hidden="true">i</strong>
        <div>
            <b>Stok tidak mengunci pencatatan</b>
            <p>Barang keluar tetap dapat dicatat meski stok tersedia 0 kg.</p>
        </div>
    </div>

    <section class="dashboard-stat-grid" aria-label="Rekapitulasi barang keluar">
        <article class="dashboard-stat-card">
            <p>Total berat keluar</p>
            <strong>{{ rtrim(rtrim(number_format((float) $summary->total_weight, 3, ',', '.'), '0'), ',') }}<small> kg</small></strong>
        </article>
        <article class="dashboard-stat-card dashboard-stat-card-dark">
            <p>Total penjualan bersih</p>
            <strong>Rp{{ number_format((float) $summary->total_net, 0, ',', '.') }}</strong>
        </article>
        <article class="dashboard-stat-card">
            <p>Transaksi tercatat</p>
            <strong>{{ number_format((int) $summary->transaction_count, 0, ',', '.') }}<small> transaksi</small></strong>
        </article>
    </section>

    @if ($transactions->isEmpty())
        <div class="panel empty-state outgoing-empty-state">
            <span aria-hidden="true">↑</span>
            <strong>Belum ada transaksi barang keluar</strong>
            <p>Catatan yang disimpan akan muncul di riwayat ini.</p>
            <a class="button button-primary" href="{{ route('transactions.create') }}">Catat transaksi pertama</a>
        </div>
    @else
        <section class="panel outgoing-history-panel">
            <div class="panel-heading">
                <div><h2>Riwayat transaksi keluar</h2><p>{{ number_format($transactions->total(), 0, ',', '.') }} transaksi</p></div>
            </div>
            <form id="selected-invoice-form" method="POST" action="{{ route('transactions.invoice.selected') }}" class="sr-only">
                @csrf
            </form>
            <div class="invoice-selection-toolbar">
                <p>Pilih minimal 2 transaksi dengan pembeli dan tanggal yang sama untuk dirangkum sebagai satu nota.</p>
                <button class="button button-outline" type="submit" form="selected-invoice-form" data-selected-invoice-submit disabled>
                    Gabungkan pilihan <span data-selected-invoice-count>(0)</span>
                </button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th><span class="sr-only">Pilih</span></th>
                            <th>Tanggal</th>
                            <th>Nama pembeli / pengepul</th>
                            <th>Jenis barang</th>
                            <th>Berat (kg)</th>
                            <th>Harga satuan</th>
                            <th>Potongan (%)</th>
                            <th>Total bersih</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($transactions as $transaction)
                        <tr data-invoice-row
                            data-invoice-buyer="{{ $transaction->buyer_name }}"
                            data-invoice-date="{{ $transaction->transaction_date->toDateString() }}">
                            <td>
                                <input type="checkbox" name="transaction_ids[]" value="{{ $transaction->id }}"
                                    form="selected-invoice-form" aria-label="Pilih transaksi {{ $transaction->waste_type_name }} untuk nota">
                            </td>
                            <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                            <td class="primary-cell">{{ $transaction->buyer_name }}</td>
                            <td>{{ $transaction->waste_type_name }}</td>
                            <td>{{ rtrim(rtrim(number_format((float) $transaction->weight_kg, 3, ',', '.'), '0'), ',') }}</td>
                            <td>Rp{{ number_format((float) $transaction->unit_price, 0, ',', '.') }}</td>
                            <td>{{ number_format((float) $transaction->discount_percent, 2, ',', '.') }}%</td>
                            <td class="amount">Rp{{ number_format((float) $transaction->net_amount, 0, ',', '.') }}</td>
                            <td>{{ $transaction->notes ?: '—' }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="button button-small button-outline" href="{{ route('transactions.invoice', $transaction) }}">Nota</a>
                                    <a class="button button-small button-outline" href="{{ route('transactions.edit', $transaction) }}">Ubah</a>
                                    <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" data-confirm="Hapus transaksi barang keluar ini?">
                                        @csrf
                                        @method('DELETE')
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

@push('scripts')
    <script src="{{ asset('js/invoice-selection.js') }}" defer></script>
@endpush
