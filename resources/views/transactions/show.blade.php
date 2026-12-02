@extends('layouts.app')

@section('title', 'Rincian penimbangan')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">BARANG KELUAR</p><h1>Rincian penimbangan</h1><p class="page-description">{{ $transaction->buyer_name ?: 'Pembeli tidak tercatat' }} - {{ $transaction->transaction_date->format('d/m/Y') }}</p></div>
        <div class="heading-actions">
            <a class="button button-outline" href="{{ route('transactions.index') }}">Kembali</a>
            <a class="button button-primary" href="{{ route('transactions.edit', $transaction) }}">Ubah rincian</a>
        </div>
    </div>
    <section class="panel detail-panel">
        <dl class="detail-grid">
            <div><dt>Nama pembeli</dt><dd>{{ $transaction->buyer_name ?: 'Tidak tercatat' }}</dd></div>
            <div><dt>Tanggal</dt><dd>{{ $transaction->transaction_date->format('d/m/Y') }}</dd></div>
            <div><dt>Jenis sampah</dt><dd>{{ $transaction->waste_type_name }}</dd></div>
            <div><dt>Berat</dt><dd>{{ number_format((float) $transaction->weight_kg, 3, ',', '.') }} kg</dd></div>
            <div><dt>Harga per kg</dt><dd>Rp{{ number_format((float) $transaction->unit_price, 0, ',', '.') }}</dd></div>
            <div><dt>Potongan</dt><dd>{{ number_format((float) $transaction->discount_percent, 2, ',', '.') }}%</dd></div>
            <div><dt>Harga kotor</dt><dd>Rp{{ number_format((float) $transaction->gross_amount, 0, ',', '.') }}</dd></div>
            <div><dt>Nilai potongan</dt><dd>Rp{{ number_format((float) $transaction->discount_amount, 0, ',', '.') }}</dd></div>
            <div class="net-detail"><dt>Total bersih</dt><dd>Rp{{ number_format((float) $transaction->net_amount, 0, ',', '.') }}</dd></div>
            <div class="full"><dt>Keterangan</dt><dd>{{ $transaction->notes ?: '-' }}</dd></div>
        </dl>
    </section>
@endsection
