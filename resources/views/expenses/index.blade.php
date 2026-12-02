@extends('layouts.app')

@section('title', 'Pengeluaran')

@section('content')
    <div class="page-heading"><div><p class="eyebrow">KEUANGAN KSM</p><h1>Pengeluaran operasional</h1><p class="page-description">Catat biaya kegiatan agar rekap keuangan lebih lengkap.</p></div><a class="button button-primary" href="{{ route('expenses.create') }}">＋ Catat pengeluaran</a></div>
    @if ($expenses->isEmpty())
        <div class="panel empty-state"><span>−</span><strong>Belum ada pengeluaran</strong><p>Catat pengeluaran operasional jika sudah ada.</p><a class="button button-primary" href="{{ route('expenses.create') }}">Catat pengeluaran</a></div>
    @else
        <section class="panel">
            <div class="panel-heading"><div><h2>Riwayat pengeluaran</h2><p>{{ $expenses->total() }} catatan pengeluaran</p></div></div>
            <div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Uraian</th><th>Catatan</th><th>Jumlah</th><th>Aksi</th></tr></thead>
                <tbody>@foreach ($expenses as $expense)<tr><td>{{ $expense->expense_date->format('d/m/Y') }}</td><td class="primary-cell">{{ $expense->description }}</td><td>{{ $expense->notes ?: '—' }}</td><td class="amount">Rp{{ number_format((float) $expense->amount, 0, ',', '.') }}</td>
                    <td><div class="row-actions"><a class="button button-small button-soft" href="{{ route('expenses.edit', $expense) }}">Ubah</a><form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm('Hapus catatan pengeluaran ini?')">@csrf @method('DELETE')<button class="button button-small button-danger" type="submit">Hapus</button></form></div></td>
                </tr>@endforeach</tbody>
            </table></div>
            <div class="pagination-wrap">{{ $expenses->links() }}</div>
        </section>
    @endif
@endsection
