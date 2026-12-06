@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">PREFERENSI SISTEM</p>
            <h1>Pengaturan</h1>
        </div>
    </div>

    <div class="settings-page-grid">
        <section class="panel settings-card">
            <h2>Informasi aplikasi</h2>
            <p>Pengaturan dasar yang digunakan oleh sistem pencatatan barang.</p>
            <dl class="incoming-summary-details">
                <div><dt>Nama aplikasi</dt><dd>Sistem Pengelolaan Barang</dd></div>
                <div><dt>Bahasa</dt><dd>Bahasa Indonesia</dd></div>
                <div><dt>Zona waktu</dt><dd>{{ config('app.timezone') }}</dd></div>
                <div><dt>Akses</dt><dd>Tanpa login</dd></div>
            </dl>
        </section>

        <aside class="settings-info-grid" aria-label="Informasi sistem">
            <section class="panel settings-info-card">
                <span aria-hidden="true">i</span>
                <div>
                    <h2>Data tetap terkendali</h2>
                    <p>Transaksi dan perubahan master disimpan di basis data. Harga transaksi lama tidak berubah saat harga acuan diperbarui.</p>
                </div>
            </section>
            <section class="panel settings-info-card">
                <span aria-hidden="true">?</span>
                <div>
                    <h2>Butuh panduan?</h2>
                    <p><a href="{{ route('help.index') }}">Buka Pusat Bantuan</a> untuk melihat cara menggunakan fitur Sprint 01.</p>
                </div>
            </section>
        </aside>
    </div>
@endsection
