@extends('layouts.app')

@section('title', 'Pusat Bantuan')

@section('content')
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">PANDUAN PENGGUNA</p>
            <h1>Pusat Bantuan</h1>
        </div>
    </div>

    <div class="panel help-card">
        <h2>Ada yang bisa kami bantu?</h2>
        <p>Cari panduan atau pilih fitur yang ingin dibuka.</p>
        <label class="sr-only" for="help-search-input">Cari di pusat bantuan</label>
        <div class="help-search">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.8"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
            <input id="help-search-input" type="search" placeholder="Cari panduan, misalnya: harga atau laporan..." autocomplete="off" data-help-search>
        </div>
        <p class="help-results-count" data-help-count aria-live="polite">Semua panduan ditampilkan.</p>

        <div class="help-quick-links" aria-label="Buka fitur">
            <a class="help-quick-link" href="{{ route('dashboard') }}">Dashboard<span>Ringkasan aktivitas</span></a>
            <a class="help-quick-link" href="{{ route('incoming-transactions.create') }}">Barang masuk<span>Catat setoran baru</span></a>
            <a class="help-quick-link" href="{{ route('transactions.create') }}">Barang keluar<span>Catat penjualan</span></a>
            <a class="help-quick-link" href="{{ route('reports.index') }}">Laporan<span>Rekap dan ekspor</span></a>
        </div>

        <h2 class="help-section-heading">Panduan dan pertanyaan umum</h2>
        <div class="help-faq-list" data-help-list>
            <details data-help-item>
                <summary>Bagaimana memulai pencatatan barang masuk?</summary>
                <p>Buka Pencatatan barang masuk, pilih tanggal dan jenis barang, lalu isi berat. Harga mengikuti pengaturan yang berlaku pada tanggal setoran. Periksa ringkasan sebelum menyimpan.</p>
            </details>
            <details data-help-item>
                <summary>Bagaimana mencatat barang keluar jika stok kosong?</summary>
                <p>Stok hanya informasi dan tidak mengunci transaksi. Pilih jenis barang, isi berat serta harga yang disepakati, lalu simpan pencatatan seperti biasa.</p>
            </details>
            <details data-help-item>
                <summary>Di mana mengubah jenis barang dan harga?</summary>
                <p>Nama, satuan, dan status dikelola di Pengelolaan data barang. Harga serta potongan dibuat di halaman Harga Barang dan dapat memiliki tanggal berlaku yang berbeda.</p>
            </details>
            <details data-help-item>
                <summary>Apakah perubahan harga mengubah transaksi lama?</summary>
                <p>Tidak. Harga, potongan, dan nama barang yang tersimpan pada transaksi merupakan nilai historis dan tidak berubah saat master data diperbarui.</p>
            </details>
            <details data-help-item>
                <summary>Bagaimana menyaring dan mengunduh laporan?</summary>
                <p>Buka Laporan dan Rekapitulasi, pilih periode, jenis barang, arus masuk/keluar, dan tampilan. Gunakan Ekspor Excel atau Unduh PDF untuk menyimpan laporan sesuai filter tersebut.</p>
            </details>
            <details data-help-item>
                <summary>Bagaimana mengoreksi pencatatan yang sudah disimpan?</summary>
                <p>Buka riwayat barang masuk atau barang keluar, pilih pencatatan yang sesuai, lalu gunakan aksi ubah atau hapus. Penghapusan meminta konfirmasi sebelum catatan dihapus.</p>
            </details>
        </div>
        <div class="help-empty-state" data-help-empty hidden>Tidak ada panduan yang cocok dengan pencarian.</div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/help-center.js') }}" defer></script>
@endpush
