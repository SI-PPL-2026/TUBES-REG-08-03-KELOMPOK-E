@extends('layouts.app')

@section('title', $expense->exists ? 'Ubah pengeluaran' : 'Catat pengeluaran')

@section('content')
    <div class="page-heading"><div><p class="eyebrow">KEUANGAN KSM</p><h1>{{ $expense->exists ? 'Ubah pengeluaran' : 'Catat pengeluaran' }}</h1><p class="page-description">Masukkan tanggal, uraian, dan jumlah pengeluaran.</p></div><a class="button button-outline" href="{{ route('expenses.index') }}">← Kembali</a></div>
    <form class="panel form-panel" method="POST" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}">
        @csrf
        @if ($expense->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field"><label for="expense_date">Tanggal pengeluaran <span class="required">*</span></label><input id="expense_date" name="expense_date" type="date" value="{{ old('expense_date', optional($expense->expense_date)->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required>@error('expense_date')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="amount">Jumlah (Rp) <span class="required">*</span></label><input id="amount" name="amount" type="number" min="0.01" max="9999999999.99" step="0.01" value="{{ old('amount', $expense->amount) }}" required placeholder="Contoh: 50000">@error('amount')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field full"><label for="description">Uraian pengeluaran <span class="required">*</span></label><input id="description" name="description" value="{{ old('description', $expense->description) }}" maxlength="180" required placeholder="Contoh: Biaya angkut sampah">@error('description')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field full"><label for="notes">Catatan tambahan</label><textarea id="notes" name="notes" rows="3" maxlength="2000" placeholder="Catatan tambahan (opsional)">{{ old('notes', $expense->notes) }}</textarea>@error('notes')<small class="field-error">{{ $message }}</small>@enderror</div>
        </div>
        <div class="form-actions"><a class="button button-outline" href="{{ route('expenses.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan pengeluaran</button></div>
    </form>
@endsection
