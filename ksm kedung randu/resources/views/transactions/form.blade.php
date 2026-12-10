@extends('layouts.app')

@php
    $editing = $transaction->exists;
    $formItems = old('items', $items->map(fn ($item) => [
        'id' => data_get($item, 'id'),
        'waste_type_id' => data_get($item, 'waste_type_id'),
        'weight_kg' => data_get($item, 'weight_kg'),
        'unit_price' => data_get($item, 'unit_price', 0),
        'discount_percent' => data_get($item, 'discount_percent', 0),
        'net_amount' => data_get($item, 'net_amount', 0),
        'notes' => data_get($item, 'notes'),
    ])->all());
@endphp

@section('title', $editing ? 'Ubah nota barang keluar' : 'Pencatatan barang keluar')

@section('content')
    <div class="incoming-page-heading">
        <div>
            <p class="eyebrow">PENIMBANGAN KELUAR</p>
            <h1>{{ $editing ? 'Ubah Nota Barang Keluar' : 'Pencatatan Barang Keluar' }}</h1>
            <p class="page-description">Catat beberapa jenis barang untuk satu pembeli pada tanggal yang sama.</p>
        </div>
        <span class="draft-label">{{ $editing ? 'Nota tersimpan' : 'Draf nota' }}</span>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Periksa kembali pencatatan barang keluar.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if ($types->isEmpty())
        <div class="panel empty-state">
            <span aria-hidden="true">◇</span>
            <strong>Jenis barang belum tersedia</strong>
            <p>Tambahkan jenis barang sebelum mencatat barang keluar.</p>
            <a class="button button-primary" href="{{ route('waste-types.create') }}">Tambah jenis barang</a>
        </div>
    @else
        <form class="incoming-form" method="POST" data-outgoing-form action="{{ $editing ? route('transactions.update', $transaction) : route('transactions.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="incoming-form-main">
                <div class="incoming-form-content">
                    <div class="incoming-notice">
                        <strong aria-hidden="true">i</strong>
                        <div>
                            <b>Stok hanya sebagai informasi</b>
                            <p>Barang keluar tetap dapat dicatat meski stok masuk 0 kg atau berat keluar melebihi stok tersedia.</p>
                        </div>
                    </div>

                    <section class="panel incoming-info-panel">
                        <div class="incoming-section-title"><span>01</span><h2>Informasi nota</h2></div>
                        <div class="incoming-info-grid">
                            <div class="form-field">
                                <label for="transaction_date">Tanggal transaksi</label>
                                <input id="transaction_date" name="transaction_date" type="date" value="{{ old('transaction_date', optional($transaction->transaction_date)->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required data-outgoing-date>
                                <small class="field-hint">Tanggal ini digunakan bersama oleh semua item pada nota.</small>
                                @error('transaction_date')<small class="field-error">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field">
                                <label for="buyer_name">Nama pembeli / pengepul</label>
                                <input id="buyer_name" name="buyer_name" value="{{ old('buyer_name', $transaction->buyer_name) }}" maxlength="150" placeholder="Contoh: Pak Nono" required>
                                <small class="field-hint">Satu nota hanya untuk satu pembeli.</small>
                                @error('buyer_name')<small class="field-error">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="panel incoming-items-panel">
                        <div class="incoming-items-heading">
                            <div>
                                <div class="incoming-section-title"><span>02</span><h2>Rincian barang</h2></div>
                                <p>Harga dan potongan otomatis mengikuti master data, lalu tetap dapat diedit.</p>
                            </div>
                        </div>
                        <div class="outgoing-item-table-header" aria-hidden="true">
                            <span>Jenis barang</span><span>Stok (info)</span><span>Berat (kg)</span><span>Harga / kg</span><span>Potongan (%)</span><span>Nilai bersih</span><span></span>
                        </div>
                        <div data-outgoing-items>
                            @foreach ($formItems as $index => $item)
                                @include('transactions.partials.outgoing-item', ['item' => $item, 'index' => $index])
                            @endforeach
                        </div>
                        @error('items')<small class="field-error incoming-list-error">{{ $message }}</small>@enderror
                        <button class="button button-outline incoming-add-button" type="button" data-add-outgoing-item>＋ Tambah baris item</button>
                        <p class="incoming-price-status" data-outgoing-status role="status" aria-live="polite"></p>
                        <div class="incoming-helper">
                            <span>Setiap item menyimpan berat, harga, potongan, dan nilai bersihnya sendiri.</span>
                            <span>Berat harus lebih dari 0 kg; stok tidak mengunci pencatatan keluar.</span>
                        </div>
                    </section>
                </div>

                <aside class="incoming-summary-column">
                    <section class="panel incoming-summary-panel">
                        <div class="incoming-summary-heading">
                            <div><h2>Ringkasan nota</h2><small data-outgoing-summary-count>{{ count($formItems) }} item</small></div>
                            <span class="draft-label">{{ $editing ? 'Tersimpan' : 'Draf' }}</span>
                        </div>
                        <dl class="incoming-summary-details" data-outgoing-invoice-lines>
                            <div><dt>Item 1</dt><dd>Rp0</dd></div>
                        </dl>
                        <div class="incoming-summary-total">
                            <span>Grand total nota</span>
                            <strong data-outgoing-grand-total aria-live="polite">Rp0</strong>
                        </div>
                        <p class="page-description">Grand total adalah jumlah nilai bersih setiap item dalam nota ini.</p>
                        <div class="outgoing-summary-actions">
                            <a class="button button-outline" href="{{ route('transactions.index') }}">Batal</a>
                            <button class="button button-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan nota' }}</button>
                        </div>
                    </section>
                </aside>
            </div>
        </form>

        <template id="outgoing-item-template">
            @include('transactions.partials.outgoing-item', [
                'item' => ['id' => null, 'waste_type_id' => '', 'weight_kg' => '', 'unit_price' => 0, 'discount_percent' => 0, 'net_amount' => 0, 'notes' => ''],
                'index' => '__INDEX__',
            ])
        </template>
    @endif
@endsection

@push('scripts')
    <script>
        window.defaultPriceUrlTemplate = @json(route('waste-types.quote', ['wasteType' => '__TYPE__']));
        window.availableStockByType = @json($availableStockByType);
    </script>
    <script src="{{ asset('js/outgoing-form.js') }}" defer></script>
@endpush
