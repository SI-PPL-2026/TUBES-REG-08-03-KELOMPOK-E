# Sistem Pengelolaan Barang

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
- Pengelolaan data barang dengan nama wajib dan unik, satuan, status aktif, serta arsip/pemulihan barang. Pengaturan jenis barang dipisahkan dari harga.
- Halaman Harga Barang untuk menambahkan dan mengubah harga serta potongan berdasarkan tanggal berlaku, lengkap dengan riwayat harga. Perubahan harga tidak mengubah nominal transaksi lama.
- Pencatatan barang keluar untuk satu atau beberapa jenis sampah dalam satu transaksi, termasuk tanggal, tujuan/penerima, berat, harga per kg, potongan, subtotal bersih, dan keterangan per jenis.
- Harga serta potongan default terisi saat jenis dipilih, tetap dapat diubah per transaksi, dan total dihitung kembali di server saat disimpan.
- Riwayat barang keluar dikelompokkan per transaksi dan dapat dibuka, diubah, dicetak, atau dihapus sebagai satu transaksi. Perubahan atau pengarsipan jenis sampah tidak mengubah nama jenis pada catatan lama.
- Stok tersedia tampil sebagai informasi, bukan kunci transaksi. Barang keluar tetap dapat dicatat saat stok masuk 0 kg atau saat berat keluar melebihi stok tercatat.
- Pencatatan setoran barang masuk bersifat opsional. Satu setoran dapat memuat beberapa jenis sampah, harga mengikuti daftar harga pada tanggal transaksi, dan seluruh rincian dapat diubah atau dihapus sebagai satu setoran tanpa mengunci transaksi keluar.
- Form setoran dimulai kosong dengan berat dan nilai Rp0; tidak ada transaksi contoh yang ditambahkan.

Nominal bersih dihitung dengan rumus `(berat × harga per kg) - (berat × harga per kg × potongan / 100)`. Nilai yang disimpan di basis data merupakan hasil perhitungan server, bukan hanya hasil tampilan peramban.

### Tambahan dashboard dari mockup

- Dashboard menghitung berat, jumlah transaksi, nilai bersih, grafik mingguan, dan rekap jenis dari transaksi keluar yang tersimpan untuk bulan terpilih.
- Bulan dapat dipilih untuk menyaring ringkasan dan mengunduh rekap CSV. Bulan tanpa transaksi menampilkan nilai 0; aplikasi tidak mengisi angka contoh.

### Laporan dan rekapitulasi

- Filter laporan berdasarkan bulan, jenis barang, arus masuk/keluar, dan tampilan bulanan atau harian.
- Ringkasan menampilkan nilai kotor, total potongan, nilai bersih, total berat, dan jumlah transaksi; tab menyediakan rekap serta rincian transaksi.
- Laporan yang sedang difilter dapat diunduh sebagai berkas Excel (`.xlsx`) dan PDF. Kedua ekspor hanya berisi transaksi tersimpan dan tetap menghasilkan ringkasan nol jika belum ada data.

### Pengaturan dan bantuan

- Pengaturan menyimpan preferensi arus serta tampilan rekap default untuk seluruh pengguna sistem; filter tetap dapat diubah dari halaman laporan.
- Pusat bantuan menyediakan panduan singkat yang dapat dicari untuk pencatatan masuk/keluar, pengelolaan barang, dan ekspor laporan.
- Sistem tidak menyediakan manajemen pengguna atau halaman login.

## Pengujian

```powershell
php artisan test
```

Pengujian menggunakan SQLite sementara dan tidak mengubah basis data MySQL XAMPP.
