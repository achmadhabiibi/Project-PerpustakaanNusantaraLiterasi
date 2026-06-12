-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 11 Jun 2026 pada 14.57
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `perpustakaan_nusantara`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `id_admin` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_admin` varchar(100) NOT NULL,
  `role` enum('admin','superadmin') DEFAULT 'admin',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `admin`
--

INSERT INTO `admin` (`id_admin`, `username`, `password`, `nama_admin`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$5jMSSrLAKwA8YKfb.KuemeFF8cstUQkLWxTz7vPUNQW4aHnVrsOtK', 'Administrator', 'superadmin', '2025-11-28 00:01:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `aktivitas`
--

CREATE TABLE `aktivitas` (
  `id_aktivitas` int(11) NOT NULL,
  `tipe` varchar(100) NOT NULL,
  `detail` text NOT NULL,
  `tanggal` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `aktivitas`
--

INSERT INTO `aktivitas` (`id_aktivitas`, `tipe`, `detail`, `tanggal`) VALUES
(1, 'Tambah Buku', 'Admin menambahkan buku: Pemrograman Web dengan PHP &amp; MySQL', '2025-11-27 22:55:38'),
(2, 'Hapus Buku', 'Admin menghapus buku: Pemrograman Web dengan PHP &amp; MySQL', '2025-11-27 22:55:45'),
(3, 'Hapus Buku', 'Admin menghapus buku: Test Book 2025-11-27 17:01:00', '2025-11-27 23:01:06'),
(4, 'Hapus Buku', 'Admin menghapus buku: Test Book 2025-11-27 17:01:00', '2025-11-27 23:01:08'),
(5, 'Hapus Buku', 'Admin menghapus buku: Test Book 2025-11-27 17:01:00', '2025-11-27 23:01:10'),
(6, 'Hapus Buku', 'Admin menghapus buku: Test Book 2025-11-27 17:00:59', '2025-11-27 23:01:12'),
(7, 'Hapus Buku', 'Admin menghapus buku: Test Book 2025-11-27 17:00:59', '2025-11-27 23:01:14'),
(8, 'Hapus Buku', 'Admin menghapus buku: Test Book 2025-11-27 17:00:59', '2025-11-27 23:01:16'),
(9, 'Hapus Buku', 'Admin menghapus buku: Test Book 2025-11-27 17:00:59', '2025-11-27 23:01:17'),
(10, 'Hapus Buku', 'Admin menghapus buku: Test Book 2025-11-27 17:00:58', '2025-11-27 23:01:19'),
(11, 'Hapus Buku', 'Admin menghapus buku: Test Book 2025-11-27 17:00:54', '2025-11-27 23:01:22'),
(12, 'Tambah Buku', 'Admin menambahkan buku: Pemrograman Web dengan PHP &amp; MySQL', '2025-11-27 23:01:42'),
(13, 'Hapus Buku', 'Admin menghapus buku: Pemrograman Web dengan PHP &amp; MySQL', '2025-11-27 23:01:47'),
(14, 'Tambah Buku', 'Admin menambahkan buku: Pemrograman Web dengan PHP &amp; MySQL', '2025-11-27 23:06:41'),
(15, 'Hapus Ruang', 'Admin menghapus ruang: Test Room 2025-11-27 17:00:54', '2025-11-27 23:10:41'),
(16, 'Hapus Ruang', 'Admin menghapus ruang: Test Room 2025-11-27 17:00:58', '2025-11-27 23:10:44'),
(17, 'Hapus Ruang', 'Admin menghapus ruang: Test Room 2025-11-27 17:00:59', '2025-11-27 23:10:46'),
(18, 'Hapus Ruang', 'Admin menghapus ruang: Test Room 2025-11-27 17:00:59', '2025-11-27 23:10:47'),
(19, 'Hapus Ruang', 'Admin menghapus ruang: Test Room 2025-11-27 17:00:59', '2025-11-27 23:10:49'),
(20, 'Hapus Ruang', 'Admin menghapus ruang: Test Room 2025-11-27 17:00:59', '2025-11-27 23:10:50'),
(21, 'Hapus Ruang', 'Admin menghapus ruang: Test Room 2025-11-27 17:01:00', '2025-11-27 23:10:52'),
(22, 'Hapus Ruang', 'Admin menghapus ruang: Test Room 2025-11-27 17:01:00', '2025-11-27 23:10:54'),
(23, 'Hapus Ruang', 'Admin menghapus ruang: Test Room 2025-11-27 17:01:00', '2025-11-27 23:10:56'),
(24, 'Tambah Anggota', 'Admin menambahkan anggota: Rizki Ramadhan', '2025-11-27 23:13:39'),
(25, 'Tambah Anggota', 'Admin menambahkan anggota: Rakha Abyan Hertamtama', '2025-11-27 23:14:12'),
(26, 'Tambah Anggota', 'Admin menambahkan anggota: Shidqi Athalla Arka Qafriyanto', '2025-11-27 23:14:55'),
(27, 'Tambah Anggota', 'Admin menambahkan anggota: Achmad Habibi', '2025-11-27 23:15:31'),
(28, 'Tambah Anggota', 'Admin menambahkan anggota: Alayavaro Rachmadia', '2025-11-27 23:16:09'),
(29, 'Tambah Buku', 'Admin menambahkan buku: Artificial Intelligence: A Modern Approach (4th Edition)', '2025-11-27 23:17:26'),
(30, 'Tambah Buku', 'Admin menambahkan buku: Clean Code', '2025-11-27 23:19:02'),
(31, 'Tambah Buku', 'Admin menambahkan buku: Introduction to Algorithms (CLRS, 3rd Edition)', '2025-11-27 23:20:26'),
(32, 'Tambah Buku', 'Admin menambahkan buku: Sapiens: A Brief History of Humankind', '2025-11-27 23:21:40'),
(33, 'Tambah Buku', 'Admin menambahkan buku: Atomic Habits', '2025-11-27 23:22:49'),
(34, 'Tambah Buku', 'Admin menambahkan buku: The Pragmatic Programmer (20th Anniversary)', '2025-11-27 23:24:09'),
(35, 'Tambah Buku', 'Admin menambahkan buku: Deep Learning', '2025-11-27 23:25:30'),
(36, 'Tambah Buku', 'Admin menambahkan buku: The Psychology of Money', '2025-11-27 23:26:43'),
(37, 'Tambah Buku', 'Admin menambahkan buku: The Subtle Art of Not Giving a F*ck', '2025-11-27 23:27:43'),
(38, 'Tambah Buku', 'Admin menambahkan buku: Thinking, Fast and Slow', '2025-11-27 23:28:44'),
(39, 'Tambah Buku', 'Admin menambahkan buku: Computer Networking: A Top-Down Approach (7th Edition)', '2025-11-27 23:30:59'),
(40, 'Tambah Buku', 'Admin menambahkan buku: Operating System Concepts (10th Edition)', '2025-11-27 23:32:15'),
(41, 'Tambah Buku', 'Admin menambahkan buku: Database System Concepts (7th Edition)', '2025-11-27 23:33:40'),
(42, 'Tambah Buku', 'Admin menambahkan buku: Harry Potter and the Sorcerer&#039;s Stone', '2025-11-27 23:34:45'),
(43, 'Tambah Buku', 'Admin menambahkan buku: To Kill a Mockingbird', '2025-11-27 23:36:02'),
(44, 'Tambah Ruang', 'Admin menambahkan ruang: Ruang Diponegoro', '2025-11-27 23:46:25'),
(45, 'Hapus Ruang', 'Admin menghapus ruang: Test Room 2025-11-27 17:46:03', '2025-11-27 23:46:28'),
(46, 'Hapus Ruang', 'Admin menghapus ruang: Ruang Diponegoro', '2025-11-27 23:46:36'),
(47, 'Tambah Ruang', 'Admin menambahkan ruang: Ruang Diponegoro', '2025-11-27 23:47:06'),
(48, 'Tambah Ruang', 'Admin menambahkan ruang: Ruang Pattimura', '2025-11-27 23:48:50'),
(49, 'Tambah Ruang', 'Admin menambahkan ruang: Ruang Kartini', '2025-11-27 23:50:09'),
(50, 'Tambah Ruang', 'Admin menambahkan ruang: Ruang Soedirman', '2025-11-27 23:51:11'),
(51, 'Edit Ruang', 'Admin mengedit ruang: Ruang Pattimura', '2025-11-27 23:51:54'),
(52, 'Edit Ruang', 'Admin mengedit ruang: Ruang Pattimura', '2025-11-27 23:52:08'),
(53, 'Logout', 'Admin Administrator logout dari sistem', '2025-11-27 23:52:32'),
(54, 'Login', 'Anggota Rizki Ramadhan login ke sistem', '2025-11-27 23:52:52'),
(55, 'Login', 'Anggota Rizki Ramadhan login ke sistem', '2025-11-27 23:54:36'),
(56, 'Login', 'Anggota Rizki Ramadhan login ke sistem', '2025-11-27 23:56:20'),
(57, 'Booking Ruang', 'Anggota Rizki Ramadhan memesan ruang: Ruang Diponegoro', '2025-11-27 23:56:45'),
(58, 'Logout', 'Anggota Rizki Ramadhan logout dari sistem', '2025-11-27 23:56:52'),
(59, 'Login', 'Anggota Achmad Habibi login ke sistem', '2025-11-27 23:57:03'),
(60, 'Booking Ruang', 'Anggota Achmad Habibi memesan ruang: Ruang Pattimura', '2025-11-27 23:57:31'),
(61, 'Logout', 'Anggota Achmad Habibi logout dari sistem', '2025-11-27 23:57:34'),
(62, 'Login', 'Admin  login ke sistem', '2025-11-28 00:18:07'),
(63, 'Tolak Booking', 'Admin menolak booking ID: 2', '2025-11-28 00:18:30'),
(64, 'Setujui Booking', 'Admin menyetujui booking ID: 1', '2025-11-28 00:18:33'),
(65, 'Tambah Peminjaman', 'Admin menambah peminjaman: Anggota ID 1, Buku ID 14', '2025-11-28 00:18:49'),
(66, 'Logout', 'Admin  logout dari sistem', '2025-11-28 00:18:54'),
(67, 'Login', 'Anggota Rizki Ramadhan login ke sistem', '2025-11-28 00:19:06'),
(68, 'Logout', 'Anggota Rizki Ramadhan logout dari sistem', '2025-11-28 00:19:13'),
(69, 'Login', 'Admin  login ke sistem', '2025-12-01 19:46:07'),
(70, 'Selesaikan Booking', 'Admin menyelesaikan booking ID: 1', '2025-12-01 19:46:38'),
(71, 'Pengembalian Buku', 'Admin mengembalikan buku ID: 1', '2025-12-01 19:46:59'),
(72, 'Hapus Buku', 'Admin menghapus buku: Test Book 2025-11-27 17:46:03', '2025-12-01 20:03:56'),
(73, 'Login', 'Anggota Rizki Ramadhan login ke sistem', '2025-12-01 21:24:41'),
(74, 'Booking Ruang', 'Anggota Rizki Ramadhan memesan ruang: Ruang Kartini', '2025-12-01 21:28:33'),
(75, 'Logout', 'Anggota Rizki Ramadhan logout dari sistem', '2025-12-01 21:31:52'),
(76, 'Login', 'Admin  login ke sistem', '2025-12-01 21:31:59'),
(77, 'Setujui Booking', 'Admin menyetujui booking ID: 3', '2025-12-01 21:32:06'),
(78, 'Logout', 'Admin  logout dari sistem', '2025-12-01 21:34:02'),
(79, 'Login', 'Anggota Rizki Ramadhan login ke sistem', '2025-12-01 21:34:09'),
(80, 'Logout', 'Anggota Rizki Ramadhan logout dari sistem', '2025-12-01 21:39:06'),
(81, 'Login', 'Admin  login ke sistem', '2025-12-01 21:39:11'),
(82, 'Logout', 'Admin  logout dari sistem', '2025-12-01 21:52:18'),
(83, 'Login', 'Admin  login ke sistem', '2025-12-01 22:35:41'),
(84, 'Logout', 'Admin  logout dari sistem', '2025-12-01 23:01:53'),
(85, 'Login', 'Admin  login ke sistem', '2025-12-03 21:13:39'),
(86, 'Logout', 'Admin  logout dari sistem', '2025-12-03 21:13:49'),
(87, 'Login', 'Admin  login ke sistem', '2025-12-03 21:13:55'),
(88, 'Login', 'Admin  login ke sistem', '2025-12-04 19:49:27'),
(89, 'Logout', 'Admin  logout dari sistem', '2025-12-04 20:19:09'),
(90, 'Login', 'Admin  login ke sistem', '2025-12-04 20:20:28'),
(91, 'Login', 'Admin  login ke sistem', '2026-06-03 07:38:06'),
(92, 'Logout', 'Admin  logout dari sistem', '2026-06-03 07:39:34');

-- --------------------------------------------------------

--
-- Struktur dari tabel `anggota`
--

CREATE TABLE `anggota` (
  `id_anggota` int(11) NOT NULL,
  `nim` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `prodi` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `tgl_daftar` date DEFAULT curdate(),
  `created_at` datetime(6) DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `anggota`
--

INSERT INTO `anggota` (`id_anggota`, `nim`, `nama`, `prodi`, `email`, `no_hp`, `username`, `password`, `status`, `tgl_daftar`, `created_at`) VALUES
(1, '241050191', 'Rizki Ramadhan', 'D3 - Sistem Informasi', '2410501091@mahasiswa.upnvj.ac.id', '089218741241', 'Rizki', '$2y$10$s2vRTETcPd1IXU7H0u0HL.z9EdAsOdvFkYvPzPKuWcfNZKtishan6', 'aktif', '2025-11-27', '2025-11-27 23:13:39.954625'),
(2, '2410501089', 'Rakha Abyan Hertamtama', 'D3 - Sistem Informasi', '2410501089@mahasiswa.upnvj.ac.id', '083771241232', 'Rakha', '$2y$10$C4qYTCMirZqNg2l4LvDjLOdZyaVtgVuiFvkLgF8S82HxN9DH2W.uu', 'aktif', '2025-11-27', '2025-11-27 23:14:12.571198'),
(3, '2410501077', 'Shidqi Athalla Arka Qafriyanto', 'D3 - Sistem Informasi', '2410501077@mahasiswa.upnvj.ac.id', '089317351234', 'Shidqi', '$2y$10$qiE3xt2vxKm4Uhkw5.Tsiunaof2fzMLr1rzamFkZGMdm7f77d/6Te', 'aktif', '2025-11-27', '2025-11-27 23:14:55.212437'),
(4, '2410501106', 'Achmad Habibi', 'D3 - Sistem Informasi', '2410501106@mahasiswa.upnvj.ac.id', '089347134124', 'Habibi', '$2y$10$M4LebD9qoUG4rfTPmqamLuWa7xRo0X3hiApZyfvwL4Fb3L2IpKtI2', 'aktif', '2025-11-27', '2025-11-27 23:15:31.649619'),
(5, '2410501095', 'Alayavaro Rachmadia', 'D3 - Sistem Informasi', '2410501095@mahasiswa.upnvj.ac.id', '085992131243', 'Varo', '$2y$10$h9Noxk.8T/agz4mBFJMMe.BDvD7pmrruO4w6j416.5yuNoBa.Cb12', 'aktif', '2025-11-27', '2025-11-27 23:16:09.903386');

-- --------------------------------------------------------

--
-- Struktur dari tabel `booking_ruang`
--

CREATE TABLE `booking_ruang` (
  `id_booking` int(11) NOT NULL,
  `id_anggota` int(11) NOT NULL,
  `id_ruang` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `keterangan` text DEFAULT NULL,
  `status` enum('Pending','Disetujui','Ditolak','Selesai') NOT NULL DEFAULT 'Pending',
  `alasan_penolakan` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `booking_ruang`
--

INSERT INTO `booking_ruang` (`id_booking`, `id_anggota`, `id_ruang`, `tanggal`, `jam_mulai`, `jam_selesai`, `keterangan`, `status`, `alasan_penolakan`, `created_at`) VALUES
(1, 1, 12, '2025-11-27', '13:30:00', '15:00:00', 'Presentasi Kelompok', 'Selesai', NULL, '2025-11-27 23:56:45'),
(2, 4, 13, '2025-11-27', '10:30:00', '12:30:00', 'Diskusi Organisasi', 'Ditolak', 'Sudah terisi', '2025-11-27 23:57:31'),
(3, 1, 14, '2025-12-01', '13:00:00', '15:00:00', 'DIskusi', 'Disetujui', NULL, '2025-12-01 21:28:33');

-- --------------------------------------------------------

--
-- Struktur dari tabel `buku`
--

CREATE TABLE `buku` (
  `id_buku` int(11) NOT NULL,
  `judul` varchar(200) NOT NULL,
  `pengarang` varchar(100) DEFAULT NULL,
  `penerbit` varchar(100) DEFAULT NULL,
  `tahun` int(11) DEFAULT NULL,
  `id_kategori` int(11) DEFAULT NULL,
  `isbn` varchar(50) DEFAULT NULL,
  `cover_file` varchar(200) DEFAULT NULL,
  `jumlah_eksemplar` int(11) DEFAULT 1,
  `total_dipinjam` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `buku`
--

INSERT INTO `buku` (`id_buku`, `judul`, `pengarang`, `penerbit`, `tahun`, `id_kategori`, `isbn`, `cover_file`, `jumlah_eksemplar`, `total_dipinjam`, `created_at`) VALUES
(12, 'Pemrograman Web dengan PHP &amp; MySQL', 'Budi Raharjo', 'Informatika', 2022, 1, '9786020011001', '1764259601_Pemro.jpg', 15, 0, '2025-11-27 23:06:41'),
(13, 'Artificial Intelligence: A Modern Approach (4th Edition)', 'Stuart Russell &amp; Peter Norvig', 'Pearson', 2020, 2, '978-0134610993', '1764260246_AI.jpg', 15, 0, '2025-11-27 23:17:26'),
(14, 'Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 1, '978-0132350884', '1764260342_CleanCode.jpg', 15, 0, '2025-11-27 23:19:02'),
(15, 'Introduction to Algorithms (CLRS, 3rd Edition)', 'Cormen, Leiserson, Rivest, Stein', 'MIT Press', 2009, 3, '978-0262033848', '1764260426_Algorithm.jpg', 15, 0, '2025-11-27 23:20:26'),
(16, 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 'Harper', 2015, 4, '978-0062316097', '1764260500_Sjrh.jpg', 15, 0, '2025-11-27 23:21:40'),
(17, 'Atomic Habits', 'James Clear', 'Penguin Random House', 2018, 5, '978-0735211292', '1764260569_atmc.png', 15, 0, '2025-11-27 23:22:49'),
(18, 'The Pragmatic Programmer (20th Anniversary)', 'David Thomas &amp; Andrew Hunt', 'Addison-Wesley', 2019, 1, '978-0135957059', '1764260649_Dvcd.jpg', 15, 0, '2025-11-27 23:24:09'),
(19, 'Deep Learning', 'Ian Goodfellow, Yoshua Bengio, Aaron Courville', 'MIT Press', 2016, 6, '978-0262035613', '1764260730_Deeop.jpg', 15, 0, '2025-11-27 23:25:30'),
(20, 'The Psychology of Money', 'Morgan Housel', 'Harriman House', 2020, 7, '978-0857197689', '1764260803_Psy.jpg', 15, 0, '2025-11-27 23:26:43'),
(21, 'The Subtle Art of Not Giving a F*ck', 'Mark Manson', 'Harper', 2016, 8, '978-0062457714', '1764260863_Art.jpg', 15, 0, '2025-11-27 23:27:43'),
(22, 'Thinking, Fast and Slow', 'Daniel Kahneman', 'Farrar, Straus and Giroux', 2011, 7, '978-0374533557', '1764260924_thnk.jpg', 15, 0, '2025-11-27 23:28:44'),
(23, 'Computer Networking: A Top-Down Approach (7th Edition)', 'James Kurose &amp; Keith Ross', 'Pearson', 2016, 9, '978-0133594140', '1764261059_net.jpg', 15, 0, '2025-11-27 23:30:59'),
(24, 'Operating System Concepts (10th Edition)', 'Silberschatz, Galvin, Gagne', 'Wiley', 2018, 10, '978-1119456339', '1764261135_SO.jpg', 15, 0, '2025-11-27 23:32:15'),
(25, 'Database System Concepts (7th Edition)', 'Silberschatz, Korth, Sudarshan', 'McGraw-Hill', 2020, 11, '978-0078022159', '1764261220_DATABASE.jpg', 15, 0, '2025-11-27 23:33:40'),
(26, 'Harry Potter and the Sorcerer&#039;s Stone', 'J. K. Rowling', 'Bloomsbury', 1997, 12, '978-0747532699', '1764261285_HPTR.jpg', 15, 0, '2025-11-27 23:34:45'),
(27, 'To Kill a Mockingbird', 'Harper Lee', 'J.B. Lippincott &amp; Co.', 1960, 13, '978-0061120084', '1764261362_HPT.jpg', 15, 0, '2025-11-27 23:36:02');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori_buku`
--

