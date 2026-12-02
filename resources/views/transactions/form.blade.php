@extends('layouts.app')

@php
    $editing = $transaction->exists;
@endphp

@section('title', $editing ? 'Ubah penimbangan keluar' : 'Catat penjualan')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">BARANG KELUAR</p>
            <h1>{{ $editing ? 'Ubah penimbangan keluar' : 'Catat penjualan' }}</h1>
            <p class="page-description">Catat satu jenis sampah untuk setiap transaksi.</p>
        </div>
        <a class="button button-outline" href="{{ $editing ? route('transactions.show', $transaction) : route('transactions.index') }}">Kembali</a>
    </div>

    @if ($types->isEmpty())
        <div class="panel empty-state">
            <span aria-hidden="true">J</span>
            <strong>Jenis sampah belum tersedia</strong>
            <p>Tambahkan jenis sampah sebelum membuat transaksi keluar.</p>
            <a class="button button-primary" href="{{ route('waste-types.create') }}">Tambah jenis sampah</a>
        </div>
    @else
        <form class="panel form-panel" method="POST" data-transaction-form action="{{ $editing ? route('transactions.update', $transaction) : route('transactions.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="form-grid">
                <div class="form-field">
                    <label for="buyer_name">Nama pembeli atau pengepul <span class="required">*</span></label>
                    <input id="buyer_name" name="buyer_name" value="{{ old('buyer_name', $transaction->buyer_name) }}" maxlength="150" required>
                    @error('buyer_name')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="transaction_date">Tanggal transaksi <span class="required">*</span></label>
                    <input id="transaction_date" name="transaction_date" type="date" value="{{ old('transaction_date', $transaction->transaction_date?->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required>
                    @error('transaction_date')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="waste_type_id">Jenis sampah <span class="required">*</span></label>
                    <select id="waste_type_id" name="waste_type_id" data-waste-type required>
                        <option value="">Pilih jenis</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected(old('waste_type_id', $transaction->waste_type_id) == $type->id)>{{ $type->name }}{{ $type->trashed() ? ' (diarsipkan)' : '' }}</option>
                        @endforeach
                    </select>
                    @error('waste_type_id')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="weight_kg">Berat (kg) <span class="required">*</span></label>
                    <input id="weight_kg" name="weight_kg" type="number" min="0.001" max="9999999" step="0.001" value="{{ old('weight_kg', $transaction->weight_kg) }}" data-weight required>
                    @error('weight_kg')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="unit_price">Harga per kg (Rp) <span class="required">*</span></label>
                    <input id="unit_price" name="unit_price" type="number" min="0" max="9999999999.99" step="0.01" value="{{ old('unit_price', $transaction->unit_price) }}" data-price required>
                    @error('unit_price')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="discount_percent">Potongan (%) <span class="required">*</span></label>
                    <input id="discount_percent" name="discount_percent" type="number" min="0" max="100" step="0.01" value="{{ old('discount_percent', $transaction->discount_percent ?? 0) }}" data-discount required>
                    @error('discount_percent')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field full">
                    <label for="notes">Keterangan</label>
                    <input id="notes" name="notes" maxlength="2000" value="{{ old('notes', $transaction->notes) }}">
                    @error('notes')<small class="field-error">{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="invoice-total">
                <span>Subtotal bersih</span>
                <strong id="invoice-grand-total">Rp0</strong>
                <small>Berat dikali harga per kg, dikurangi potongan.</small>
            </div>
            <p class="quote-message" id="quote_message" role="status"></p>
            <div class="form-actions">
                <a class="button button-outline" href="{{ $editing ? route('transactions.show', $transaction) : route('transactions.index') }}">Batal</a>
                <button class="button button-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan penimbangan' }}</button>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        window.defaultPriceUrlTemplate = @json(route('waste-types.quote', ['wasteType' => '__TYPE__']));
    </script>
    <script src="{{ asset('js/transaction-form.js') }}" defer></script>
@endpush
