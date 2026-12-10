<section class="panel master-type-form-panel">
    <div class="master-side-heading">
        <div>
            <h2>{{ $type->exists ? 'Ubah jenis barang' : 'Tambah jenis barang' }}</h2>
            @if ($type->exists)
                <small>Kode jenis: {{ $type->code }}</small>
            @endif
        </div>
        @if ($type->exists && $type->trashed())
            <span class="badge badge-gray">Diarsipkan</span>
        @endif
    </div>

    <form method="POST" action="{{ $type->exists ? route('waste-types.update', $type->id) : route('waste-types.store') }}">
        @csrf
        @if ($type->exists)
            @method('PUT')
        @endif

        <div class="master-form-fields">
            <div class="form-field">
                <label for="name">Nama jenis barang</label>
                <input id="name" name="name" value="{{ old('name', $type->name) }}" maxlength="100" required placeholder="Contoh: Kardus">
                @error('name')<small class="field-error">{{ $message }}</small>@enderror
            </div>

            <div class="master-form-row">
                <div class="form-field">
                    <label for="buy_price">Harga acuan per kg (Rp)</label>
                    <input id="buy_price" name="buy_price" type="number" min="0" max="9999999999.99" step="0.01" value="{{ old('buy_price', $currentPrice?->buy_price ?? 0) }}" required>
                    @error('buy_price')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="discount_percent">Potongan default (%)</label>
                    <input id="discount_percent" name="discount_percent" type="number" min="0" max="100" step="0.01" value="{{ old('discount_percent', $currentPrice?->discount_percent ?? 0) }}" required>
                    @error('discount_percent')<small class="field-error">{{ $message }}</small>@enderror
                </div>
            </div>

            <div class="master-form-row">
                <div class="form-field">
                    <label for="unit">Satuan berat</label>
                    <select id="unit" name="unit" required>
                        <option value="kg" @selected(old('unit', $type->unit ?? 'kg') === 'kg')>Kilogram (kg)</option>
                    </select>
                    @error('unit')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="is_active">Status</label>
                    @if ($type->exists && $type->trashed())
                        <input type="hidden" name="is_active" value="{{ (int) $type->is_active }}">
                        <input id="is_active" value="Diarsipkan" disabled>
                    @else
                        <select id="is_active" name="is_active" required>
                            <option value="1" @selected((string) old('is_active', (int) ($type->is_active ?? true)) === '1')>Aktif</option>
                            <option value="0" @selected((string) old('is_active', (int) ($type->is_active ?? true)) === '0')>Nonaktif</option>
                        </select>
                    @endif
                    @error('is_active')<small class="field-error">{{ $message }}</small>@enderror
                </div>
            </div>

            <div class="form-field">
                <label for="description">Deskripsi (opsional)</label>
                <textarea id="description" name="description" rows="3" maxlength="2000" placeholder="Keterangan tambahan">{{ old('description', $type->description) }}</textarea>
                @error('description')<small class="field-error">{{ $message }}</small>@enderror
            </div>
        </div>

        <div class="master-form-actions">
            <a class="button button-outline" href="{{ route('waste-types.index', ['status' => $status, 'search' => $search ?: null]) }}">Batal</a>
            <button class="button button-primary" type="submit">{{ $type->exists ? 'Simpan perubahan' : 'Simpan jenis barang' }}</button>
        </div>
    </form>

    @if ($type->exists)
        <div class="master-lifecycle-actions">
            @if ($type->trashed())
                <form method="POST" action="{{ route('waste-types.restore', $type->id) }}">
                    @csrf
                    <button class="master-danger-link" type="submit">Pulihkan jenis barang</button>
                </form>
            @else
                <form method="POST" action="{{ route('waste-types.destroy', $type->id) }}" data-confirm="Arsipkan jenis {{ $type->name }}? Riwayat transaksi akan tetap tersimpan.">
                    @csrf
                    @method('DELETE')
                    <button class="master-danger-link" type="submit">Arsipkan jenis barang</button>
                </form>
                <small>Riwayat transaksi tetap tersimpan.</small>
            @endif
        </div>
    @endif
</section>