CREATE TABLE `kategori_buku` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori_buku`
--

INSERT INTO `kategori_buku` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Pemrograman'),
(2, 'Kecerdasan Buatan'),
(3, 'Algoritma'),
(4, 'Sejarah'),
(5, 'Pengembangan Diri'),
(6, 'Machine Learning'),
(7, 'Psikologi'),
(8, 'Motivasi'),
(9, 'Jaringan Komputer'),
(10, 'Sistem Operasi'),
(11, 'Basis Data'),
(12, 'Fiksi Fantasi'),
(13, 'Novel Klasik');

-- --------------------------------------------------------

--
-- Struktur dari tabel `peminjaman_buku`
--

CREATE TABLE `peminjaman_buku` (
  `id_pinjam` int(11) NOT NULL,
  `id_anggota` int(11) NOT NULL,
  `id_buku` int(11) NOT NULL,
  `tgl_pinjam` date NOT NULL,
  `tgl_jatuh_tempo` date NOT NULL,
  `tgl_kembali` date DEFAULT NULL,
  `status` enum('Dipinjam','Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
  `denda` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `peminjaman_buku`
--

INSERT INTO `peminjaman_buku` (`id_pinjam`, `id_anggota`, `id_buku`, `tgl_pinjam`, `tgl_jatuh_tempo`, `tgl_kembali`, `status`, `denda`, `created_at`) VALUES
(1, 1, 14, '2025-11-27', '2025-12-04', '2025-12-01', 'Dikembalikan', 0, '2025-11-28 00:18:49');

-- --------------------------------------------------------

--
-- Struktur dari tabel `rating_buku`
--

CREATE TABLE `rating_buku` (
  `id_rating` int(11) NOT NULL,
  `id_buku` int(11) NOT NULL,
  `id_anggota` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `review` text DEFAULT NULL,
  `tgl_rating` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `ruang_diskusi`
--

CREATE TABLE `ruang_diskusi` (
  `id_ruang` int(11) NOT NULL,
  `nama_ruang` varchar(100) NOT NULL,
  `kapasitas` int(11) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT 'default-room.png',
  `google_calendar` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `ruang_diskusi`
--

INSERT INTO `ruang_diskusi` (`id_ruang`, `nama_ruang`, `kapasitas`, `deskripsi`, `foto`, `google_calendar`) VALUES
(12, 'Ruang Diponegoro', 4, 'Meja kayu bundar, 4 kursi ergonomis, Stop kontak, Whiteboard mini, Wi-Fi perpustakaan dan Pencahayaan hangat', 'default-room.png', 'https://calendar.google.com/calendar/u/0?cid=NjcxMWMxZDg2NmEyMWRlMDcyYjc0ZDg3Zjk1OWI3MmEwMDZjOWNjOTdkNWEyYWI1Y2MyNmZjYzE3ZDIyMjU3MEBncm91cC5jYWxlbmRhci5nb29nbGUuY29t'),
(13, 'Ruang Pattimura', 8, 'Meja panjang, 8 kursi, LCD TV, HDMI cable, Whiteboard besar, Soundbar mini, Stop kontak lengkap dan Wi-Fi perpustakaan', 'default-room.png', 'https://calendar.google.com/calendar/u/0?cid=NDI3NjkyNDY3MTZjOGRmNDQ2M2RmNGU2NWE2Yzc4ODNkOGE0NDVmZDhiZDM3MGY3ZjU4NDhiMDJlYTdhNDRiZEBncm91cC5jYWxlbmRhci5nb29nbGUuY29t'),
(14, 'Ruang Kartini', 6, 'Meja persegi panjang, 6 kursi premium, Lampu warm white, Peredam suara dan Wi-Fi perpustakaan', 'default-room.png', 'https://calendar.google.com/calendar/u/0?cid=NDI3NjkyNDY3MTZjOGRmNDQ2M2RmNGU2NWE2Yzc4ODNkOGE0NDVmZDhiZDM3MGY3ZjU4NDhiMDJlYTdhNDRiZEBncm91cC5jYWxlbmRhci5nb29nbGUuY29t'),
(15, 'Ruang Soedirman', 12, 'Meja konferensi, 12 kursi, Proyektor + layar besar, Sound system ringan, Stop kontak di semua sudut, Whiteboard + marker dan Wi-Fi perpustakaan', 'default-room.png', 'https://calendar.google.com/calendar/u/0?cid=OTdkOWFhY2FkY2JlOTRkOTQ2NjM1MzExOGUwYTA1ZGE0NTcwMWY2NTg2NTQzYTcyODg2NTY1YjdmODg5MzZkM0Bncm91cC5jYWxlbmRhci5nb29nbGUuY29t');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `aktivitas`
--
ALTER TABLE `aktivitas`
  ADD PRIMARY KEY (`id_aktivitas`);

--
-- Indeks untuk tabel `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`id_anggota`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `unique_nim` (`nim`);

