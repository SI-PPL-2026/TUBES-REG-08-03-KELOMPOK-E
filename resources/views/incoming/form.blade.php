@extends('layouts.app')

@section('title', $transaction->exists ? 'Ubah barang masuk' : 'Catat barang masuk')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">BARANG MASUK</p><h1>{{ $transaction->exists ? 'Ubah catatan barang masuk' : 'Catat barang masuk' }}</h1><p class="page-description">Catatan ini tidak mengunci atau mengurangi transaksi barang keluar.</p></div>
        <a class="button button-outline" href="{{ route('incoming-transactions.index') }}">Kembali</a>
    </div>
    @if ($types->isEmpty())
        <div class="panel empty-state"><span aria-hidden="true">J</span><strong>Jenis sampah belum tersedia</strong><p>Tambahkan jenis sampah terlebih dahulu.</p><a class="button button-primary" href="{{ route('waste-types.create') }}">Tambah jenis sampah</a></div>
    @else
        <form class="panel form-panel" method="POST" action="{{ $transaction->exists ? route('incoming-transactions.update', $transaction) : route('incoming-transactions.store') }}">
            @csrf
            @if ($transaction->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="form-field"><label for="transaction_date">Tanggal <span class="required">*</span></label><input id="transaction_date" name="transaction_date" type="date" value="{{ old('transaction_date', optional($transaction->transaction_date)->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required>@error('transaction_date')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="form-field"><label for="supplier_name">Nama pemasok atau sumber barang</label><input id="supplier_name" name="supplier_name" value="{{ old('supplier_name', $transaction->supplier_name) }}" maxlength="150">@error('supplier_name')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="form-field"><label for="waste_type_id">Jenis sampah <span class="required">*</span></label><select id="waste_type_id" name="waste_type_id" required><option value="">Pilih jenis sampah</option>@foreach ($types as $type)<option value="{{ $type->id }}" @selected(old('waste_type_id', $transaction->waste_type_id) == $type->id)>{{ $type->name }}{{ $type->trashed() ? ' (diarsipkan)' : '' }}</option>@endforeach</select>@error('waste_type_id')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="form-field"><label for="weight_kg">Berat (kg) <span class="required">*</span></label><input id="weight_kg" name="weight_kg" type="number" min="0.001" max="9999999" step="0.001" value="{{ old('weight_kg', $transaction->weight_kg) }}" required>@error('weight_kg')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="form-field full"><label for="notes">Keterangan</label><textarea id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $transaction->notes) }}</textarea>@error('notes')<small class="field-error">{{ $message }}</small>@enderror</div>
            </div>
            <div class="form-actions"><a class="button button-outline" href="{{ route('incoming-transactions.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan catatan</button></div>
        </form>
    @endif
@endsection
