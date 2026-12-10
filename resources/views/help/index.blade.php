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
        <p>Cari panduan untuk pengelolaan barang, pencatatan transaksi, dan rekapitulasi bulanan.</p>
        <label class="sr-only" for="help-search-input">Cari di pusat bantuan</label>
        <div class="help-search">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.8"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
            <input id="help-search-input" type="search" placeholder="Cari panduan, misalnya: harga atau transaksi..." autocomplete="off" data-help-search>
        </div>
        <p class="help-results-count" data-help-count aria-live="polite">Semua panduan ditampilkan.</p>

        <div class="help-quick-links" aria-label="Buka fitur">
            <a class="help-quick-link" href="{{ route('dashboard') }}">Dashboard<span>Ringkasan aktivitas</span></a>
            <a class="help-quick-link" href="{{ route('incoming-transactions.create') }}">Barang masuk<span>Catat setoran baru</span></a>
            <a class="help-quick-link" href="{{ route('transactions.create') }}">Barang keluar<span>Catat nota penjualan</span></a>
            <a class="help-quick-link" href="{{ route('waste-types.index') }}">Data barang<span>Jenis, harga, dan potongan</span></a>
            <a class="help-quick-link" href="{{ route('reports.index') }}">Laporan<span>Rekap bulanan per jenis barang</span></a>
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
                <summary>Bagaimana mencatat beberapa item dalam satu nota?</summary>
                <p>Pilih satu tanggal dan isi nama pembeli, lalu gunakan Tambah baris item untuk menambahkan jenis barang lain. Harga, potongan, dan subtotal dihitung per item; Grand total menjumlahkan seluruh subtotal nota.</p>
            </details>
            <details data-help-item>
                <summary>Bagaimana menggabungkan transaksi menjadi satu nota?</summary>
                <p>Pada riwayat barang keluar, centang minimal dua transaksi milik pembeli yang sama pada tanggal yang sama, lalu pilih Gabungkan pilihan.</p>
            </details>
            <details data-help-item>
                <summary>Bagaimana mencetak nota penjualan?</summary>
                <p>Pilih Nota pada riwayat barang keluar, lalu pilih Cetak nota. Dialog cetak browser juga dapat digunakan untuk menyimpan sebagai PDF.</p>
            </details>
            <details data-help-item>
                <summary>Bagaimana mengunduh laporan Excel?</summary>
                <p>Pilih bulan dan jenis barang pada Laporan dan rekapitulasi, terapkan filter, lalu pilih Unduh Excel untuk mengunduh rincian penjualan sesuai filter.</p>
            </details>
            <details data-help-item>
                <summary>Di mana mengubah jenis barang dan harga?</summary>
                <p>Buka Pengelolaan data barang untuk menambah atau mengubah nama, harga acuan per kg, dan potongan default.</p>
            </details>
            <details data-help-item>
                <summary>Apakah perubahan harga mengubah transaksi lama?</summary>
                <p>Tidak. Harga, potongan, dan nama barang yang tersimpan pada transaksi merupakan nilai historis dan tidak berubah saat master data diperbarui.</p>
            </details>
            <details data-help-item>
                <summary>Bagaimana memfilter laporan bulanan?</summary>
                <p>Buka Laporan dan rekapitulasi, pilih bulan dan jenis barang, lalu terapkan filter. Ringkasan dan tabel akan menampilkan penjualan barang keluar sesuai pilihan.</p>
            </details>
            <details data-help-item>
                <summary>Bagaimana mengoreksi transaksi barang keluar?</summary>
                <p>Buka riwayat barang keluar, pilih Ubah pada transaksi yang benar, koreksi data, lalu simpan perubahan. Berat harus lebih dari 0 kg dan nilai bersih akan dihitung ulang.</p>
            </details>
            <details data-help-item>
                <summary>Apakah barang masuk wajib dicatat sebelum barang keluar?</summary>
                <p>Tidak. Barang masuk bersifat opsional dan stok tidak mengunci transaksi barang keluar, termasuk ketika stok masuk 0 kg.</p>
            </details>
            <details data-help-item>
                <summary>Bagaimana menghapus transaksi atau jenis barang?</summary>
                <p>Pilih Hapus pada baris transaksi atau Arsipkan pada jenis barang. Sistem meminta konfirmasi; jenis yang diarsipkan tidak muncul pada pencatatan baru dan riwayat transaksi tetap tersimpan.</p>
            </details>
        </div>
        <div class="help-empty-state" data-help-empty hidden>Tidak ada panduan yang cocok dengan pencarian.</div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/help-center.js') }}" defer></script>
@endpush
