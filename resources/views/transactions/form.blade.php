@extends('layouts.app')

@php
    $editing = $transaction->exists;
    $formItems = old('items', $items->map(fn ($item) => [
        'id' => data_get($item, 'id'),
        'waste_type_id' => data_get($item, 'waste_type_id'),
        'weight_kg' => data_get($item, 'weight_kg'),
        'unit_price' => data_get($item, 'unit_price', 0),
        'discount_percent' => data_get($item, 'discount_percent', 0),
        'notes' => data_get($item, 'notes'),
    ])->all());
@endphp

@section('title', $editing ? 'Ubah pencatatan barang keluar' : 'Pencatatan barang keluar')

@section('content')
    <div class="incoming-page-heading">
        <div>
            <p class="eyebrow">PERGERAKAN STOK</p>
            <h1>{{ $editing ? 'Ubah Pencatatan Barang Keluar' : 'Pencatatan Barang Keluar' }}</h1>
            <p class="page-description">Catat sampah yang dijual, dikirim, atau dipindahkan dari penyimpanan.</p>
        </div>
        <span class="draft-label">{{ $editing ? 'Tersimpan' : 'Draf' }}</span>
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
            <strong>Jenis sampah belum tersedia</strong>
            <p>Tambahkan jenis sampah sebelum mencatat barang keluar.</p>
            <a class="button button-primary" href="{{ route('waste-types.create') }}">Tambah jenis sampah</a>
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
                            <b>Stok tersedia ditampilkan sebagai informasi</b>
                            <p>Pencatatan tetap dapat disimpan meski stok masuk 0 kg atau berat keluar melebihi stok yang tercatat.</p>
                        </div>
                    </div>

                    <section class="panel incoming-info-panel">
                        <div class="incoming-section-title"><span>01</span><h2>Informasi transaksi</h2></div>
                        <div class="incoming-info-grid">
                            <div class="form-field">
                                <label for="transaction_date">Tanggal keluar</label>
                                <input id="transaction_date" name="transaction_date" type="date" value="{{ old('transaction_date', optional($transaction->transaction_date)->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required data-outgoing-date>
                                <small class="field-hint">Harga barang akan mengikuti tanggal yang dipilih.</small>
                                @error('transaction_date')<small class="field-error">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field">
                                <label for="buyer_name">Tujuan / penerima</label>
                                <input id="buyer_name" name="buyer_name" value="{{ old('buyer_name', $transaction->buyer_name) }}" maxlength="150" placeholder="Contoh: Mitra Daur Ulang" required>
                                @error('buyer_name')<small class="field-error">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="panel incoming-items-panel">
                        <div class="incoming-items-heading">
                            <div>
                                <div class="incoming-section-title"><span>02</span><h2>Rincian sampah</h2></div>
                                <p>Stok tidak mengunci pencatatan. Harga dan potongan dapat disesuaikan per jenis.</p>
                            </div>
                        </div>
                        <div class="outgoing-item-table-header" aria-hidden="true">
                            <span>Jenis sampah</span><span>Stok tersedia</span><span>Berat keluar (kg)</span><span>Harga / kg</span><span>Potongan (%)</span><span>Nilai bersih</span><span>Aksi</span>
                        </div>
                        <div class="outgoing-items-list" data-outgoing-items>
                            @foreach ($formItems as $index => $item)
                                @include('transactions.partials.item', ['item' => $item, 'index' => $index, 'types' => $types, 'availableStockByType' => $availableStockByType])
                            @endforeach
                        </div>
                        @error('items')<small class="field-error incoming-list-error">{{ $message }}</small>@enderror
                        <button class="button button-outline incoming-add-button" type="button" data-add-outgoing-item>＋ Tambah jenis sampah</button>
                        <p class="incoming-price-status" data-outgoing-status role="status" aria-live="polite"></p>
                        <div class="incoming-helper">
                            <span>Harga barang dan potongan diisi otomatis dari pengaturan harga, lalu dapat diedit.</span>
                            <span>Stok tersedia hanya informasi dan tidak membatasi transaksi.</span>
                        </div>
                    </section>
                </div>

                <aside class="incoming-summary-column">
                    <section class="panel incoming-summary-panel">
                        <div class="incoming-summary-heading">
                            <div><h2>Ringkasan pencatatan</h2><small>{{ $editing ? 'Perubahan tersimpan setelah diperbarui' : 'Draf belum masuk ke riwayat' }}</small></div>
                            <span class="draft-label">{{ $editing ? 'Tersimpan' : 'Draf' }}</span>
                        </div>
                        <dl class="incoming-summary-details">
                                <div><dt>Jenis sampah</dt><dd data-outgoing-summary-types>0 jenis</dd></div>
                                <div><dt>Total berat keluar</dt><dd data-outgoing-summary-weight>0 kg</dd></div>
                                <div><dt>Nilai kotor</dt><dd data-outgoing-summary-gross>Rp0</dd></div>
                                <div><dt>Total potongan</dt><dd data-outgoing-summary-discount>− Rp0</dd></div>
                        </dl>
                        <div class="incoming-summary-total">
                            <span>Total bersih</span>
                                <strong data-outgoing-summary-net>Rp0</strong>
                        </div>
                        <div class="outgoing-summary-actions">
                                <a class="button button-outline" href="{{ $editing ? route('transactions.show', $transaction) : route('transactions.index') }}">Batal</a>
                                <button class="button button-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan sampah keluar' }}</button>
                        </div>
                    </section>
                </aside>
            </div>
        </form>

        <template id="outgoing-item-template">
            @include('transactions.partials.item', [
                'item' => ['id' => null, 'waste_type_id' => '', 'weight_kg' => '', 'unit_price' => 0, 'discount_percent' => 0, 'notes' => ''],
                'index' => '__INDEX__',
                'types' => $types,
                'availableStockByType' => $availableStockByType,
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
