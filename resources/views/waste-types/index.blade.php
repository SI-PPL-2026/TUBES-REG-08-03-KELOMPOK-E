@extends('layouts.app')

@section('title', 'Pengelolaan Data Barang')

@section('content')
    <div class="master-page-heading">
        <div>
            <p class="eyebrow">MASTER DATA</p>
            <h1>Pengelolaan Data Barang</h1>
        </div>
        <div class="master-heading-actions">
            <a class="master-text-link" href="{{ route('waste-prices.index') }}">Harga barang <span aria-hidden="true">→</span></a>
            <a class="button button-primary" href="{{ route('waste-types.create') }}">＋ Tambah jenis barang</a>
        </div>
    </div>

    <div class="master-notice">
        <strong aria-hidden="true">i</strong>
        <div>
            <b>Satu jenis, pencatatan yang konsisten.</b>
            <p>Kelola nama, satuan, dan status barang di sini. Harga serta potongan diatur terpisah pada halaman Harga Barang.</p>
        </div>
    </div>

    <div class="master-data-layout">
        <section class="panel master-list-panel">
            <div class="master-list-heading">
                <div>
                    <h2>Semua jenis barang</h2>
                    <p>{{ number_format($types->total(), 0, ',', '.') }} jenis tersedia untuk pencatatan transaksi</p>
                </div>
            </div>

            <form class="master-search" method="GET" action="{{ route('waste-types.index') }}">
                <input type="hidden" name="status" value="{{ $status }}">
                <label class="sr-only" for="goods-search">Cari jenis barang</label>
                <input id="goods-search" name="search" value="{{ $search }}" placeholder="⌕  Cari jenis barang...">
                <button class="button button-outline" type="submit">Cari</button>
            </form>

            <nav class="master-tabs" aria-label="Filter jenis barang">
                <a class="{{ $status === 'all' ? 'active' : '' }}" href="{{ route('waste-types.index', ['status' => 'all', 'search' => $search ?: null]) }}">Semua ({{ number_format($counts['all'], 0, ',', '.') }})</a>
                <a class="{{ $status === 'active' ? 'active' : '' }}" href="{{ route('waste-types.index', ['status' => 'active', 'search' => $search ?: null]) }}">Aktif ({{ number_format($counts['active'], 0, ',', '.') }})</a>
                <a class="{{ $status === 'archived' ? 'active' : '' }}" href="{{ route('waste-types.index', ['status' => 'archived', 'search' => $search ?: null]) }}">Diarsipkan ({{ number_format($counts['archived'], 0, ',', '.') }})</a>
            </nav>

            @if ($types->isEmpty())
                <div class="master-empty-state">
                    <strong>Tidak ada jenis barang yang cocok</strong>
                    <p>Coba ubah kata pencarian atau tambahkan jenis barang baru.</p>
                    <a class="button button-outline" href="{{ route('waste-types.create') }}">Tambah jenis barang</a>
                </div>
            @else
                <div class="table-wrap master-table-wrap">
                    <table class="master-table">
                        <thead>
                            <tr><th>Kode</th><th>Jenis barang</th><th>Satuan</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($types as $rowType)
                            <tr class="{{ $type->exists && $type->id === $rowType->id ? 'selected' : '' }}">
                                <td class="master-code">{{ $rowType->code }}</td>
                                <td class="primary-cell">{{ $rowType->name }}</td>
                                <td>{{ $rowType->unit ?: 'kg' }}</td>
                                <td>
                                    @if ($rowType->trashed())
                                        <span class="badge badge-gray">Diarsipkan</span>
                                    @else
                                        <span class="badge {{ $rowType->is_active ? 'badge-green' : 'badge-gray' }}">{{ $rowType->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    @endif
                                </td>
                                <td>
                                    <a class="master-row-link" href="{{ route('waste-types.index', ['edit' => $rowType->id, 'status' => $status, 'search' => $search ?: null]) }}">Ubah</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="master-list-footer">
                    <span>Menampilkan {{ $types->firstItem() }}–{{ $types->lastItem() }} dari {{ number_format($types->total(), 0, ',', '.') }} jenis barang</span>
                    <span>Satuan standar: kilogram (kg)</span>
                </div>
                <div class="pagination-wrap">{{ $types->links() }}</div>
            @endif
        </section>

        <aside class="master-side-column">
            @include('waste-types.partials.form', ['type' => $type])

            @if ($type->exists)
                <section class="panel master-price-shortcut">
                    <h2>Ingin mengubah harga?</h2>
                    <p>Atur harga barang per kg dan potongan berdasarkan tanggal berlaku pada halaman Harga Barang.</p>
                    <a class="master-row-link" href="{{ route('waste-prices.index', ['waste_type' => $type->id]) }}">Buka harga barang <span aria-hidden="true">→</span></a>
                </section>
            @endif
        </aside>
    </div>

    <p class="master-footnote">Jenis yang diarsipkan tidak muncul pada pencatatan baru. Riwayat dan transaksi lama tetap tersimpan.</p>
@endsection
