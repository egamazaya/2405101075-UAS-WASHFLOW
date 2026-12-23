# Database WashFlow

File `database.sql` berisi struktur tabel dan data awal aplikasi WashFlow.

## Import melalui phpMyAdmin
1. Jalankan Apache dan MySQL pada Laragon/XAMPP.
2. Buka phpMyAdmin.
3. Pilih menu **Import**.
4. Pilih file `database.sql`, lalu klik **Import** / **Go**.
5. Pastikan database bernama `washflow` berhasil dibuat.

Konfigurasi koneksi berada di `backend/config/database.php` (host `localhost`, port `3306`, user `root`, password kosong secara default). Sesuaikan jika konfigurasi MySQL berbeda.
