@extends('layouts.app')

@section('title', 'Jenis sampah')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">DATA MASTER</p><h1>Jenis sampah</h1><p class="page-description">Kelola kategori barang yang diterima oleh KSM.</p></div>
        <a class="button button-primary" href="{{ route('waste-types.create') }}">＋ Tambah jenis</a>
    </div>
    @if ($types->isEmpty())
        <div class="panel empty-state"><span aria-hidden="true">J</span><strong>Belum ada jenis sampah</strong><p>Tambahkan jenis sampah agar dapat digunakan dalam pencatatan.</p><a class="button button-primary" href="{{ route('waste-types.create') }}">Tambah jenis sampah</a></div>
    @else
        <section class="panel">
            <div class="panel-heading"><div><h2>Daftar jenis sampah</h2><p>{{ $types->total() }} jenis terdaftar</p></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nama jenis</th><th>Harga acuan/kg</th><th>Potongan default</th><th>Rincian tercatat</th><th>Keterangan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @foreach ($types as $type)
                        <tr>
                            <td class="primary-cell">{{ $type->name }}</td>
                            <td>{{ $type->currentPrice ? 'Rp'.number_format((float) $type->currentPrice->buy_price, 0, ',', '.') : 'Belum diatur' }}</td>
                            <td>{{ $type->currentPrice ? number_format((float) $type->currentPrice->discount_percent, 2, ',', '.').'%' : 'Belum diatur' }}</td>
                            <td>{{ number_format($type->transactions_count, 0, ',', '.') }}</td>
                            <td>{{ $type->description ?: '—' }}</td>
                            <td><span class="badge {{ $type->is_active ? 'badge-green' : 'badge-gray' }}">{{ $type->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td><div class="row-actions"><a class="button button-small button-soft" href="{{ route('waste-types.edit', $type) }}">Ubah</a>
                                <form method="POST" action="{{ route('waste-types.destroy', $type) }}" data-confirm="Hapus jenis {{ $type->name }}?">@csrf @method('DELETE')<button class="button button-small button-danger" type="submit">Hapus</button></form></div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $types->links() }}</div>
        </section>
    @endif
@endsection
