@extends('layouts.app')

@section('title', 'Nasabah')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">DATA MASTER</p><h1>Nasabah / penyetor</h1><p class="page-description">Kelola informasi warga atau pihak yang menyetorkan barang.</p></div>
        <a class="button button-primary" href="{{ route('customers.create') }}">＋ Tambah nasabah</a>
    </div>
    @if ($customers->isEmpty())
        <div class="panel empty-state"><span>♧</span><strong>Belum ada data nasabah</strong><p>Tambahkan penyetor agar transaksi lebih mudah ditelusuri.</p><a class="button button-primary" href="{{ route('customers.create') }}">Tambah nasabah</a></div>
    @else
        <section class="panel">
            <div class="panel-heading"><div><h2>Daftar nasabah</h2><p>{{ $customers->total() }} nasabah terdaftar</p></div></div>
            <div class="table-wrap"><table>
                <thead><tr><th>Nama</th><th>Nomor telepon</th><th>Alamat</th><th>Transaksi</th><th>Aksi</th></tr></thead>
                <tbody>
                @foreach ($customers as $customer)
                    <tr><td class="primary-cell">{{ $customer->name }}</td><td>{{ $customer->phone ?: '—' }}</td><td>{{ $customer->address ?: '—' }}</td><td>{{ number_format($customer->transactions_count, 0, ',', '.') }}</td>
                        <td><div class="row-actions"><a class="button button-small button-soft" href="{{ route('customers.edit', $customer) }}">Ubah</a><form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Hapus data {{ $customer->name }}? Riwayat transaksi akan tetap tersimpan.')">@csrf @method('DELETE')<button class="button button-small button-danger" type="submit">Hapus</button></form></div></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="pagination-wrap">{{ $customers->links() }}</div>
        </section>
    @endif
@endsection
