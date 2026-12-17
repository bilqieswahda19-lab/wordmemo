-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 17, 2026 at 01:12 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `wordmemo_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `kosakata`
--

CREATE TABLE `kosakata` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `bahasa` varchar(50) NOT NULL,
  `kata` varchar(100) NOT NULL,
  `arti` varchar(255) NOT NULL,
  `contoh_kalimat` text NOT NULL,
  `jadwal_review` date NOT NULL,
  `tingkat_kesulitan` enum('Rendah','Sedang','Tinggi') DEFAULT 'Sedang',
  `status_pengulangan` enum('Belum Diulang','Sudah Diulang') DEFAULT 'Belum Diulang',
  `catatan_mentor` text,
  `status_validasi` enum('Menunggu Koreksi','Valid','Perlu Revisi') DEFAULT 'Menunggu Koreksi',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kosakata`
--

INSERT INTO `kosakata` (`id`, `user_id`, `bahasa`, `kata`, `arti`, `contoh_kalimat`, `jadwal_review`, `tingkat_kesulitan`, `status_pengulangan`, `catatan_mentor`, `status_validasi`, `created_at`) VALUES
(1, 1, 'Inggris', 'Ephemeral', 'Berlangsung singkat / sementara', 'Fashion trends are often ephemeral.', '2026-12-12', 'Tinggi', 'Belum Diulang', 'Penggunaan kalimat sudah tepat dan natural.', 'Valid', '2026-12-08 23:44:43'),
(2, 1, 'Spanyol', 'Madrugada', 'Dini hari', 'Me gusta estudiar en la madrugada.', '2026-12-11', 'Sedang', 'Sudah Diulang', 'ya benar', 'Valid', '2026-12-08 23:44:43'),
(3, 1, 'inggris', 'never', 'tidak pernah', 'i never drink coffee', '2026-12-09', 'Sedang', 'Belum Diulang', 'sudah betul ya', 'Valid', '2026-12-09 00:12:07'),
(4, 1, 'spanyol', 'una', 'satu', 'yo tengo una pina', '2026-12-09', 'Sedang', 'Belum Diulang', 'y btul', 'Valid', '2026-12-09 04:20:39'),
(5, 1, 'inggris', 'vegetable', 'vegetable', 'i eats vegetable every day', '2026-12-17', 'Sedang', 'Belum Diulang', 'harusnya cukup eat saja, dan vegetable artinya sayuran', 'Perlu Revisi', '2026-12-17 13:06:19'),
(6, 1, 'inggris', 'someone', 'seseorang', 'i like someone', '2026-12-17', 'Sedang', 'Belum Diulang', 'sudah benar ya', 'Valid', '2026-12-17 13:07:18');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('pembelajar','mentor') NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'Bilqies Wahda', 'pembelajar', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pembelajar', '2026-12-08 23:44:42'),
(2, 'Dosen Mentor Bahasa', 'mentor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor', '2026-12-08 23:44:42');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `kosakata`
--
ALTER TABLE `kosakata`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `kosakata`
--
ALTER TABLE `kosakata`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `kosakata`
--
ALTER TABLE `kosakata`
  ADD CONSTRAINT `kosakata_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
