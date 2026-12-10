@extends('layouts.app')

@section('title', 'Harga Barang')

@section('content')
    <div class="master-page-heading">
        <div>
            <p class="eyebrow">PENGELOLAAN DATA BARANG</p>
            <h1>Harga Barang</h1>
        </div>
        <div class="master-heading-actions">
            <a class="master-text-link" href="{{ route('waste-types.index') }}">← Jenis barang</a>
            <a class="button button-primary" href="{{ route('waste-prices.create', ['waste_type' => $selectedType?->id]) }}">＋ Atur harga baru</a>
        </div>
    </div>

    <div class="master-notice master-notice-warning">
        <strong aria-hidden="true">i</strong>
        <div>
            <b>Harga boleh berubah, riwayat tetap aman.</b>
            <p>Setiap harga memiliki tanggal berlaku. Perubahan harga tidak mengubah nilai transaksi yang sudah tersimpan.</p>
        </div>
    </div>

    <div class="master-data-layout">
        <section class="panel master-list-panel">
            <div class="master-list-heading">
                <div>
                    <h2>Daftar harga barang</h2>
                    <p>{{ number_format($types->total(), 0, ',', '.') }} jenis barang · harga per satuan</p>
                </div>
            </div>

            <form class="master-search" method="GET" action="{{ route('waste-prices.index') }}">
                <label class="sr-only" for="price-search">Cari jenis barang</label>
                <input id="price-search" name="search" value="{{ $search }}" placeholder="⌕  Cari jenis barang...">
                <button class="button button-outline" type="submit">Cari</button>
            </form>

            @if ($types->isEmpty())
                <div class="master-empty-state">
                    <strong>Belum ada jenis barang</strong>
                    <p>Tambahkan jenis barang sebelum mengatur harga.</p>
                    <a class="button button-primary" href="{{ route('waste-types.create') }}">Tambah jenis barang</a>
                </div>
            @else
                <div class="table-wrap master-table-wrap">
                    <table class="master-table master-price-table">
                        <thead>
                            <tr><th>Jenis barang</th><th>Harga / satuan</th><th>Potongan</th><th>Berlaku sejak</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($types as $rowType)
                            @php($currentPrice = $rowType->currentPrice)
                            <tr class="{{ $selectedType?->id === $rowType->id ? 'selected' : '' }}">
                                <td class="primary-cell">
                                    <a class="master-name-link" href="{{ route('waste-prices.index', ['waste_type' => $rowType->id, 'search' => $search ?: null]) }}">{{ $rowType->name }}</a>
                                </td>
                                <td>{{ $currentPrice ? 'Rp'.number_format((float) $currentPrice->buy_price, 0, ',', '.') : 'Belum diatur' }}</td>
                                <td>{{ $currentPrice ? number_format((float) $currentPrice->discount_percent, 2, ',', '.').'%' : '—' }}</td>
                                <td>{{ $currentPrice?->effective_from?->translatedFormat('d M Y') ?? '—' }}</td>
                                <td>
                                    @if ($currentPrice)
                                        <a class="master-row-link" href="{{ route('waste-prices.edit', $currentPrice) }}">Ubah</a>
                                    @else
                                        <a class="master-row-link" href="{{ route('waste-prices.create', ['waste_type' => $rowType->id]) }}">Atur</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="master-list-footer">
                    <span>Menampilkan {{ $types->firstItem() }}–{{ $types->lastItem() }} dari {{ number_format($types->total(), 0, ',', '.') }} jenis barang</span>
                    <span>Harga ditampilkan dalam rupiah (IDR)</span>
                </div>
                <div class="pagination-wrap">{{ $types->links() }}</div>
            @endif
        </section>

        <aside class="master-side-column">
            @if ($selectedType && ($creating || $selectedPrice))
                @php($editingPrice = $selectedPrice->exists && ! $creating)
                <section class="panel master-type-form-panel">
                    <div class="master-side-heading">
                        <div>
                            <h2>{{ $editingPrice ? 'Ubah harga' : 'Atur harga baru' }}</h2>
                            <small>{{ $selectedType->name }}</small>
                        </div>
                        <span class="badge {{ $selectedType->is_active ? 'badge-green' : 'badge-gray' }}">{{ $selectedType->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>

                    <form method="POST" action="{{ $editingPrice ? route('waste-prices.update', $selectedPrice) : route('waste-prices.store') }}" data-price-form>
                        @csrf
                        @if ($editingPrice)
                            @method('PUT')
                            <input type="hidden" name="waste_type_id" value="{{ $selectedType->id }}">
                            <p class="master-price-type">{{ $selectedType->name }}</p>
                        @else
                            <div class="form-field master-price-type-select">
                                <label for="waste_type_id">Jenis barang</label>
                                <select id="waste_type_id" name="waste_type_id" required>
                                    @foreach ($types as $optionType)
                                        <option value="{{ $optionType->id }}" @selected((string) old('waste_type_id', $selectedType->id) === (string) $optionType->id)>{{ $optionType->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="master-form-fields">
                            <div class="form-field">
                                <label for="buy_price">Harga barang per {{ $selectedType->unit ?: 'kg' }} (Rp)</label>
                                <input id="buy_price" name="buy_price" type="number" min="0" max="9999999999.99" step="0.01" value="{{ old('buy_price', $selectedPrice->buy_price) }}" data-price-value required>
                                @error('buy_price')<small class="field-error">{{ $message }}</small>@enderror
                            </div>
                            <div class="master-form-row">
                                <div class="form-field">
                                    <label for="discount_percent">Potongan (%)</label>
                                    <input id="discount_percent" name="discount_percent" type="number" min="0" max="100" step="0.01" value="{{ old('discount_percent', $selectedPrice->discount_percent ?? 0) }}" data-price-discount required>
                                    @error('discount_percent')<small class="field-error">{{ $message }}</small>@enderror
                                </div>
                                <div class="form-field">
                                    <label for="effective_from">Berlaku mulai</label>
                                    <input id="effective_from" name="effective_from" type="date" value="{{ old('effective_from', optional($selectedPrice->effective_from)->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required>
                                    @error('effective_from')<small class="field-error">{{ $message }}</small>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="master-net-preview">
                            <small>Nilai bersih per {{ $selectedType->unit ?: 'kg' }}</small>
                            <strong data-price-net>Rp0</strong>
                            <span data-price-formula>Harga barang dikurangi potongan</span>
                        </div>
                        @error('waste_type_id')<small class="field-error">{{ $message }}</small>@enderror

                        <div class="master-form-actions">
                            @if ($editingPrice)
                                <a class="button button-outline" href="{{ route('waste-prices.index', ['waste_type' => $selectedType->id]) }}">Batal</a>
                            @else
                                <a class="button button-outline" href="{{ route('waste-prices.index', ['waste_type' => $selectedType->id]) }}">Batal</a>
                            @endif
                            <button class="button button-primary" type="submit">{{ $editingPrice ? 'Simpan perubahan' : 'Simpan harga' }}</button>
                        </div>
                    </form>

                    <div class="master-lifecycle-actions">
                        <a class="master-danger-link" href="{{ route('waste-types.edit', $selectedType->id) }}">Kelola jenis barang</a>
                    </div>
                </section>
            @elseif ($selectedType)
                <section class="panel master-no-price-panel">
                    <h2>Harga belum diatur</h2>
                    <p>Belum ada harga barang untuk {{ $selectedType->name }} yang berlaku saat ini.</p>
                    <a class="button button-primary" href="{{ route('waste-prices.create', ['waste_type' => $selectedType->id]) }}">Atur harga baru</a>
                </section>
            @else
                <section class="panel master-no-price-panel">
                    <h2>Belum ada jenis barang</h2>
                    <p>Tambahkan jenis barang terlebih dahulu untuk mengatur harganya.</p>
                    <a class="button button-primary" href="{{ route('waste-types.create') }}">Tambah jenis barang</a>
                </section>
            @endif

            @if ($selectedType)
                <section class="panel master-history-panel">
                    <div class="master-side-heading">
                        <div><h2>Riwayat harga</h2><small>{{ $selectedType->name }}</small></div>
                    </div>
                    @if ($priceHistory->isEmpty())
                        <p class="master-history-empty">Belum ada riwayat harga.</p>
                    @else
                        <div class="master-history-list">
                            @foreach ($priceHistory as $historyPrice)
                                <div class="master-history-row">
                                    <div>
                                        <strong>{{ $historyPrice->effective_from->translatedFormat('d M Y') }}</strong>
                                        @if ($selectedType->currentPrice?->id === $historyPrice->id)
                                            <small class="master-current-price">Berlaku sekarang</small>
                                        @endif
                                        <small>Rp{{ number_format((float) $historyPrice->buy_price, 0, ',', '.') }} · {{ number_format((float) $historyPrice->discount_percent, 2, ',', '.') }}%</small>
                                    </div>
                                    <a class="master-row-link" href="{{ route('waste-prices.edit', $historyPrice) }}">Ubah</a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </aside>
    </div>

    <p class="master-footnote">Harga dapat disesuaikan sesuai kebutuhan. Perubahan harga tidak mengubah nominal transaksi yang sudah tercatat.</p>
@endsection

@push('scripts')
    <script src="{{ asset('js/waste-price-form.js') }}" defer></script>
@endpush
