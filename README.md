# Sistem Pencatatan KSM Kedung Randu

Aplikasi Laravel untuk mencatat jenis sampah, penimbangan barang keluar, dan barang masuk opsional. Halaman utama dapat dibuka langsung tanpa login. Antarmuka menggunakan bahasa Indonesia dan warna hijau lembut.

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

4. Atur nama basis data dan akun MySQL pada berkas `.env`:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ksm_kedung_randu
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. Siapkan tabel dan data jenis sampah awal, lalu jalankan aplikasi:

   ```powershell
   php artisan migrate --seed
   php artisan serve
   ```

6. Buka `http://127.0.0.1:8000`.

Untuk memakai Apache, arahkan konfigurasi situs ke folder `public`, bukan ke akar project. Setelah menambahkan kolom atau tabel pada pembaruan berikutnya, jalankan `php artisan migrate`.

## Cakupan fitur

### Tahap 1 - Sprint 01 (PBI-01 sampai PBI-13)

- Beranda langsung terbuka tanpa halaman login.
- CRUD jenis sampah dengan nama wajib dan unik, harga acuan per kg, serta potongan default. Perubahan harga berlaku mulai tanggal perubahan dan tidak mengubah nominal transaksi lama.
- Pencatatan penjualan satu jenis sampah per transaksi, termasuk tanggal, nama pembeli, berat, harga per kg, potongan, subtotal bersih, dan keterangan.
- Harga serta potongan default terisi saat jenis dipilih, tetap dapat diubah per transaksi, dan total dihitung kembali di server saat disimpan.
- Riwayat penjualan dapat dibuka, diubah, dan dihapus. Perubahan atau pengarsipan jenis sampah tidak mengubah nama jenis pada catatan lama.
- Pencatatan barang masuk tersedia secara terpisah dan tidak menjadi syarat untuk menyimpan penjualan.

Nominal bersih dihitung dengan rumus `(berat × harga per kg) - (berat × harga per kg × potongan / 100)`. Nilai yang disimpan di basis data merupakan hasil perhitungan server, bukan hanya hasil tampilan peramban.

## Pengujian

```powershell
php artisan test
```

Pengujian menggunakan SQLite sementara dan tidak mengubah basis data MySQL XAMPP.
