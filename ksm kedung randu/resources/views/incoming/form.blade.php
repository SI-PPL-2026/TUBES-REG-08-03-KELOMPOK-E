@extends('layouts.app')

@php
    $editing = $transaction->exists;
    $formItems = old('items', $items->map(fn ($item) => [
        'id' => data_get($item, 'id'),
        'waste_type_id' => data_get($item, 'waste_type_id'),
        'weight_kg' => data_get($item, 'weight_kg'),
        'unit_price' => data_get($item, 'unit_price', 0),
        'discount_percent' => data_get($item, 'discount_percent', 0),
        'gross_amount' => data_get($item, 'gross_amount', 0),
        'discount_amount' => data_get($item, 'discount_amount', 0),
        'net_amount' => data_get($item, 'net_amount', 0),
        'notes' => data_get($item, 'notes'),
    ])->all());
@endphp

@section('title', $editing ? 'Ubah setoran barang masuk' : 'Pencatatan barang masuk')

@section('content')
    <div class="incoming-page-heading">
        <div>
            <p class="eyebrow">FORMULIR SETORAN</p>
            <h1>{{ $editing ? 'Ubah Setoran Barang Masuk' : 'Pencatatan Barang Masuk' }}</h1>
        </div>
        <span class="draft-label">{{ $editing ? 'Setoran tersimpan' : 'Draf setoran' }}</span>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Periksa kembali data setoran.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if ($types->isEmpty())
        <div class="panel empty-state">
            <span aria-hidden="true">◇</span>
            <strong>Jenis sampah belum tersedia</strong>
            <p>Tambahkan jenis sampah sebelum mencatat setoran.</p>
            <a class="button button-primary" href="{{ route('waste-types.create') }}">Tambah jenis sampah</a>
        </div>
    @else
        <form class="incoming-form" method="POST" data-incoming-form action="{{ $editing ? route('incoming-transactions.update', $transaction) : route('incoming-transactions.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="incoming-form-main">
                <div class="incoming-form-content">
                    <div class="incoming-notice">
                        <strong aria-hidden="true">i</strong>
                        <div>
                            <b>Harga terisi sesuai tanggal transaksi</b>
                            <p>Potongan dan nilai bersih mengikuti harga yang berlaku. Data lama tetap memakai harga saat transaksi dicatat.</p>
                        </div>
                    </div>

                    <section class="panel incoming-info-panel">
                        <div class="incoming-section-title"><span>01</span><h2>Informasi transaksi</h2></div>
                        <div class="incoming-info-grid">
                            <div class="form-field">
                                <label for="transaction_date">Tanggal transaksi</label>
                                <input id="transaction_date" name="transaction_date" type="date" value="{{ old('transaction_date', optional($transaction->transaction_date)->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required data-incoming-date>
                                <small class="field-hint">Harga akan menyesuaikan tanggal yang dipilih.</small>
                                @error('transaction_date')<small class="field-error">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field">
                                <label for="supplier_name">Nama penyetor (opsional)</label>
                                <input id="supplier_name" name="supplier_name" value="{{ old('supplier_name', $transaction->supplier_name) }}" maxlength="150" placeholder="Nama warga atau sumber setoran">
                                @error('supplier_name')<small class="field-error">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="panel incoming-items-panel">
                        <div class="incoming-items-heading">
                            <div>
                                <div class="incoming-section-title"><span>02</span><h2>Rincian sampah</h2></div>
                                <p>Tambahkan satu atau lebih jenis dalam satu setoran.</p>
                            </div>
                        </div>
                        <div class="incoming-item-table-header" aria-hidden="true">
                            <span>Jenis sampah</span><span>Berat (kg)</span><span>Harga / kg</span><span>Pot.</span><span>Nilai bersih</span><span></span>
                        </div>
                        <div class="incoming-items-list" data-incoming-items>
                            @foreach ($formItems as $index => $item)
                                @include('incoming.partials.item', ['item' => $item, 'index' => $index])
                            @endforeach
                        </div>
                        @error('items')<small class="field-error incoming-list-error">{{ $message }}</small>@enderror
                        <button class="button button-outline incoming-add-button" type="button" data-add-item>＋ Tambah jenis sampah</button>
                        <p class="incoming-price-status" data-incoming-status role="status"></p>
                        <div class="incoming-helper">
                            <span>Harga dan potongan terisi otomatis dari daftar harga.</span>
                            <span>Semua berat menggunakan kilogram (kg).</span>
                        </div>
                    </section>
                </div>

                <aside class="incoming-summary-column">
                    <section class="panel incoming-summary-panel">
                        <div class="incoming-summary-heading">
                            <div><h2>Ringkasan transaksi</h2><small data-transaction-code>{{ $editing ? 'TRX-'.$transaction->transaction_date->format('Ymd').'-'.str_pad((string) $transaction->id, 3, '0', STR_PAD_LEFT) : 'Nomor setoran dibuat saat disimpan' }}</small></div>
                            <span class="draft-label">{{ $editing ? 'Tersimpan' : 'Draf' }}</span>
                        </div>
                        <dl class="incoming-summary-details">
                            <div><dt>Jenis sampah</dt><dd data-summary-types>0 jenis</dd></div>
                            <div><dt>Total berat</dt><dd data-summary-weight>0 kg</dd></div>
                            <div><dt>Nilai kotor</dt><dd data-summary-gross>Rp0</dd></div>
                            <div><dt>Total potongan</dt><dd data-summary-discount>− Rp0</dd></div>
                        </dl>
                        <div class="incoming-summary-total">
                            <span>Total nilai bersih</span>
                            <strong data-summary-net>Rp0</strong>
                        </div>
                    </section>

                    <section class="panel incoming-explanation">
                        <h2>Bagaimana nilainya dihitung?</h2>
                        <p>Berat × harga per kg<br><span>− potongan dari nilai kotor</span></p>
                        <div class="incoming-example">
                            <small>Perhitungan otomatis</small>
                            <strong data-summary-formula>0 kg × Rp0 − Rp0 = Rp0</strong>
                        </div>
                    </section>
                    <p class="incoming-draft-note">{{ $editing ? 'Perubahan setoran tersimpan setelah tombol simpan ditekan.' : 'Draf ini belum masuk ke rekap bulanan.' }}</p>
                </aside>
            </div>

            <div class="incoming-submit-bar">
                <div>
                    <strong><span data-summary-types-short>0 jenis sampah</span> <span aria-hidden="true">•</span> Total <span data-summary-weight-short>0 kg</span></strong>
                    <small>{{ $editing ? 'Perbarui rincian setoran yang tersimpan.' : 'Data baru ditambahkan setelah transaksi disimpan.' }}</small>
                </div>
                <div class="incoming-submit-actions">
                    <a class="button button-outline" href="{{ route('incoming-transactions.index') }}">Batal</a>
                    <button class="button button-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan transaksi' }}</button>
                </div>
            </div>
        </form>

        <template id="incoming-item-template">
            @include('incoming.partials.item', [
                'item' => ['id' => null, 'waste_type_id' => '', 'weight_kg' => '', 'unit_price' => 0, 'discount_percent' => 0, 'net_amount' => 0],
                'index' => '__INDEX__',
            ])
        </template>
    @endif
@endsection

@push('scripts')
    <script>
        window.defaultPriceUrlTemplate = @json(route('waste-types.quote', ['wasteType' => '__TYPE__']));
    </script>
    <script src="{{ asset('js/incoming-form.js') }}" defer></script>
@endpush
