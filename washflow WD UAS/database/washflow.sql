-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 22, 2026 at 04:45 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `washflow`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id_detail` int NOT NULL,
  `id_transaksi` int NOT NULL,
  `id_layanan` int NOT NULL,
  `nama_layanan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `jumlah` int NOT NULL DEFAULT '1',
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id_detail`, `id_transaksi`, `id_layanan`, `nama_layanan`, `harga`, `jumlah`, `subtotal`) VALUES
(1, 1, 2, 'Cuci Salju + Kolong Hidrolik Mobil', 65000.00, 1, 65000.00),
(2, 2, 6, 'Cuci Salju Motor', 25000.00, 1, 25000.00),
(3, 3, 3, 'Cuci Komplit + Wax Mobil', 95000.00, 1, 95000.00),
(4, 4, 1, 'Cuci Reguler Mobil', 45000.00, 1, 45000.00),
(5, 101, 3, 'Cuci Komplit + Wax Mobil', 95000.00, 1, 95000.00),
(6, 102, 2, 'Cuci Salju + Kolong Hidrolik Mobil', 65000.00, 1, 65000.00),
(7, 103, 3, 'Cuci Komplit + Wax Mobil', 95000.00, 1, 95000.00),
(8, 104, 4, 'Salon Interior Detailing Mobil', 250000.00, 1, 250000.00),
(9, 105, 6, 'Cuci Salju Motor', 25000.00, 1, 25000.00),
(10, 106, 3, 'Cuci Komplit + Wax Mobil', 95000.00, 2, 190000.00),
(11, 107, 8, 'Detailing & Coating Bodi Mobil', 450000.00, 1, 450000.00),
(12, 108, 7, 'Cuci Express Motor', 15000.00, 1, 15000.00),
(13, 109, 7, 'Cuci Express Motor', 15000.00, 1, 15000.00),
(14, 110, 7, 'Cuci Express Motor', 15000.00, 1, 15000.00),
(15, 111, 1, 'Cuci Reguler Mobil', 45000.00, 1, 45000.00);

-- --------------------------------------------------------

--
-- Table structure for table `kendaraan`
--

CREATE TABLE `kendaraan` (
  `id_kendaraan` int NOT NULL,
  `id_pelanggan` int NOT NULL,
  `plat_nomor` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_kendaraan` enum('Mobil','Motor') COLLATE utf8mb4_unicode_ci NOT NULL,
  `merek` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `warna` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kendaraan`
--

INSERT INTO `kendaraan` (`id_kendaraan`, `id_pelanggan`, `plat_nomor`, `jenis_kendaraan`, `merek`, `model`, `warna`, `catatan`, `created_at`) VALUES
(1, 1, 'B 1234 ABC', 'Mobil', 'Toyota', 'Avanza Veloz', 'Hitam Metalik', NULL, '2026-11-02 14:01:35'),
(2, 2, 'B 5678 DEF', 'Motor', 'Honda', 'PCX 160', 'Putih', NULL, '2026-11-02 14:01:35'),
(3, 3, 'B 9999 GHI', 'Mobil', 'Honda', 'HR-V Turbo', 'Abu-abu', NULL, '2026-11-02 14:01:35'),
(4, 4, 'B 4321 JKL', 'Mobil', 'Mitsubishi', 'Xpander Cross', 'Silver', NULL, '2026-11-02 14:01:35'),
(5, 5, 'B 8765 MNO', 'Motor', 'Yamaha', 'NMAX 155', 'Hitam Doff', NULL, '2026-11-02 14:01:35'),
(6, 6, 'B 4 BU', 'Mobil', 'honda', 'terios', 'ungu', NULL, '2026-11-02 14:27:58'),
(7, 7, 'M 4 PIT', 'Motor', 'honda', 'beat', 'merah', NULL, '2026-11-02 14:30:44'),
(8, 8, 'A 2 U', 'Motor', 'honda', 'beat', 'pink', NULL, '2026-11-02 14:47:08'),
(9, 9, 'AE 42356 MV', 'Motor', 'honda', 'vario', 'putih', NULL, '2026-11-02 14:53:16'),
(10, 10, 'A 3 NG', 'Mobil', 'toyota', 'avanza', 'putih', NULL, '2026-11-02 15:12:07');

-- --------------------------------------------------------

--
-- Table structure for table `layanan`
--

CREATE TABLE `layanan` (
  `id_layanan` int NOT NULL,
  `nama_layanan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_kendaraan` enum('Mobil','Motor','Semua') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Semua',
  `harga` decimal(12,2) NOT NULL,
  `estimasi_durasi` int NOT NULL COMMENT 'dalam satuan menit',
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `layanan`
--

INSERT INTO `layanan` (`id_layanan`, `nama_layanan`, `jenis_kendaraan`, `harga`, `estimasi_durasi`, `deskripsi`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Cuci Reguler Mobil', 'Mobil', 45000.00, 30, 'Cuci bodi luar bersih, semprot kolong, semir ban & vacuum interior standar.', 'aktif', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(2, 'Cuci Salju + Kolong Hidrolik Mobil', 'Mobil', 65000.00, 45, 'Cuci salju aktif pH balance, cuci kolong hidrolik tuntas, semir ban & vacuum wangi.', 'aktif', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(3, 'Cuci Komplit + Wax Mobil', 'Mobil', 95000.00, 60, 'Cuci salju hidrolik, vacuum menyeluruh, lap chamois microfiber, finishing hydrophobic carnauba wax.', 'aktif', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(4, 'Salon Interior Detailing Mobil', 'Mobil', 250000.00, 90, 'Deep cleaning jok, plafon, karpet dasar, dashboard dressing & fogging desinfektan.', 'aktif', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(5, 'Cuci Reguler Motor', 'Motor', 20000.00, 20, 'Cuci bodi luar motor, pembersihan rantai & semir ban.', 'aktif', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(6, 'Cuci Salju Motor', 'Motor', 25000.00, 25, 'Cuci salju premium bodi dan mesin, semir ban, silicone spray bodi kasar.', 'aktif', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(7, 'Cuci Express Motor', 'Motor', 15000.00, 15, 'Cuci cepat bodi luar bersih untuk pengendara yang terburu-buru.', 'aktif', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(8, 'Detailing & Coating Bodi Mobil', 'Mobil', 450000.00, 120, 'Pembersihan kerak jamur kaca, compound ringan bodi, dan ceramic spray coating proteksi 3 bulan.', 'aktif', '2026-11-02 14:01:35', '2026-11-02 14:01:35');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id_log` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `aksi` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aksi`, `keterangan`, `ip_address`, `created_at`) VALUES
(1, 1, 'Inisialisasi', 'Database sistem WashFlow berhasil diinisialisasi beserta data awal.', '127.0.0.1', '2026-11-02 14:01:35'),
(2, 1, 'Login', 'Admin masuk ke dashboard utama.', '127.0.0.1', '2026-11-02 14:01:35'),
(3, 2, 'Pendaftaran Kendaraan', 'Kasir mendaftarkan antrean baru Q-001 (B 1234 ABC)', '127.0.0.1', '2026-11-02 14:01:35'),
(4, 3, 'Mulai Pencucian', 'Pencuci Budi memulai pencucian kendaraan Q-001', '127.0.0.1', '2026-11-02 14:01:35'),
(5, 3, 'Selesai Pencucian', 'Pencuci Budi menyelesaikan pencucian kendaraan Q-001', '127.0.0.1', '2026-11-02 14:01:35'),
(6, 2, 'Pembayaran Transaksi', 'Kasir menerima pembayaran QRIS Rp 65.000 untuk TRX-0001', '127.0.0.1', '2026-11-02 14:01:35'),
(7, 1, 'Login', 'User Administrator WashFlow (admin) berhasil login ke sistem.', '::1', '2026-11-02 14:16:59'),
(8, 1, 'Login Admin', 'Administrator Administrator WashFlow berhasil login ke sistem.', '::1', '2026-11-02 14:26:16'),
(9, NULL, 'Pendaftaran Pelanggan', 'Pelanggan mandiri yanto mendaftarkan unit B 4 BU (Antrean: Q-20261102-005)', '::1', '2026-11-02 14:27:58'),
(10, NULL, 'Pendaftaran Pelanggan', 'Pelanggan mandiri mufit mendaftarkan unit M 4 PIT (Antrean: Q-20261102-006)', '::1', '2026-11-02 14:30:44'),
(11, 1, 'Pembayaran Sukses', 'Menerima pembayaran INV-20261102-0002 (Tunai) total Rp 15.000', '::1', '2026-11-02 14:37:47'),
(12, 1, 'Pembayaran Sukses', 'Menerima pembayaran INV-20261102-0003 (Tunai) total Rp 450.000', '::1', '2026-11-02 14:42:01'),
(13, 1, 'Pendaftaran Kendaraan', 'Mendaftarkan kendaraan A 2 U ke antrean Q-20261102-007', '::1', '2026-11-02 14:47:08'),
(14, 1, 'Pembayaran Sukses', 'Menerima pembayaran INV-20261102-0004 (Tunai) total Rp 15.000', '::1', '2026-11-02 14:47:28'),
(15, 1, 'Pembayaran Sukses', 'Menerima pembayaran INV-20261102-0005 (Tunai) total Rp 25.000', '::1', '2026-11-02 14:48:25'),
(16, 1, 'Pendaftaran Kendaraan', 'Mendaftarkan kendaraan AE 42356 MV ke antrean Q-20261102-008', '::1', '2026-11-02 14:53:16'),
(17, 1, 'Pembayaran Sukses', 'Menerima pembayaran INV-20261102-0006 (Tunai) total Rp 15.000', '::1', '2026-11-02 14:53:49'),
(18, 1, 'Selesai Cuci', 'Menyelesaikan pencucian kendaraan transaksi ID #2', '::1', '2026-11-02 14:59:26'),
(19, 1, 'Pembayaran Sukses', 'Menerima pembayaran INV-20261102-0007 (Tunai) total Rp 0', '::1', '2026-11-02 14:59:49'),
(20, 1, 'Mulai Cuci', 'Memulai pencucian kendaraan transaksi ID #110', '::1', '2026-11-02 14:59:59'),
(21, 1, 'Mulai Cuci', 'Memulai pencucian kendaraan transaksi ID #109', '::1', '2026-11-02 15:00:03'),
(22, 1, 'Mulai Cuci', 'Memulai pencucian kendaraan transaksi ID #3', '::1', '2026-11-02 15:00:39'),
(23, 1, 'Mulai Cuci', 'Memulai pencucian kendaraan transaksi ID #107', '::1', '2026-11-02 15:01:28'),
(24, 1, 'Selesai Cuci', 'Menyelesaikan pencucian kendaraan transaksi ID #3', '::1', '2026-11-02 15:07:01'),
(25, 1, 'Pembayaran Sukses', 'Menerima pembayaran INV-20261102-0008 (Tunai) total Rp 95.000', '::1', '2026-11-02 15:07:21'),
(26, 1, 'Logout', 'User Administrator WashFlow berhasil keluar dari sistem.', '::1', '2026-11-02 15:09:30'),
(27, NULL, 'Pendaftaran Pelanggan', 'Pelanggan mandiri muf mendaftarkan unit A 3 NG (Antrean: Q-20261102-009)', '::1', '2026-11-02 15:12:07'),
(28, 1, 'Login Admin', 'Administrator Administrator WashFlow berhasil login ke sistem.', '::1', '2026-11-02 15:12:42'),
(29, 1, 'Selesai Cuci', 'Menyelesaikan pencucian kendaraan transaksi ID #107', '::1', '2026-11-02 15:13:14'),
(30, 1, 'Selesai Cuci', 'Menyelesaikan pencucian kendaraan transaksi ID #110', '::1', '2026-11-02 15:13:18'),
(31, 1, 'Mulai Cuci', 'Memulai pencucian kendaraan transaksi ID #111', '::1', '2026-11-02 15:13:40'),
(32, 1, 'Selesai Cuci', 'Menyelesaikan pencucian kendaraan transaksi ID #109', '::1', '2026-11-02 15:13:59'),
(33, 1, 'Pembayaran Sukses', 'Menerima pembayaran INV-20261102-0009 (Tunai) total Rp 45.000', '::1', '2026-11-02 15:14:48'),
(34, 1, 'Mulai Cuci', 'Memulai pencucian kendaraan transaksi ID #108', '::1', '2026-11-02 15:15:28'),
(35, 1, 'Selesai Cuci', 'Menyelesaikan pencucian kendaraan transaksi ID #108', '::1', '2026-11-02 15:16:21'),
(36, 1, 'Selesai Cuci', 'Menyelesaikan pencucian kendaraan transaksi ID #111', '::1', '2026-11-02 15:16:31'),
(37, 1, 'Login Admin', 'Administrator Administrator WashFlow berhasil login ke sistem.', '::1', '2026-11-02 15:21:30'),
(38, 1, 'Logout', 'User Administrator WashFlow berhasil keluar dari sistem.', '::1', '2026-11-02 15:40:49');

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id_pelanggan` int NOT NULL,
  `nama_pelanggan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_telepon` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `poin_member` int NOT NULL DEFAULT '0',
  `total_kunjungan` int NOT NULL DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`id_pelanggan`, `nama_pelanggan`, `no_telepon`, `alamat`, `poin_member`, `total_kunjungan`, `created_at`, `updated_at`) VALUES
