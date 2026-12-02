@extends('layouts.app')

@section('title', $type->exists ? 'Ubah jenis sampah' : 'Tambah jenis sampah')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">DATA MASTER</p><h1>{{ $type->exists ? 'Ubah jenis sampah' : 'Tambah jenis sampah' }}</h1><p class="page-description">Isi informasi jenis sampah dengan jelas.</p></div>
        <a class="button button-outline" href="{{ route('waste-types.index') }}">← Kembali</a>
    </div>
    <form class="panel form-panel" method="POST" action="{{ $type->exists ? route('waste-types.update', $type) : route('waste-types.store') }}">
        @csrf
        @if ($type->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field full"><label for="name">Nama jenis sampah <span class="required">*</span></label><input id="name" name="name" value="{{ old('name', $type->name) }}" maxlength="100" required placeholder="Contoh: Kardus">@error('name')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="buy_price">Harga acuan per kg (Rp) <span class="required">*</span></label><input id="buy_price" name="buy_price" type="number" min="0" max="9999999999.99" step="0.01" value="{{ old('buy_price', $price->buy_price) }}" required>@error('buy_price')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="discount_percent">Potongan default (%) <span class="required">*</span></label><input id="discount_percent" name="discount_percent" type="number" min="0" max="100" step="0.01" value="{{ old('discount_percent', $price->discount_percent ?? 0) }}" required>@error('discount_percent')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field full"><label for="description">Keterangan</label><textarea id="description" name="description" rows="3" maxlength="2000" placeholder="Keterangan tambahan (opsional)">{{ old('description', $type->description) }}</textarea>@error('description')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field full"><label for="is_active">Status jenis</label><select id="is_active" name="is_active"><option value="1" @selected(old('is_active', (int) ($type->is_active ?? true)) == 1)>Aktif</option><option value="0" @selected(old('is_active', (int) ($type->is_active ?? true)) == 0)>Nonaktif</option></select>@error('is_active')<small class="field-error">{{ $message }}</small>@enderror</div>
        </div>
        <div class="form-actions"><a class="button button-outline" href="{{ route('waste-types.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan jenis</button></div>
    </form>
@endsection
