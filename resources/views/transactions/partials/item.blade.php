<div class="outgoing-item" data-outgoing-item
    data-unit-price="{{ data_get($item, 'unit_price', 0) }}"
    data-discount-percent="{{ data_get($item, 'discount_percent', 0) }}">
    @if (data_get($item, 'id'))
        <input type="hidden" name="items[{{ $index }}][id]" value="{{ data_get($item, 'id') }}">
    @endif
    <div class="outgoing-item-field outgoing-type-field">
        <label class="sr-only" for="outgoing-type-{{ $index }}">Jenis sampah</label>
        <select id="outgoing-type-{{ $index }}" name="items[{{ $index }}][waste_type_id]" data-outgoing-type required>
            <option value="">Pilih jenis</option>
            @foreach ($types as $type)
                <option value="{{ $type->id }}" @selected((string) data_get($item, 'waste_type_id') === (string) $type->id)>
                    {{ $type->name }}{{ $type->trashed() ? ' (diarsipkan)' : '' }}
                </option>
            @endforeach
        </select>
        @error("items.$index.waste_type_id")<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="outgoing-item-value outgoing-stock-value" data-stock-value data-stock="{{ data_get($availableStockByType, data_get($item, 'waste_type_id'), 0) }}">
        <span class="outgoing-mobile-label">Stok tersedia</span>
        <span data-stock-display>{{ rtrim(rtrim(number_format((float) data_get($availableStockByType, data_get($item, 'waste_type_id'), 0), 3, ',', '.'), '0'), ',') }} kg</span>
    </div>
    <div class="outgoing-item-field outgoing-weight-field">
        <label class="sr-only" for="outgoing-weight-{{ $index }}">Berat keluar (kg)</label>
        <input id="outgoing-weight-{{ $index }}" name="items[{{ $index }}][weight_kg]" type="number" min="0.001" max="9999999" step="0.001" value="{{ data_get($item, 'weight_kg') }}" data-outgoing-weight required>
        @error("items.$index.weight_kg")<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="outgoing-item-field">
        <label class="sr-only" for="outgoing-price-{{ $index }}">Harga per kg (Rp)</label>
        <input id="outgoing-price-{{ $index }}" name="items[{{ $index }}][unit_price]" type="number" min="0" max="9999999999.99" step="0.01" value="{{ data_get($item, 'unit_price', 0) }}" data-outgoing-price required>
        @error("items.$index.unit_price")<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="outgoing-item-field">
        <label class="sr-only" for="outgoing-discount-{{ $index }}">Potongan (%)</label>
        <input id="outgoing-discount-{{ $index }}" name="items[{{ $index }}][discount_percent]" type="number" min="0" max="100" step="0.01" value="{{ data_get($item, 'discount_percent', 0) }}" data-outgoing-discount required>
        @error("items.$index.discount_percent")<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="outgoing-item-value outgoing-line-net">
        <span class="outgoing-mobile-label">Nilai bersih</span>
        <strong data-line-net>Rp0</strong>
    </div>
    <button class="incoming-remove" type="button" data-remove-outgoing-item aria-label="Hapus jenis sampah dari pencatatan">×</button>
    <div class="outgoing-item-notes">
        <label class="sr-only" for="outgoing-notes-{{ $index }}">Keterangan</label>
        <input id="outgoing-notes-{{ $index }}" name="items[{{ $index }}][notes]" maxlength="2000" value="{{ data_get($item, 'notes') }}" placeholder="Keterangan (opsional)" aria-label="Keterangan item (opsional)">
        @error("items.$index.notes")<small class="field-error">{{ $message }}</small>@enderror
    </div>
</div>
