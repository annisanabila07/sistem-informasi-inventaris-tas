# Sistem Informasi Inventaris dan Manajemen Stok Tas

## Deskripsi Proyek

Sistem Informasi Inventaris dan Manajemen Stok Tas merupakan aplikasi berbasis web yang dibuat untuk membantu pengelolaan data produk tas, kategori tas, pencatatan stok masuk, dan pencatatan penjualan.

Aplikasi ini dirancang untuk digunakan oleh satu admin dalam mengelola persediaan barang agar proses pencatatan stok menjadi lebih terstruktur dan mudah dipantau.

## Fitur Utama

1. Login dan logout admin.
2. Pengelolaan kategori tas (tambah, lihat, edit, dan hapus).
3. Pengelolaan data produk tas (tambah, lihat, edit, dan hapus).
4. Pencatatan stok masuk.
5. Pencatatan penjualan tas.
6. Pengurangan stok secara otomatis ketika terjadi penjualan.
7. Pencarian dan penyaringan data produk.
8. Riwayat transaksi stok dan penjualan.
9. Dashboard untuk menampilkan informasi inventaris.

## Kategori Produk

Kategori tas yang digunakan dalam sistem:

- Ransel
- Tas Selempang
- Tas Genggam
- Tas 2-in-1

## Teknologi yang Digunakan

- HTML5
- CSS3
- PHP Native
- MySQL
- MAMP sebagai server lokal
- Visual Studio Code sebagai code editor

## Struktur Proyek

```text
inventaris-Admin/
├── assets/
│   ├── css/
│   ├── images/
│   ├── uploads/
│   └── js/
├── auth/
│   ├── login.php
│   └── logout.php
├── config/
│   └── database.php
├── pages/
│   ├── kategori/
│   ├── produk/
│   ├── dashboard.php
│   ├── stok-masuk.php
│   ├── penjualan.php
│   └── riwayat.php
├── index.php
├── database.sql
└── README.md
```

## Cara Instalasi dan Menjalankan Proyek

1. Instal aplikasi **MAMP** sebagai server lokal untuk menjalankan aplikasi web.
2. Jalankan MAMP, kemudian aktifkan layanan **Apache** dan **MySQL**.
3. Simpan atau ekstrak folder proyek `inventaris-Tas-Admin` ke dalam direktori `htdocs` MAMP. Pada macOS, lokasi penyimpanannya adalah:
   `/Applications/MAMP/htdocs/inventaris-Tas-Admin`
4. Buka halaman WebStart MAMP, kemudian pilih **phpMyAdmin** untuk mengelola database.
5. Buat database baru dengan nama `inventaris_tas`.
6. Pilih database `inventaris_tas`, kemudian impor file `database.sql` yang terdapat di dalam folder utama proyek.
7. Atur konfigurasi koneksi database melalui file:
   `inventaris-Tas-Admin/config/database.php`
   
   Sesuaikan nama host, username, password MySQL, dan nama database dengan konfigurasi MAMP yang digunakan.
8. Pastikan Apache dan MySQL tetap aktif, kemudian buka browser dan akses alamat berikut:
   `http://localhost:8888/inventaris-Tas-Admin/`
9. Halaman login akan ditampilkan. Masukkan akun demo admin untuk masuk ke dalam sistem.

## Akun Demo Admin

- **Username:** admin
- **Password:** admin123

## Lokasi Folder Proyek

Folder proyek disimpan di dalam direktori `htdocs` MAMP dengan susunan lokasi:

`/Applications/MAMP/htdocs/inventaris-Tas-Admin`

```text
http://localhost:8888/inventaris-Admin/
```