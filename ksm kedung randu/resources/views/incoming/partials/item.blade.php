<div class="incoming-item" data-incoming-item
    data-unit-price="{{ data_get($item, 'unit_price', 0) }}"
    data-discount-percent="{{ data_get($item, 'discount_percent', 0) }}">
    <input type="hidden" name="items[{{ $index }}][id]" value="{{ data_get($item, 'id') }}">
    <div class="incoming-item-field incoming-type-field">
        <label class="sr-only" for="incoming-type-{{ $index }}">Jenis sampah</label>
        <select id="incoming-type-{{ $index }}" name="items[{{ $index }}][waste_type_id]" data-incoming-type required>
            <option value="">Pilih jenis</option>
            @foreach ($types as $type)
                <option value="{{ $type->id }}" @selected((string) data_get($item, 'waste_type_id') === (string) $type->id)>
                    {{ $type->name }}{{ $type->trashed() ? ' (diarsipkan)' : '' }}
                </option>
            @endforeach
        </select>
        @error("items.$index.waste_type_id")<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="incoming-item-field incoming-weight-field">
        <label class="sr-only" for="incoming-weight-{{ $index }}">Berat (kg)</label>
        <input id="incoming-weight-{{ $index }}" name="items[{{ $index }}][weight_kg]" type="number" min="0.001" max="9999999" step="0.001" value="{{ data_get($item, 'weight_kg') }}" data-incoming-weight required>
        @error("items.$index.weight_kg")<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="incoming-item-value">
        <span class="incoming-mobile-label">Harga / kg</span>
        <span data-unit-price-display>Rp{{ number_format((float) data_get($item, 'unit_price', 0), 0, ',', '.') }}</span>
        <input type="hidden" name="items[{{ $index }}][unit_price]" value="{{ data_get($item, 'unit_price', 0) }}" data-unit-price-input>
    </div>
    <div class="incoming-item-value">
        <span class="incoming-mobile-label">Potongan</span>
        <span data-discount-display>{{ rtrim(rtrim(number_format((float) data_get($item, 'discount_percent', 0), 2, ',', '.'), '0'), ',') }}%</span>
        <input type="hidden" name="items[{{ $index }}][discount_percent]" value="{{ data_get($item, 'discount_percent', 0) }}" data-discount-input>
    </div>
    <div class="incoming-item-value incoming-line-net">
        <span class="incoming-mobile-label">Nilai bersih</span>
        <strong data-line-net>Rp{{ number_format((float) data_get($item, 'net_amount', 0), 0, ',', '.') }}</strong>
    </div>
    <button class="incoming-remove" type="button" data-remove-item aria-label="Hapus jenis sampah dari setoran">×</button>
</div>
