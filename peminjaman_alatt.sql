-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 09 Feb 2026 pada 13.45
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.4.2

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `peminjaman_alatt`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `alat`
--

CREATE TABLE `alat` (
  `id` int(11) NOT NULL,
  `kode_alat` varchar(20) NOT NULL,
  `nama_alat` varchar(100) NOT NULL,
  `id_kategori` int(11) DEFAULT NULL,
  `stok` int(11) DEFAULT 0,
  `deskripsi` text DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `alat`
--

INSERT INTO `alat` (`id`, `kode_alat`, `nama_alat`, `id_kategori`, `stok`, `deskripsi`, `gambar`) VALUES
(3, 'ALT-008', 'Mouse', 4, 5, 'Jangan sampe rusak\r\n', 'alat_1770552601_69887d1927565.jpeg'),
(4, 'ALT-007', 'Monitor', 5, 5, 'Jangan sampe rusak', 'alat_1770552567_69887cf77a15a.jpeg'),
(6, 'ALT-006', 'Wifi', 5, 5, 'Jangan sampek rusak', 'alat_1770552511_69887cbf20504.jpeg'),
(8, 'ALT-005', 'LEPTOP Gaming', 5, 5, 'Jangan sampe rusak\r\n', 'alat_1770552467_69887c936a411.jpeg'),
(13, 'ALT-004', 'Papan tulis', 9, 4, 'Di pakek dengan baik', 'alat_1770552401_69887c515d555.jpeg'),
(14, 'ALT-003', 'PC', 5, 5, 'Jangan sampek rusak', 'alat_1770552352_69887c205ccfa.jpeg'),
(15, 'ALT-002', 'Headset', 5, 5, 'jangan sampe rusak', 'alat_1770552008_69887ac88e202.jpeg'),
(17, 'ALT-001', 'Kyboard', 5, 12, 'Jangan sampe rusak', 'alat_1770567782_6988b866ca47e.jpeg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id`, `nama_kategori`) VALUES
(4, 'Buku'),
(5, 'Elektronik'),
(9, 'Buku');

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `aktivitas` text NOT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id`, `id_user`, `aktivitas`, `waktu`) VALUES
(1, 1, 'User admin login ke sistem', '2026-01-26 03:29:10'),
(2, 4, 'User john28 login ke sistem', '2026-01-26 03:33:11'),
(3, 1, 'User admin login ke sistem', '2026-01-26 03:33:28'),
(4, 4, 'User john28 login ke sistem', '2026-01-26 03:34:10'),
(5, 2, 'User petugas login ke sistem', '2026-01-26 03:36:11'),
(6, 4, 'User john28 login ke sistem', '2026-01-26 03:36:45'),
(7, 2, 'User petugas login ke sistem', '2026-01-26 03:37:15'),
(8, 1, 'User admin login ke sistem', '2026-01-26 03:38:10'),
(9, 1, 'User admin login ke sistem', '2026-01-26 03:49:07'),
(10, 1, 'User admin login ke sistem', '2026-01-26 04:08:34'),
(11, 1, 'User admin login ke sistem', '2026-01-26 23:47:41'),
(12, 1, 'User admin login ke sistem', '2026-01-26 23:48:07'),
(13, 4, 'User john28 login ke sistem', '2026-01-27 00:03:24'),
(14, 2, 'User petugas login ke sistem', '2026-01-27 00:06:37'),
(26, 2, 'User petugas login ke sistem', '2026-02-03 00:15:56'),
(27, 4, 'User john28 login ke sistem', '2026-02-03 00:16:15'),
(28, 1, 'User admin login ke sistem', '2026-02-03 00:16:52'),
(29, 2, 'User petugas login ke sistem', '2026-02-03 00:17:12'),
(30, 4, 'User john28 login ke sistem', '2026-02-03 00:17:54'),
(31, 1, 'User admin login ke sistem', '2026-02-03 00:18:20'),
(32, 4, 'User john28 login ke sistem', '2026-02-03 01:04:20'),
(33, 1, 'User admin login ke sistem', '2026-02-03 01:05:58'),
(34, 4, 'User john28 login ke sistem', '2026-02-03 03:38:33'),
(35, 1, 'User admin login ke sistem', '2026-02-03 03:39:32'),
(36, 2, 'User petugas login ke sistem', '2026-02-03 03:41:18'),
(37, 1, 'User admin login ke sistem', '2026-02-03 03:48:09'),
(38, 4, 'User john28 login ke sistem', '2026-02-03 03:52:51'),
(39, 1, 'User admin login ke sistem', '2026-02-03 04:09:27'),
(40, 4, 'User john28 login ke sistem', '2026-02-03 04:10:05'),
(41, 2, 'User petugas login ke sistem', '2026-02-03 04:15:54'),
(42, 4, 'User john28 login ke sistem', '2026-02-03 04:19:08'),
(43, 2, 'User petugas login ke sistem', '2026-02-03 04:20:42'),
(44, 1, 'User admin login ke sistem', '2026-02-03 04:26:27'),
(46, 1, 'User admin login ke sistem', '2026-02-03 05:16:56'),
(47, 4, 'User john28 login ke sistem', '2026-02-03 05:21:48'),
(48, 2, 'User petugas login ke sistem', '2026-02-03 05:22:34'),
(49, 1, 'User admin login ke sistem', '2026-02-03 05:23:29'),
(50, 1, 'User admin login ke sistem', '2026-02-03 05:46:21'),
(51, 4, 'User john28 login ke sistem', '2026-02-03 05:46:46'),
(52, 1, 'User admin login ke sistem', '2026-02-03 05:49:36'),
(53, 4, 'User john28 login ke sistem', '2026-02-03 05:49:57'),
(54, 4, 'User john28 login ke sistem', '2026-02-08 09:13:37'),
(55, 1, 'User admin login ke sistem', '2026-02-08 09:14:12'),
(56, 2, 'User petugas login ke sistem', '2026-02-08 09:16:32'),
(57, 1, 'User admin login ke sistem', '2026-02-08 09:16:54'),
(58, 1, 'User admin login ke sistem', '2026-02-08 11:34:03'),
(59, 4, 'User john28 login ke sistem', '2026-02-08 11:35:10'),
(60, 2, 'User petugas login ke sistem', '2026-02-08 11:35:42'),
(61, 1, 'User admin login ke sistem', '2026-02-08 11:40:43'),
(62, 4, 'User john28 login ke sistem', '2026-02-08 11:48:05'),
(63, 1, 'User admin login ke sistem', '2026-02-08 11:49:09'),
(64, 4, 'User john28 login ke sistem', '2026-02-08 12:00:23'),
(65, 1, 'User admin login ke sistem', '2026-02-08 12:04:45'),
(66, 4, 'User john28 login ke sistem', '2026-02-08 12:11:28'),
(67, 1, 'User admin login ke sistem', '2026-02-08 12:15:59'),
(68, 1, 'User admin login ke sistem', '2026-02-08 12:18:09'),
(69, 4, 'User john28 login ke sistem', '2026-02-08 12:18:19'),
(70, 4, 'User john28 login ke sistem', '2026-02-08 12:25:37'),
(71, 2, 'User petugas login ke sistem', '2026-02-08 13:28:45'),
(72, 1, 'User admin login ke sistem', '2026-02-08 13:30:07'),
(73, 4, 'User john28 login ke sistem', '2026-02-08 13:37:00'),
(74, 1, 'User admin login ke sistem', '2026-02-08 13:47:02'),
(75, 2, 'User petugas login ke sistem', '2026-02-08 13:49:25'),
(76, 2, 'User petugas logout dari sistem', '2026-02-08 13:50:36'),
(77, 1, 'User admin login ke sistem', '2026-02-08 13:50:42'),
(78, 1, 'User admin logout dari sistem', '2026-02-08 13:51:11'),
(79, 1, 'User admin login ke sistem', '2026-02-08 13:51:18'),
(80, 1, 'User admin logout dari sistem', '2026-02-08 13:51:29'),
(81, 1, 'User admin login ke sistem', '2026-02-08 13:51:35'),
(82, 1, 'User admin logout dari sistem', '2026-02-08 13:51:45'),
(83, 4, 'User john28 login ke sistem', '2026-02-08 13:51:53'),
(84, 4, 'User john28 logout dari sistem', '2026-02-08 14:00:52'),
(85, 1, 'User admin login ke sistem', '2026-02-08 14:00:58'),
(86, 1, 'User admin logout dari sistem', '2026-02-08 14:01:44'),
(87, 2, 'User petugas login ke sistem', '2026-02-08 14:01:52'),
(88, 2, 'User petugas logout dari sistem', '2026-02-08 14:02:10'),
(89, 1, 'User admin login ke sistem', '2026-02-08 14:02:16'),
(90, 1, 'User admin logout dari sistem', '2026-02-08 14:05:34'),
(91, 4, 'User john28 login ke sistem', '2026-02-08 14:05:48'),
(92, 4, 'User john28 logout dari sistem', '2026-02-08 14:15:17'),
(93, 1, 'User admin login ke sistem', '2026-02-08 14:15:23'),
(94, 1, 'User admin logout dari sistem', '2026-02-08 14:17:13'),
(95, 4, 'User john28 login ke sistem', '2026-02-08 14:17:19'),
(96, 4, 'User john28 logout dari sistem', '2026-02-08 14:18:38'),
(97, 2, 'User petugas login ke sistem', '2026-02-08 14:18:45'),
(98, 2, 'User petugas logout dari sistem', '2026-02-08 14:19:08'),
(99, 4, 'User john28 login ke sistem', '2026-02-08 14:19:14'),
(100, 4, 'User john28 logout dari sistem', '2026-02-08 14:19:42'),
(101, 2, 'User petugas login ke sistem', '2026-02-08 14:19:48'),
(102, 2, 'User petugas logout dari sistem', '2026-02-08 14:19:58'),
(103, 4, 'User john28 login ke sistem', '2026-02-08 14:20:03'),
(104, 4, 'User john28 logout dari sistem', '2026-02-08 14:26:31'),
(105, 4, 'User john28 login ke sistem', '2026-02-08 14:26:39'),
(106, 4, 'User john28 logout dari sistem', '2026-02-08 14:26:41'),
(107, 2, 'User petugas login ke sistem', '2026-02-08 14:26:47'),
(108, 2, 'User petugas logout dari sistem', '2026-02-08 14:27:04'),
(109, 4, 'User john28 login ke sistem', '2026-02-08 14:27:10'),
(114, 4, 'User john28 login ke sistem', '2026-02-08 15:47:50'),
(115, 2, 'User petugas login ke sistem', '2026-02-08 15:49:06'),
(116, 4, 'User john28 login ke sistem', '2026-02-08 15:49:34'),
(117, 4, 'User john28 login ke sistem', '2026-02-08 15:51:16'),
(118, 2, 'User petugas login ke sistem', '2026-02-08 15:54:27'),
(119, 4, 'User john28 login ke sistem', '2026-02-08 15:55:29'),
(120, 1, 'User admin login ke sistem', '2026-02-08 15:55:46'),
(121, 4, 'User john28 login ke sistem', '2026-02-08 16:00:19'),
(122, 2, 'User petugas login ke sistem', '2026-02-08 16:04:19'),
(123, 4, 'User john28 login ke sistem', '2026-02-08 16:04:56'),
(124, 1, 'User admin login ke sistem', '2026-02-08 16:20:57'),
(125, 4, 'User john28 login ke sistem', '2026-02-08 16:23:40'),
(126, 2, 'User petugas login ke sistem', '2026-02-08 16:48:55'),
(127, 4, 'User john28 login ke sistem', '2026-02-08 16:49:33'),
(128, 2, 'User petugas login ke sistem', '2026-02-08 16:51:33'),
(129, 1, 'User admin login ke sistem', '2026-02-08 16:56:25'),
(130, 1, 'User admin login ke sistem', '2026-02-08 23:35:42'),
(131, 4, 'User john28 login ke sistem', '2026-02-08 23:36:33'),
(132, 1, 'User admin login ke sistem', '2026-02-08 23:49:52'),
(133, 4, 'User john28 login ke sistem', '2026-02-09 00:13:44'),
(134, 1, 'User admin login ke sistem', '2026-02-09 00:17:03'),
(135, 4, 'User john28 login ke sistem', '2026-02-09 00:21:17'),
(136, 1, 'User admin login ke sistem', '2026-02-09 00:22:19'),
(137, 4, 'User john28 login ke sistem', '2026-02-09 00:32:09'),
(138, 1, 'User admin login ke sistem', '2026-02-09 00:34:51'),
(139, 2, 'User petugas login ke sistem', '2026-02-09 00:38:52'),
(140, 4, 'User john28 login ke sistem', '2026-02-09 00:39:53'),
(141, 1, 'User admin login ke sistem', '2026-02-09 00:41:48'),
(142, 4, 'User john28 login ke sistem', '2026-02-09 00:52:53'),
(143, 1, 'User admin login ke sistem', '2026-02-09 00:55:38'),
(144, 1, 'User admin login ke sistem', '2026-02-09 01:02:17'),
(145, 1, 'User admin login ke sistem', '2026-02-09 01:03:58'),
(146, 1, 'User admin login ke sistem', '2026-02-09 01:07:50'),
(147, 1, 'User admin login ke sistem', '2026-02-09 01:12:22'),
(148, 4, 'User john28 login ke sistem', '2026-02-09 01:28:49'),
(149, 2, 'User petugas login ke sistem', '2026-02-09 01:29:29'),
(150, 1, 'User admin login ke sistem', '2026-02-09 01:30:05'),
(151, 4, 'User john28 login ke sistem', '2026-02-09 01:43:26'),
(152, 1, 'User admin login ke sistem', '2026-02-09 01:43:40'),
(153, 4, 'User john28 login ke sistem', '2026-02-09 01:45:52'),
(154, 2, 'User petugas login ke sistem', '2026-02-09 01:46:27'),
(155, 1, 'User admin login ke sistem', '2026-02-09 01:55:16'),
(156, 4, 'User john28 login ke sistem', '2026-02-09 01:55:30'),
(157, 2, 'User petugas login ke sistem', '2026-02-09 01:56:49'),
(158, 1, 'User admin login ke sistem', '2026-02-09 02:30:21'),
(159, 1, 'User admin login ke sistem', '2026-02-09 02:31:06'),
(160, 4, 'User john28 login ke sistem', '2026-02-09 02:32:38'),
(161, 2, 'User petugas login ke sistem', '2026-02-09 02:34:20'),
(162, 4, 'User john28 login ke sistem', '2026-02-09 02:35:00'),
(163, 1, 'User admin login ke sistem', '2026-02-09 02:35:41'),
(164, 1, 'User admin login ke sistem', '2026-02-09 12:04:14'),
(165, 4, 'User john28 login ke sistem', '2026-02-09 12:05:10'),
(166, 1, 'User admin login ke sistem', '2026-02-09 12:05:40'),
(167, 4, 'User john28 login ke sistem', '2026-02-09 12:06:16'),
(168, 1, 'User admin login ke sistem', '2026-02-09 12:06:47'),
(169, 4, 'User john28 login ke sistem', '2026-02-09 12:07:43'),
(170, 1, 'User admin login ke sistem', '2026-02-09 12:08:02'),
(171, 1, 'User admin login ke sistem', '2026-02-09 12:25:34');

-- --------------------------------------------------------

--
-- Struktur dari tabel `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_alat` int(11) NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali_rencana` date NOT NULL,
  `tanggal_kembali_realitas` date DEFAULT NULL,
  `jumlah` int(11) NOT NULL,
  `status` enum('pending','disetujui','ditolak','dikembalikan') DEFAULT 'pending',
  `id_petugas` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `peminjaman`
--

INSERT INTO `peminjaman` (`id`, `id_user`, `id_alat`, `tanggal_pinjam`, `tanggal_kembali_rencana`, `tanggal_kembali_realitas`, `jumlah`, `status`, `id_petugas`) VALUES
(11, 4, 6, '2026-02-03', '2026-02-03', '2026-02-03', 1, 'dikembalikan', 2),
(12, 4, 13, '2026-02-08', '2026-02-09', '2026-02-08', 1, 'dikembalikan', 2),
(20, 4, 3, '2026-02-09', '2026-02-10', '2026-02-09', 1, 'dikembalikan', 2),
(21, 4, 8, '2026-02-09', '2026-02-16', '2026-02-09', 2, 'dikembalikan', 2),
(22, 4, 8, '2026-02-09', '2026-02-10', NULL, 5, 'ditolak', 2),
(23, 4, 13, '2026-02-09', '2026-02-10', '2026-02-09', 4, 'dikembalikan', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('admin','petugas','peminjam') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$12$loXr5BSwCL9hGXzVE56PYOUC1p4v9QuzDUA0.MiHD0HZ4SchIM/m2', 'Administrator', 'admin', '2026-01-26 03:24:42'),
(2, 'petugas', '$2y$12$S.85.0f.7n3A08o4kkzA2ONX2i9w9hfDP/TdJCdUYeIShYWEOaaG.', 'Petugas', 'petugas', '2026-01-26 03:24:42'),
(4, 'john28', '$2y$12$l1st3aZ3QkRPcj7LTGd3deuKFH1WU/aOVkZE3NQPYHOg.GuuYc4wS', 'Juni Arta', 'peminjam', '2026-01-26 03:30:39');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `alat`
--
ALTER TABLE `alat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_alat` (`kode_alat`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_alat` (`id_alat`),
  ADD KEY `id_petugas` (`id_petugas`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `alat`
--
ALTER TABLE `alat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=172;

--
-- AUTO_INCREMENT untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `alat`
--
ALTER TABLE `alat`
  ADD CONSTRAINT `alat_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `log_aktivitas_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `peminjaman_ibfk_3` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
