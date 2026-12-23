# Pengumpulan UAS Pemrograman Web Dasar — WashFlow

## Identitas Mahasiswa

- Nama: ega mazaya putra
- NIM: 2405101075
- Kelas: 5D
- Program Studi: teknik informatika
- Mata Kuliah: Pemrograman Web Dasar
- Tahun Akademik: 2026/2027

## Deskripsi Aplikasi

**WashFlow** adalah aplikasi web manajemen layanan pencucian kendaraan (car & bike wash) yang dirancang untuk mendigitalkan proses operasional dari registrasi pelanggan hingga pembayaran. Aplikasi ini memudahkan pengelolaan antrean kendaraan, pencatatan transaksi layanan, manajemen data pelanggan dan poin member, penugasan pencuci, serta pelaporan keuangan dan aktivitas sistem secara terpusat.

## Teknologi yang Digunakan

- Frontend: HTML5, CSS3, JavaScript (Vanilla), QRCode.js (`qrcode.min.js`)
- Backend: PHP Native (menggunakan PDO dengan Prepared Statements)
- Database: MySQL / MariaDB
- Tools: Visual Studio Code, Laragon, phpMyAdmin, Git & GitHub

## Fitur yang Diimplementasikan

1. **Autentikasi & Hak Akses**: Login, logout, dan pengecekan sesi pengguna (`auth_check.php`) untuk berbagai peran (`users`).
2. **Dashboard & Monitoring**: Ringkasan operasional harian dan statistik aplikasi (`dashboard.php`).
3. **Manajemen Pelanggan & Poin Member**: Tambah, tampil, detail pelanggan, serta pencatatan riwayat poin (`pelanggan.php`, `pelanggan_detail.php`, `poin.php`).
4. **Registrasi & Antrean Kendaraan**: Pendaftaran pelanggan/kendaraan baru serta pengelolaan status antrean (`registrasi.php`, `antrean.php`, `cek-status.php`).
5. **Manajemen Layanan & Penugasan Pencuci**: Pengelolaan daftar paket layanan dan distribusi tugas pencuci (`layanan.php`, `pencuci_tugas.php`).
6. **Transaksi, Pembayaran & Cetak Nota**: Pencatatan transaksi, pembayaran kasir, serta cetak nota (`transaksi.php`, `pembayaran.php`, `nota.php`).
7. **Laporan & Export Data**: Pembuatan laporan serta ekspor ke Excel dan PDF (`laporan.php`, `export_excel.php`, `export_pdf.php`).
8. **Log Aktivitas & API Pendukung**: Pencatatan aktivitas sistem (`log_aktivitas.php`) serta endpoint pencarian pelanggan dan layanan (`backend/api/`).

## Struktur Folder

```text
washflow WD UAS/
├── backend/
│   ├── api/
│   │   ├── cari_pelanggan.php
│   │   └── get_layanan.php
│   ├── assets/
│   │   ├── css/ (print.css, style.css)
│   │   └── js/ (app.js, main.js, qrcode.min.js)
│   ├── config/
│   │   ├── app.php
│   │   ├── database.php
│   │   └── helper.php
│   ├── includes/ (auth_check.php, footer.php, header.php, sidebar.php, topbar.php)
│   ├── pages/
│   │   ├── antrean.php
│   │   ├── dashboard.php
│   │   ├── export_excel.php
│   │   ├── export_pdf.php
│   │   ├── laporan.php
│   │   ├── layanan.php
│   │   ├── log_aktivitas.php
│   │   ├── nota.php
│   │   ├── pelanggan.php
│   │   ├── pelanggan_detail.php
│   │   ├── pembayaran.php
│   │   ├── pencuci_tugas.php
│   │   ├── pengguna.php
│   │   ├── poin.php
│   │   ├── registrasi.php
│   │   └── transaksi.php
│   ├── cek-status.php
│   ├── daftar.php
│   ├── index.php
│   ├── install.php
│   ├── login.php
│   └── logout.php
├── database/
│   ├── README.md
│   └── washflow.sql
├── frontend/
│   ├── assets/ (css/, js/)
│   ├── antrean.html
│   ├── cek-status.html
│   ├── dashboard.html
│   ├── index.html
│   ├── kasir.html
│   ├── layanan.html
│   ├── login.html
│   ├── pelanggan.html
│   └── registrasi.html
├── screenshots/
│   ├── README.md
│   ├── dasboard.png
│   ├── edit data (1).png
│   ├── edit data (2).png
│   ├── halaman data.png
│   ├── hasil implementasi.png
│   └── tambah data.png
└── README.md

Cara Instalasi dan Menjalankan Aplikasi
Clone atau ekstrak repository ke direktori web server Laragon (C:\laragon\www\washflow WD UAS\).

Buka Laragon dan klik Start All untuk menjalankan Apache dan MySQL.

Buka phpMyAdmin melalui http://localhost/phpmyadmin/ (atau tombol Database di Laragon).

Buat database baru bernama washflow.

Import file database/washflow.sql ke dalam database washflow (atau jalankan backend/install.php melalui browser).

Sesuaikan konfigurasi koneksi database pada file backend/config/database.php:

DB_HOST: localhost

DB_PORT: 3306

DB_USER: root

DB_PASS: "" (kosong untuk default Laragon)

DB_NAME: washflow

Buka aplikasi melalui browser dengan alamat:
http://localhost/washflow%20WD%20UAS/backend/login.php

Database
DBMS: MySQL

Versi Database: Server version: 8.4.3 - MySQL Community Server - GPL

Nama Database: washflow

File Database: database/washflow.sql

Daftar Tabel: detail_transaksi, kendaraan, layanan, log_aktivitas, pelanggan, pembayaran, pengaturan, penugasan_pencuci, riwayat_poin, transaksi, users.

Screenshot Hasil Implementasi
Seluruh screenshot hasil implementasi aplikasi tersedia di folder screenshots/, meliputi:

dasboard.png — Tampilan halaman dashboard utama
halaman data.png — Tampilan daftar data
tambah data.png — Proses penambahan data baru
edit data (1).png & edit data (2).png — Proses pengeditan data
hasil implementasi.png — Hasil akhir implementasi aplikasi

Referensi
Dokumentasi Resmi PHP (PDO): https://www.php.net/manual/en/book.pdo.php
Dokumentasi MySQL: https://dev.mysql.com/doc/
Dokumentasi MDN Web Docs (HTML, CSS, JavaScript): https://developer.mozilla.org/