--
-- Indeks untuk tabel `booking_ruang`
--
ALTER TABLE `booking_ruang`
  ADD PRIMARY KEY (`id_booking`),
  ADD KEY `id_anggota` (`id_anggota`),
  ADD KEY `id_ruang` (`id_ruang`);

--
-- Indeks untuk tabel `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id_buku`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `kategori_buku`
--
ALTER TABLE `kategori_buku`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indeks untuk tabel `peminjaman_buku`
--
ALTER TABLE `peminjaman_buku`
  ADD PRIMARY KEY (`id_pinjam`),
  ADD KEY `id_anggota` (`id_anggota`),
  ADD KEY `id_buku` (`id_buku`);

--
-- Indeks untuk tabel `rating_buku`
--
ALTER TABLE `rating_buku`
  ADD PRIMARY KEY (`id_rating`),
  ADD KEY `id_buku` (`id_buku`),
  ADD KEY `id_anggota` (`id_anggota`);

--
-- Indeks untuk tabel `ruang_diskusi`
--
ALTER TABLE `ruang_diskusi`
  ADD PRIMARY KEY (`id_ruang`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `aktivitas`
--
ALTER TABLE `aktivitas`
  MODIFY `id_aktivitas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;

--
-- AUTO_INCREMENT untuk tabel `anggota`
--
ALTER TABLE `anggota`
  MODIFY `id_anggota` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `booking_ruang`
--
ALTER TABLE `booking_ruang`
  MODIFY `id_booking` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `buku`
--
ALTER TABLE `buku`
  MODIFY `id_buku` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT untuk tabel `kategori_buku`
--
ALTER TABLE `kategori_buku`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `peminjaman_buku`
--
ALTER TABLE `peminjaman_buku`
  MODIFY `id_pinjam` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `rating_buku`
--
ALTER TABLE `rating_buku`
  MODIFY `id_rating` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `ruang_diskusi`
--
ALTER TABLE `ruang_diskusi`
  MODIFY `id_ruang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `booking_ruang`
--
ALTER TABLE `booking_ruang`
  ADD CONSTRAINT `booking_ruang_ibfk_1` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`),
  ADD CONSTRAINT `booking_ruang_ibfk_2` FOREIGN KEY (`id_ruang`) REFERENCES `ruang_diskusi` (`id_ruang`);

--
-- Ketidakleluasaan untuk tabel `buku`
--
ALTER TABLE `buku`
  ADD CONSTRAINT `fk_buku_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_buku` (`id_kategori`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `peminjaman_buku`
--
ALTER TABLE `peminjaman_buku`
  ADD CONSTRAINT `peminjaman_buku_ibfk_1` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`),
  ADD CONSTRAINT `peminjaman_buku_ibfk_2` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
