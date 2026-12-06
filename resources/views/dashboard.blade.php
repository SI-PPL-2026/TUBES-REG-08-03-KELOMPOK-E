@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">RUANG KELOLA</p>
            <h1>Dashboard</h1>
            <p class="page-description">Pilih pencatatan yang ingin dikelola. Data ringkasan akan tersedia pada sprint berikutnya.</p>
        </div>
    </div>

    <section class="dashboard-content-grid" aria-label="Fitur Sprint 01">
        <a class="panel help-quick-link" href="{{ route('incoming-transactions.index') }}">
            Pencatatan barang masuk
            <span>Catat, ubah, atau hapus setoran secara opsional.</span>
        </a>
        <a class="panel help-quick-link" href="{{ route('transactions.index') }}">
            Pencatatan barang keluar
            <span>Catat beberapa item untuk satu pembeli dalam satu nota.</span>
        </a>
        <a class="panel help-quick-link" href="{{ route('waste-types.index') }}">
            Pengelolaan data barang
            <span>Atur jenis barang, harga acuan, dan potongan default.</span>
        </a>
    </section>
@endsection
