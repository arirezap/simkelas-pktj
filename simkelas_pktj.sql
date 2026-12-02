-- phpMyAdmin SQL Dump
-- version 5.0.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 10:06 AM
-- Server version: 10.4.14-MariaDB
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `simkelas_pktj`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `group_id` int(10) UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `jam_selesai_aktual` time DEFAULT NULL COMMENT 'Diisi saat kelas dikosongkan lebih awal',
  `keperluan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_lampiran` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lampiran` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lampiran_asli` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('menunggu','disetujui','ditolak','dibatalkan','selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `catatan_verifikator` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `released_by` int(10) UNSIGNED DEFAULT NULL,
  `released_at` datetime DEFAULT NULL,
  `released_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `kode`, `user_id`, `room_id`, `group_id`, `tanggal`, `jam_mulai`, `jam_selesai`, `jam_selesai_aktual`, `keperluan`, `jenis_lampiran`, `lampiran`, `lampiran_asli`, `status`, `catatan_verifikator`, `verified_by`, `verified_at`, `released_by`, `released_at`, `released_note`, `created_at`) VALUES
(1, 'KLS-DEMO-0001', 1, 1, 1, '2026-11-30', '08:33:57', '10:33:57', NULL, 'Kuliah Dasar Transportasi Jalan', NULL, NULL, NULL, 'disetujui', NULL, 4, '2026-11-30 09:03:57', NULL, NULL, NULL, '2026-11-30 02:03:57'),
(2, 'KLS-DEMO-0002', 1, 6, 3, '2026-11-30', '08:43:57', '10:43:57', NULL, 'Praktik Sistem Kelistrikan Otomotif', NULL, NULL, NULL, 'disetujui', NULL, 4, '2026-11-30 09:03:57', NULL, NULL, NULL, '2026-11-30 02:03:57'),
(3, 'KLS-DEMO-0003', 2, 4, 6, '2026-11-30', '08:00:00', '11:30:00', NULL, 'Pembekalan Diklat Pengujian Kendaraan', NULL, NULL, NULL, 'disetujui', NULL, 4, '2026-11-30 09:03:57', NULL, NULL, NULL, '2026-11-30 02:03:57'),
(4, 'KLS-DEMO-0004', 3, 2, 2, '2026-12-01', '08:00:00', '10:30:00', NULL, 'Kuliah Manajemen Lalu Lintas', NULL, NULL, NULL, 'disetujui', NULL, 4, '2026-11-30 09:40:04', NULL, NULL, NULL, '2026-11-30 02:03:57'),
(5, 'KLS-DEMO-0005', 1, 2, 5, '2026-12-01', '09:00:00', '11:00:00', NULL, 'Seminar Rekayasa Sistem', NULL, NULL, NULL, 'ditolak', 'aaa', 4, '2026-11-30 11:53:19', NULL, NULL, NULL, '2026-11-30 02:03:57'),
(6, 'KLS-DEMO-0006', 2, 4, 4, '2026-12-02', '13:00:00', '15:30:00', NULL, 'Praktik Mesin Diesel', NULL, NULL, NULL, 'disetujui', NULL, 4, '2026-11-30 09:48:25', NULL, NULL, NULL, '2026-11-30 02:03:57'),
(7, 'KLS-261201-A36AA9', 3, 1, 2, '2026-12-02', '11:00:00', '13:00:00', NULL, 'Kuliah Sistem Transportasi Jalan', 'Jadwal Pembelajaran', 'b7a03b171394740bff1e587257cedef4.pdf', 'Jadwal_Pembelajaran_Simulasi.pdf', 'disetujui', 'Silahkan', 4, '2026-12-01 14:57:25', NULL, NULL, NULL, '2026-12-01 07:56:42');

-- --------------------------------------------------------

--
-- Table structure for table `booking_logs`
--

CREATE TABLE `booking_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `aksi` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_logs`
--

INSERT INTO `booking_logs` (`id`, `booking_id`, `user_id`, `aksi`, `catatan`, `created_at`) VALUES
(1, 1, 1, 'diajukan', 'Data contoh', '2026-11-30 02:03:57'),
(2, 2, 1, 'diajukan', 'Data contoh', '2026-11-30 02:03:57'),
(3, 5, 1, 'diajukan', 'Data contoh', '2026-11-30 02:03:57'),
(4, 3, 2, 'diajukan', 'Data contoh', '2026-11-30 02:03:57'),
(5, 6, 2, 'diajukan', 'Data contoh', '2026-11-30 02:03:57'),
(6, 4, 3, 'diajukan', 'Data contoh', '2026-11-30 02:03:57'),
(8, 1, 4, 'disetujui', 'Data contoh', '2026-11-30 02:03:57'),
(9, 2, 4, 'disetujui', 'Data contoh', '2026-11-30 02:03:57'),
(10, 3, 4, 'disetujui', 'Data contoh', '2026-11-30 02:03:57'),
(11, 4, 4, 'disetujui', NULL, '2026-11-30 02:40:04'),
(12, 6, 4, 'disetujui', NULL, '2026-11-30 02:48:25'),
(13, 5, 4, 'ditolak', 'aaa', '2026-11-30 04:53:19'),
(14, 7, 3, 'diajukan', 'Jadwal Pembelajaran (Simulasi)', '2026-12-01 07:56:42'),
(15, 7, 4, 'disetujui', 'Silahkan', '2026-12-01 07:57:25');

-- --------------------------------------------------------

--
-- Table structure for table `campuses`
--

CREATE TABLE `campuses` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `campuses`
--

INSERT INTO `campuses` (`id`, `kode`, `nama`, `alamat`, `created_at`) VALUES
(1, 'PRT', 'Kampus Perintis', 'Kota Tegal, Jawa Tengah', '2026-11-30 02:03:57'),
(2, 'MGD', 'Kampus Margadana', 'Kota Tegal, Jawa Tengah', '2026-11-30 02:03:57');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(10) UNSIGNED NOT NULL,
  `campus_id` int(10) UNSIGNED NOT NULL,
  `kode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gedung` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kapasitas` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `fasilitas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `campus_id`, `kode`, `nama`, `gedung`, `kapasitas`, `fasilitas`, `status`, `created_at`) VALUES
(1, 1, 'PRT-101', 'Ruang Kelas 101', 'Gedung Kuliah A Lt. 1', 40, 'Proyektor, AC, Papan tulis', 'aktif', '2026-11-30 02:03:57'),
(2, 1, 'PRT-102', 'Ruang Kelas 102', 'Gedung Kuliah A Lt. 1', 40, 'Proyektor, AC, Papan tulis', 'aktif', '2026-11-30 02:03:57'),
(3, 1, 'PRT-103', 'Ruang Kelas 103', 'Gedung Kuliah B Lt. 1', 32, 'Proyektor, Kipas angin', 'aktif', '2026-11-30 02:03:57'),
(4, 1, 'PRT-201', 'Ruang Kelas 201', 'Gedung Kuliah A Lt. 2', 50, 'Proyektor, AC, Sound system', 'aktif', '2026-11-30 02:03:57'),
(5, 1, 'PRT-LK', 'Laboratorium Komputer', 'Gedung Laboratorium Terpadu', 30, 'PC, Proyektor, AC', 'aktif', '2026-11-30 02:03:57'),
(6, 2, 'MGD-101', 'Ruang Kelas 101', 'Gedung Diklat Utama Lt. 1', 36, 'Proyektor, AC', 'aktif', '2026-11-30 02:03:57'),
(7, 2, 'MGD-102', 'Ruang Kelas 102', 'Gedung Diklat Utama Lt. 1', 36, 'Proyektor, AC', 'aktif', '2026-11-30 02:03:57'),
(8, 2, 'MGD-201', 'Ruang Kelas 201', 'Gedung Diklat Utama Lt. 2', 60, 'Proyektor, AC, Sound system', 'aktif', '2026-11-30 02:03:57'),
(9, 2, 'MGD-202', 'Ruang Kelas 202', 'Gedung Bengkel & Praktik', 28, 'Proyektor, Kipas angin', 'nonaktif', '2026-11-30 02:03:57');

-- --------------------------------------------------------

--
-- Table structure for table `study_groups`
--

CREATE TABLE `study_groups` (
  `id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prodi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jumlah` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_groups`
--

INSERT INTO `study_groups` (`id`, `nama`, `prodi`, `jumlah`, `aktif`) VALUES
(1, 'MTJ-1A', 'Manajemen Transportasi Jalan', 30, 1),
(2, 'MTJ-2A', 'Manajemen Transportasi Jalan', 28, 1),
(3, 'TRO-1A', 'Teknologi Rekayasa Otomotif', 32, 1),
(4, 'TRO-2A', 'Teknologi Rekayasa Otomotif', 30, 1),
(5, 'RSTJ-3A', 'Rekayasa Sistem Transportasi Jalan', 25, 1),
(6, 'DIKLAT-PKB-1', 'Diklat Pengujian Kendaraan Bermotor Gel. 1', 40, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('pemesan','verifikator','taruna') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `group_id` int(10) UNSIGNED DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `nama`, `role`, `jabatan`, `group_id`, `aktif`, `created_at`) VALUES
(1, 'prodi_mtj', '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Pengurus Prodi MTJ', 'pemesan', 'Pengurus Program Studi', NULL, 1, '2026-11-30 02:03:57'),
(2, 'diklat', '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Pengurus Diklat', 'pemesan', 'Pengurus Diklat', NULL, 1, '2026-11-30 02:03:57'),
(3, 'dosen1', '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Dosen Pengampu', 'pemesan', 'Dosen', NULL, 1, '2026-11-30 02:03:57'),
(4, 'petugas', '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Petugas Sarpras', 'verifikator', 'Petugas Sarana Prasarana', NULL, 1, '2026-11-30 02:03:57'),
(5, 'taruna_mtj1a', '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Ketua Kelompok MTJ-1A', 'taruna', 'Taruna', 1, 1, '2026-11-30 02:03:57'),
(6, 'taruna_tro1a', '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Ketua Kelompok TRO-1A', 'taruna', 'Taruna', 3, 1, '2026-11-30 02:03:57'),
(7, 'taruna_pkb1', '$2y$10$5WU61UW/f3zM1opsUQNUpOlJixxi6VMtw1vXkOwivsGoQ50V86YKe', 'Ketua Diklat PKB-1', 'taruna', 'Peserta Diklat', 6, 1, '2026-11-30 02:03:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bookings_kode` (`kode`),
  ADD KEY `idx_bookings_room_tgl` (`room_id`,`tanggal`),
  ADD KEY `idx_bookings_group_tgl` (`group_id`,`tanggal`),
  ADD KEY `idx_bookings_user` (`user_id`),
  ADD KEY `idx_bookings_status` (`status`),
  ADD KEY `fk_bookings_ver` (`verified_by`),
  ADD KEY `fk_bookings_rel` (`released_by`);

--
-- Indexes for table `booking_logs`
--
ALTER TABLE `booking_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logs_booking` (`booking_id`),
  ADD KEY `fk_logs_user` (`user_id`);

--
-- Indexes for table `campuses`
--
ALTER TABLE `campuses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_campuses_kode` (`kode`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rooms_campus_kode` (`campus_id`,`kode`);

--
-- Indexes for table `study_groups`
--
ALTER TABLE `study_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_groups_nama` (`nama`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD KEY `fk_users_group` (`group_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `booking_logs`
--
ALTER TABLE `booking_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `campuses`
--
ALTER TABLE `campuses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `study_groups`
--
ALTER TABLE `study_groups`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_group` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`),
  ADD CONSTRAINT `fk_bookings_rel` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_bookings_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  ADD CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_bookings_ver` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `booking_logs`
--
ALTER TABLE `booking_logs`
  ADD CONSTRAINT `fk_logs_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `rooms`
--
ALTER TABLE `rooms`
  ADD CONSTRAINT `fk_rooms_campus` FOREIGN KEY (`campus_id`) REFERENCES `campuses` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_group` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
