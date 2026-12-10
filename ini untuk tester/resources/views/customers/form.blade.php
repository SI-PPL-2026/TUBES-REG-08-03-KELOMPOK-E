@extends('layouts.app')

@section('title', $customer->exists ? 'Ubah nasabah' : 'Tambah nasabah')

@section('content')
    <div class="page-heading"><div><p class="eyebrow">DATA MASTER</p><h1>{{ $customer->exists ? 'Ubah data nasabah' : 'Tambah nasabah' }}</h1><p class="page-description">Nama wajib diisi; nomor telepon dan alamat bersifat opsional.</p></div><a class="button button-outline" href="{{ route('customers.index') }}">← Kembali</a></div>
    <form class="panel form-panel" method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">
        @csrf
        @if ($customer->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field"><label for="name">Nama penyetor <span class="required">*</span></label><input id="name" name="name" value="{{ old('name', $customer->name) }}" maxlength="150" required placeholder="Nama lengkap">@error('name')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="phone">Nomor telepon</label><input id="phone" name="phone" type="tel" value="{{ old('phone', $customer->phone) }}" maxlength="30" placeholder="08xx xxxx xxxx">@error('phone')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field full"><label for="address">Alamat</label><textarea id="address" name="address" rows="3" maxlength="2000" placeholder="Alamat penyetor">{{ old('address', $customer->address) }}</textarea>@error('address')<small class="field-error">{{ $message }}</small>@enderror</div>
        </div>
        <div class="form-actions"><a class="button button-outline" href="{{ route('customers.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan nasabah</button></div>
    </form>
@endsection
