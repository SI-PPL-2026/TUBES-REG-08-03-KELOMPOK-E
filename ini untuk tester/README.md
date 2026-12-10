# Sistem Pengelolaan Barang

Aplikasi Laravel untuk mengelola jenis barang, mencatat penimbangan keluar, dan mencatat barang masuk secara opsional. Halaman utama terbuka langsung tanpa login. Cakupan yang aktif dibatasi pada Sprint 01 (PBI-01 sampai PBI-13); data lama tetap dipertahankan.

## Kebutuhan

- XAMPP dengan PHP 8.2 atau lebih baru
- Ekstensi PHP `pdo_mysql`
- Composer
- MySQL atau MariaDB

Aktifkan ekstensi `pdo_mysql` pada `C:\xampp\php\php.ini` jika belum aktif. Setelah itu, buka terminal baru.

## Menjalankan aplikasi di XAMPP

1. Jalankan MySQL dari XAMPP.
2. Buat basis data `ksm_kedung_randu` melalui phpMyAdmin.
3. Buka PowerShell pada folder project, lalu jalankan:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

4. Atur nama basis data dan akun MySQL pada berkas `.env`.
5. Siapkan tabel dan data jenis barang awal, lalu jalankan aplikasi:

   ```powershell
   php artisan migrate --seed
   php artisan serve
   ```

6. Buka `http://127.0.0.1:8000`.

Untuk memakai Apache, arahkan konfigurasi situs ke folder `public`, bukan ke akar project. Setelah menambahkan kolom atau tabel pada pembaruan berikutnya, jalankan `php artisan migrate`.

## Menjalankan staging untuk pengujian

Folder ini sudah disiapkan memakai `APP_ENV=staging` dan basis data SQLite khusus `database/staging.sqlite`. Data staging terpisah dari basis data MySQL lokal/produksi sehingga pengujian manual aman untuk dilakukan.

1. Buat berkas basis data staging dan kunci aplikasi:

   ```powershell
   New-Item -ItemType File -Path database/staging.sqlite -Force
   php artisan key:generate --force
   ```

2. Siapkan tabel dan data awal:

   ```powershell
   php artisan migrate --seed
   ```

3. Jalankan server staging pada port khusus:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8001
   ```

4. Buka `http://127.0.0.1:8001`.

Untuk mengulang pengujian dari keadaan bersih, jalankan `php artisan migrate:fresh --seed`. Perintah ini hanya menghapus dan membuat ulang `database/staging.sqlite`, bukan basis data MySQL lokal atau produksi.

Untuk menyiapkan folder lain, salin `.env.staging.example` menjadi `.env.staging`, lalu jalankan perintah Artisan dengan opsi `--env=staging`. Pastikan `DB_DATABASE=database/staging.sqlite` tetap menunjuk ke basis data staging.

## Cakupan aktif: Sprint 01 (PBI-01–PBI-13)

- Beranda langsung terbuka tanpa login atau manajemen pengguna.
- Daftar master jenis barang menampilkan nama, harga acuan per kg, dan potongan default. Jenis baru harus memiliki nama unik; jenis dapat diubah atau diarsipkan dengan konfirmasi tanpa mengubah riwayat transaksi.
- Harga acuan dan potongan dikelola bersama jenis barang. Nilai transaksi yang sudah tersimpan tetap menjadi snapshot dan tidak berubah saat master diperbarui.
- Satu transaksi barang keluar mencatat tanggal, nama pembeli/pengepul, satu jenis barang, berat, harga satuan, potongan, dan keterangan. Berat wajib lebih dari 0 kg.
- Harga dan potongan otomatis mengikuti master data saat jenis dipilih, tetapi tetap dapat diedit pada transaksi.
- Subtotal bersih dihitung real-time di form dan dihitung ulang di server saat disimpan: `(berat × harga) - (berat × harga × potongan / 100)`.
- Riwayat barang keluar menampilkan setiap transaksi dengan kolom tanggal, pembeli, jenis barang, berat, harga satuan, potongan, total bersih, dan keterangan; urutan terbaru lebih dahulu. Transaksi dapat diedit atau dihapus setelah konfirmasi.
- Pencatatan barang masuk tersedia secara opsional. Barang keluar tetap dapat disimpan saat stok masuk 0 kg atau lebih kecil daripada berat keluar.
- Tidak ada transaksi contoh yang ditambahkan. Formulir baru dimulai dengan nilai 0.
- Pengaturan umum dan pusat bantuan tetap tersedia; tidak ada pengelolaan akun.

Fitur Sprint 02 (PBI-14–PBI-20), termasuk nota multi-item, dashboard rekapitulasi, laporan, dan ekspor, belum diaktifkan. Data transaksi berkelompok yang mungkin sudah tersimpan tidak dihapus; riwayat keluar ditampilkan sebagai baris transaksi individual.

## Pengujian

```powershell
php artisan test
```

Pengujian menggunakan SQLite sementara dan tidak mengubah basis data MySQL XAMPP.