(1, 'Rian Pratama', '081211112222', 'Jl. Tebet Barat No. 12, Jakarta Selatan', 25, 5, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(2, 'Dewi Lestari', '081322223333', 'Jl. Fatmawati Kav. 5, Jakarta Selatan', 12, 3, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(3, 'Hendro Wijaya', '081533334444', 'Apartemen Kalibata City Tower C', 49, 8, '2026-11-02 14:01:35', '2026-11-02 15:07:21'),
(4, 'Nadia Maharani', '081644445555', 'Jl. Kemang Raya No. 44, Jakarta Selatan', 8, 2, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(5, 'Bambang Pamungkas', '081755556666', 'Jl. Pondok Indah Raya Blok A3', 15, 3, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(6, 'yanto', '3749837587', NULL, 45, 1, '2026-11-02 14:27:58', '2026-11-02 14:42:01'),
(7, 'mufit', '76317268', NULL, 0, 1, '2026-11-02 14:30:44', '2026-11-02 14:30:44'),
(8, 'mufid', '892478724', NULL, 0, 1, '2026-11-02 14:47:08', '2026-11-02 14:47:08'),
(9, 'mufet', '78423656', NULL, 0, 1, '2026-11-02 14:53:16', '2026-11-02 14:53:16'),
(10, 'muf', '78323656576', NULL, 4, 1, '2026-11-02 15:12:07', '2026-11-02 15:14:48');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int NOT NULL,
  `id_transaksi` int NOT NULL,
  `nomor_invoice` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metode_pembayaran` enum('Tunai','QRIS','Transfer') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_bayar` decimal(12,2) NOT NULL,
  `uang_diterima` decimal(12,2) NOT NULL DEFAULT '0.00',
  `kembalian` decimal(12,2) NOT NULL DEFAULT '0.00',
  `waktu_bayar` datetime DEFAULT CURRENT_TIMESTAMP,
  `id_kasir` int NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_transaksi`, `nomor_invoice`, `metode_pembayaran`, `jumlah_bayar`, `uang_diterima`, `kembalian`, `waktu_bayar`, `id_kasir`, `catatan`) VALUES
(1, 1, 'INV-20261102-0001', 'QRIS', 65000.00, 65000.00, 0.00, '2026-11-02 13:16:35', 2, 'Pembayaran via QRIS BCA'),
(2, 101, 'INV-20261027-0101', 'Tunai', 95000.00, 100000.00, 5000.00, '2026-10-27 14:01:35', 2, 'Lunas Tunai'),
(3, 102, 'INV-20261028-0102', 'QRIS', 65000.00, 65000.00, 0.00, '2026-10-28 14:01:35', 2, 'Lunas QRIS'),
(4, 103, 'INV-20261029-0103', 'Transfer', 150000.00, 150000.00, 0.00, '2026-10-29 14:01:35', 2, 'Lunas Transfer BCA'),
(5, 104, 'INV-20261030-0104', 'QRIS', 240000.00, 240000.00, 0.00, '2026-10-30 14:01:35', 2, 'Lunas QRIS Mandiri'),
(6, 105, 'INV-20261031-0105', 'Tunai', 45000.00, 50000.00, 5000.00, '2026-10-31 14:01:35', 2, 'Lunas Tunai'),
(7, 106, 'INV-20261101-0106', 'Transfer', 190000.00, 190000.00, 0.00, '2026-11-01 14:01:35', 2, 'Lunas Transfer BRI'),
(8, 108, 'INV-20261102-0002', 'Tunai', 15000.00, 15000.00, 0.00, '2026-11-02 14:37:47', 1, ''),
(9, 107, 'INV-20261102-0003', 'Tunai', 450000.00, 460000.00, 10000.00, '2026-11-02 14:42:01', 1, ''),
(10, 109, 'INV-20261102-0004', 'Tunai', 15000.00, 15000.00, 0.00, '2026-11-02 14:47:28', 1, ''),
(11, 2, 'INV-20261102-0005', 'Tunai', 25000.00, 25000.00, 0.00, '2026-11-02 14:48:25', 1, ''),
(12, 110, 'INV-20261102-0006', 'Tunai', 15000.00, 15000.00, 0.00, '2026-11-02 14:53:49', 1, ''),
(13, 4, 'INV-20261102-0007', 'Tunai', 0.00, 0.00, 0.00, '2026-11-02 14:59:49', 1, ''),
(14, 3, 'INV-20261102-0008', 'Tunai', 95000.00, 95000.00, 0.00, '2026-11-02 15:07:21', 1, ''),
(15, 111, 'INV-20261102-0009', 'Tunai', 45000.00, 45000.00, 0.00, '2026-11-02 15:14:48', 1, '');

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan`
--

CREATE TABLE `pengaturan` (
  `id_pengaturan` int NOT NULL,
  `nama_pengaturan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai_pengaturan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengaturan`
--

INSERT INTO `pengaturan` (`id_pengaturan`, `nama_pengaturan`, `nilai_pengaturan`, `deskripsi`) VALUES
(1, 'nama_usaha', 'WashFlow Car & Bike Wash', 'Nama brand usaha cuci kendaraan'),
(2, 'alamat_usaha', 'Jl. Merdeka Raya No. 88, Jakarta Selatan', 'Alamat lengkap tempat usaha'),
(3, 'telepon_usaha', '0812-3456-7890', 'Nomor WhatsApp / Telepon customer service'),
(4, 'poin_per_kelipatan', '10000', 'Nominal transaksi untuk mendapatkan 1 poin (Rp)'),
(5, 'nilai_tukar_poin', '1000', 'Nilai rupiah per 1 poin saat ditukar diskon (Rp)'),
(6, 'minimal_belanja_poin', '30000', 'Minimal belanja untuk berhak mendapatkan poin'),
(7, 'footer_nota', 'Terima kasih atas kunjungan Anda. Kendaraan bersih, perjalanan nyaman!', 'Pesan penutup pada nota cetak');

-- --------------------------------------------------------

--
-- Table structure for table `penugasan_pencuci`
--

CREATE TABLE `penugasan_pencuci` (
  `id_penugasan` int NOT NULL,
  `id_transaksi` int NOT NULL,
  `id_pencuci` int NOT NULL,
  `catatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assigned_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `penugasan_pencuci`
--

INSERT INTO `penugasan_pencuci` (`id_penugasan`, `id_transaksi`, `id_pencuci`, `catatan`, `assigned_at`) VALUES
(1, 1, 3, 'Dikerjakan di Pit Hidrolik 1', '2026-11-02 14:01:35'),
(2, 2, 4, 'Dikerjakan di Area Motor 2', '2026-11-02 14:01:35'),
(3, 3, 3, 'Antrean berikutnya Pit 2', '2026-11-02 14:01:35'),
(4, 4, 5, 'Pit Hidrolik 3', '2026-11-02 14:01:35'),
(5, 101, 3, 'Selesai tepat waktu', '2026-11-02 14:01:35'),
(6, 102, 4, 'Selesai tepat waktu', '2026-11-02 14:01:35'),
(7, 103, 3, 'Selesai tepat waktu', '2026-11-02 14:01:35'),
(8, 104, 5, 'Selesai rapi', '2026-11-02 14:01:35'),
(9, 105, 4, 'Selesai tepat waktu', '2026-11-02 14:01:35'),
(10, 106, 3, 'Selesai tepat waktu', '2026-11-02 14:01:35'),
(11, 109, 4, NULL, '2026-11-02 14:47:08'),
(12, 110, 5, NULL, '2026-11-02 14:53:16'),
(13, 111, 4, NULL, '2026-11-02 15:13:04'),
(14, 108, 5, NULL, '2026-11-02 15:15:06');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_poin`
--

CREATE TABLE `riwayat_poin` (
  `id_riwayat` int NOT NULL,
  `id_pelanggan` int NOT NULL,
  `id_transaksi` int DEFAULT NULL,
  `jenis` enum('masuk','keluar') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_poin` int NOT NULL,
  `saldo_sebelum` int NOT NULL,
  `saldo_sesudah` int NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_poin`
--

INSERT INTO `riwayat_poin` (`id_riwayat`, `id_pelanggan`, `id_transaksi`, `jenis`, `jumlah_poin`, `saldo_sebelum`, `saldo_sesudah`, `keterangan`, `created_at`) VALUES
(1, 1, 1, 'masuk', 6, 19, 25, 'Bonus transaksi TRX-0001 (Rp 65.000)', '2026-11-02 14:01:35'),
(2, 6, 107, 'masuk', 45, 0, 45, 'Poin transaksi TRX-20261102-0005 (INV-20261102-0003)', '2026-11-02 14:42:01'),
(3, 3, 3, 'masuk', 9, 40, 49, 'Poin transaksi TRX-20261102-0003 (INV-20261102-0008)', '2026-11-02 15:07:21'),
(4, 10, 111, 'masuk', 4, 0, 4, 'Poin transaksi TRX-20261102-0009 (INV-20261102-0009)', '2026-11-02 15:14:48');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int NOT NULL,
  `kode_transaksi` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_antrean` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pelanggan` int NOT NULL,
  `id_kendaraan` int NOT NULL,
  `id_kasir` int DEFAULT NULL,
  `waktu_masuk` datetime DEFAULT CURRENT_TIMESTAMP,
  `waktu_mulai` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `status_pencucian` enum('Menunggu','Dicuci','Selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu',
  `status_pembayaran` enum('Belum Lunas','Dibayar','Dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Belum Lunas',
  `total_biaya` decimal(12,2) NOT NULL DEFAULT '0.00',
  `diskon` decimal(12,2) NOT NULL DEFAULT '0.00',
  `poin_digunakan` int NOT NULL DEFAULT '0',
  `diskon_poin` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_bayar` decimal(12,2) NOT NULL DEFAULT '0.00',
  `poin_didapat` int NOT NULL DEFAULT '0',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `alasan_batal` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `kode_transaksi`, `kode_antrean`, `id_pelanggan`, `id_kendaraan`, `id_kasir`, `waktu_masuk`, `waktu_mulai`, `waktu_selesai`, `status_pencucian`, `status_pembayaran`, `total_biaya`, `diskon`, `poin_digunakan`, `diskon_poin`, `total_bayar`, `poin_didapat`, `catatan`, `alasan_batal`, `created_at`, `updated_at`) VALUES
(1, 'TRX-20261102-0001', 'Q-20261102-001', 1, 1, 2, '2026-11-02 12:01:35', '2026-11-02 12:21:35', '2026-11-02 13:11:35', 'Selesai', 'Dibayar', 65000.00, 0.00, 0, 0.00, 65000.00, 6, 'Pelanggan minta fokus pada pembersihan velg.', NULL, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(2, 'TRX-20261102-0002', 'Q-20261102-002', 2, 2, 1, '2026-11-02 13:21:35', '2026-11-02 13:36:35', '2026-11-02 14:59:26', 'Selesai', 'Dibayar', 25000.00, 0.00, 0, 0.00, 25000.00, 0, 'Motor PCX putih, cuci salju', NULL, '2026-11-02 14:01:35', '2026-11-02 14:59:26'),
(3, 'TRX-20261102-0003', 'Q-20261102-003', 3, 3, 1, '2026-11-02 13:46:35', '2026-11-02 15:00:39', '2026-11-02 15:07:01', 'Selesai', 'Dibayar', 95000.00, 0.00, 0, 0.00, 95000.00, 9, 'HR-V abu-abu baru masuk antrean', NULL, '2026-11-02 14:01:35', '2026-11-02 15:07:21'),
(4, 'TRX-20261102-0004', 'Q-20261102-004', 4, 4, 1, '2026-11-02 12:51:35', '2026-11-02 13:01:35', '2026-11-02 13:51:35', 'Selesai', 'Dibayar', 45000.00, 45001.00, 0, 0.00, 0.00, 0, 'Sudah selesai dilap kering di area finishing', NULL, '2026-11-02 14:01:35', '2026-11-02 14:59:49'),
(101, 'TRX-20261027-0001', 'Q-20261027-001', 1, 1, 2, '2026-10-27 14:01:35', '2026-10-27 14:01:35', '2026-10-27 14:01:35', 'Selesai', 'Dibayar', 95000.00, 0.00, 0, 0.00, 95000.00, 9, 'Cuci wax mobil', NULL, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(102, 'TRX-20261028-0001', 'Q-20261028-001', 2, 2, 2, '2026-10-28 14:01:35', '2026-10-28 14:01:35', '2026-10-28 14:01:35', 'Selesai', 'Dibayar', 65000.00, 0.00, 0, 0.00, 65000.00, 6, 'Cuci salju kolong', NULL, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(103, 'TRX-20261029-0001', 'Q-20261029-001', 3, 3, 2, '2026-10-29 14:01:35', '2026-10-29 14:01:35', '2026-10-29 14:01:35', 'Selesai', 'Dibayar', 160000.00, 10000.00, 0, 0.00, 150000.00, 15, 'Cuci wax + salon', NULL, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(104, 'TRX-20261030-0001', 'Q-20261030-001', 4, 4, 2, '2026-10-30 14:01:35', '2026-10-30 14:01:35', '2026-10-30 14:01:35', 'Selesai', 'Dibayar', 250000.00, 0.00, 10, 10000.00, 240000.00, 24, 'Salon Interior Detailing', NULL, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(105, 'TRX-20261031-0001', 'Q-20261031-001', 5, 5, 2, '2026-10-31 14:01:35', '2026-10-31 14:01:35', '2026-10-31 14:01:35', 'Selesai', 'Dibayar', 45000.00, 0.00, 0, 0.00, 45000.00, 4, 'Cuci motor reguler & salon', NULL, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(106, 'TRX-20261101-0001', 'Q-20261101-001', 1, 1, 2, '2026-11-01 14:01:35', '2026-11-01 14:01:35', '2026-11-01 14:01:35', 'Selesai', 'Dibayar', 190000.00, 0.00, 0, 0.00, 190000.00, 19, 'Cuci wax 2 unit', NULL, '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(107, 'TRX-20261102-0005', 'Q-20261102-005', 6, 6, 1, '2026-11-02 14:27:58', '2026-11-02 15:01:28', '2026-11-02 15:13:13', 'Selesai', 'Dibayar', 450000.00, 0.00, 0, 0.00, 450000.00, 45, 'sing resik juh', NULL, '2026-11-02 14:27:58', '2026-11-02 15:13:13'),
(108, 'TRX-20261102-0006', 'Q-20261102-006', 7, 7, 1, '2026-11-02 14:30:44', '2026-11-02 15:15:28', '2026-11-02 15:16:21', 'Selesai', 'Dibayar', 15000.00, 0.00, 0, 0.00, 15000.00, 0, '', NULL, '2026-11-02 14:30:44', '2026-11-02 15:16:21'),
(109, 'TRX-20261102-0007', 'Q-20261102-007', 8, 8, 1, '2026-11-02 14:47:08', '2026-11-02 15:00:03', '2026-11-02 15:13:59', 'Selesai', 'Dibayar', 15000.00, 0.00, 0, 0.00, 15000.00, 0, 'bersihkan lampu', NULL, '2026-11-02 14:47:08', '2026-11-02 15:13:59'),
(110, 'TRX-20261102-0008', 'Q-20261102-008', 9, 9, 1, '2026-11-02 14:53:16', '2026-11-02 14:59:59', '2026-11-02 15:13:18', 'Selesai', 'Dibayar', 15000.00, 0.00, 0, 0.00, 15000.00, 0, '', NULL, '2026-11-02 14:53:16', '2026-11-02 15:13:18'),
(111, 'TRX-20261102-0009', 'Q-20261102-009', 10, 10, 1, '2026-11-02 15:12:07', '2026-11-02 15:13:40', '2026-11-02 15:16:31', 'Selesai', 'Dibayar', 45000.00, 0.00, 0, 0.00, 45000.00, 4, '', NULL, '2026-11-02 15:12:07', '2026-11-02 15:16:31');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','kasir','pencuci') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'kasir',
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `no_telepon` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `email`, `password`, `role`, `status`, `no_telepon`, `created_at`, `updated_at`) VALUES
(1, 'Administrator WashFlow', 'admin', 'admin@washflow.local', '$2y$10$gA3iuCsXwi6FJMU5KazL5OLx.JpfJFlL0RUVR/CyEsWVcREx0zTZy', 'admin', 'aktif', '081122334455', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(2, 'Siti Kasir Utama', 'kasir', 'kasir@washflow.local', '$2y$10$vAtqykTL5l0SMLgHA0mojeAkBBljTzEwCj26DspRd7zxNsnTfT.hm', 'kasir', 'aktif', '081233445566', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(3, 'Budi Santoso', 'budi', 'budi.wash@washflow.local', '$2y$10$1g1aJ58dYF81tNnYkHay6OZ8M2WPzsW6lZCh.RBI6F.7Sk1iNl28i', 'pencuci', 'aktif', '081344556677', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(4, 'Agus Prasetyo', 'agus', 'agus.wash@washflow.local', '$2y$10$1g1aJ58dYF81tNnYkHay6OZ8M2WPzsW6lZCh.RBI6F.7Sk1iNl28i', 'pencuci', 'aktif', '081455667788', '2026-11-02 14:01:35', '2026-11-02 14:01:35'),
(5, 'Doni Hermanto', 'doni', 'doni.wash@washflow.local', '$2y$10$1g1aJ58dYF81tNnYkHay6OZ8M2WPzsW6lZCh.RBI6F.7Sk1iNl28i', 'pencuci', 'aktif', '081566778899', '2026-11-02 14:01:35', '2026-11-02 14:01:35');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_transaksi` (`id_transaksi`),
  ADD KEY `id_layanan` (`id_layanan`);

--
-- Indexes for table `kendaraan`
--
ALTER TABLE `kendaraan`
  ADD PRIMARY KEY (`id_kendaraan`),
  ADD UNIQUE KEY `plat_nomor` (`plat_nomor`),
  ADD KEY `id_pelanggan` (`id_pelanggan`),
  ADD KEY `idx_plat_nomor` (`plat_nomor`);

--
-- Indexes for table `layanan`
--
ALTER TABLE `layanan`
  ADD PRIMARY KEY (`id_layanan`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_log_user` (`id_user`),
  ADD KEY `idx_log_created` (`created_at`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`),
  ADD UNIQUE KEY `no_telepon` (`no_telepon`),
  ADD KEY `idx_pelanggan_telp` (`no_telepon`),
  ADD KEY `idx_pelanggan_nama` (`nama_pelanggan`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `id_transaksi` (`id_transaksi`),
  ADD UNIQUE KEY `nomor_invoice` (`nomor_invoice`),
  ADD KEY `id_kasir` (`id_kasir`),
  ADD KEY `idx_waktu_bayar` (`waktu_bayar`);

--
-- Indexes for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`id_pengaturan`),
  ADD UNIQUE KEY `nama_pengaturan` (`nama_pengaturan`);

--
-- Indexes for table `penugasan_pencuci`
--
ALTER TABLE `penugasan_pencuci`
  ADD PRIMARY KEY (`id_penugasan`),
  ADD KEY `id_transaksi` (`id_transaksi`),
  ADD KEY `idx_pencuci` (`id_pencuci`);

--
-- Indexes for table `riwayat_poin`
--
ALTER TABLE `riwayat_poin`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `id_transaksi` (`id_transaksi`),
  ADD KEY `idx_poin_pelanggan` (`id_pelanggan`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  ADD UNIQUE KEY `kode_antrean` (`kode_antrean`),
  ADD KEY `id_pelanggan` (`id_pelanggan`),
  ADD KEY `id_kendaraan` (`id_kendaraan`),
  ADD KEY `id_kasir` (`id_kasir`),
  ADD KEY `idx_status_pencucian` (`status_pencucian`),
  ADD KEY `idx_status_pembayaran` (`status_pembayaran`),
  ADD KEY `idx_waktu_masuk` (`waktu_masuk`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `kendaraan`
--
ALTER TABLE `kendaraan`
  MODIFY `id_kendaraan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `layanan`
--
ALTER TABLE `layanan`
  MODIFY `id_layanan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id_log` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id_pelanggan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `pengaturan`
--
ALTER TABLE `pengaturan`
  MODIFY `id_pengaturan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `penugasan_pencuci`
--
ALTER TABLE `penugasan_pencuci`
  MODIFY `id_penugasan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `riwayat_poin`
--
ALTER TABLE `riwayat_poin`
  MODIFY `id_riwayat` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=112;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `detail_transaksi_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_transaksi_ibfk_2` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`);

--
-- Constraints for table `kendaraan`
--
ALTER TABLE `kendaraan`
  ADD CONSTRAINT `kendaraan_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE;

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `log_aktivitas_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE,
  ADD CONSTRAINT `pembayaran_ibfk_2` FOREIGN KEY (`id_kasir`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `penugasan_pencuci`
--
ALTER TABLE `penugasan_pencuci`
  ADD CONSTRAINT `penugasan_pencuci_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE,
  ADD CONSTRAINT `penugasan_pencuci_ibfk_2` FOREIGN KEY (`id_pencuci`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `riwayat_poin`
--
ALTER TABLE `riwayat_poin`
  ADD CONSTRAINT `riwayat_poin_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE,
  ADD CONSTRAINT `riwayat_poin_ibfk_2` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE SET NULL;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`),
  ADD CONSTRAINT `transaksi_ibfk_2` FOREIGN KEY (`id_kendaraan`) REFERENCES `kendaraan` (`id_kendaraan`),
  ADD CONSTRAINT `transaksi_ibfk_3` FOREIGN KEY (`id_kasir`) REFERENCES `users` (`id_user`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
