-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 14, 2026 at 07:46 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `laundry_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `jwt_tokens`
--

CREATE TABLE `jwt_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(500) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jwt_tokens`
--

INSERT INTO `jwt_tokens` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(1, 5, 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VyX2lkIjo1LCJyb2xlIjoidXNlciIsImVtYWlsIjoiZWxqdW5AZ21haWwuY29tIiwiaWF0IjoxNzc1MDIzNjk4LCJleHAiOjE3NzUxMTAwOTh9.3RWznCwX2Exwc0OyYXYVQWnjirVhjWdPIPegyJNN83A', '2026-04-02 14:08:18', '2026-04-01 06:08:18'),
(8, 6, 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VyX2lkIjo2LCJyb2xlIjoiYWRtaW4iLCJlbWFpbCI6ImVsanVuYmFjYXJpc2FzMTBAZ21haWwuY29tIiwiaWF0IjoxNzc1MDI5NjYyLCJleHAiOjE3NzUxMTYwNjJ9.RqHMK_Di0eIT1L9E0_tiGMfwcxudFvxzFVRYmxywYW8', '2026-04-02 15:47:42', '2026-04-01 07:47:42');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `contact` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `login_attempts` int(11) DEFAULT 0,
  `lockout_time` datetime DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expires` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `password`, `contact`, `address`, `role`, `login_attempts`, `lockout_time`, `reset_token`, `reset_token_expires`, `created_at`) VALUES
(1, 'Admin', 'User', 'admin@laundry.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09123456789', NULL, 'admin', 1, NULL, NULL, NULL, '2026-04-01 05:57:29'),
(2, 'John', 'Doe', 'user@laundry.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0987654321', NULL, 'user', 0, NULL, NULL, NULL, '2026-04-01 05:57:29'),
(3, 'el', 'bacarisas', 'margahey@gmail.com', '$2y$10$lIe02j25KXKuneocFzCKTewZLSTZ/GUGEj5C5n9FC/fC1wrUSgxui', '09932184932', 'Caloocan City', 'user', 0, NULL, NULL, NULL, '2026-04-01 05:59:50'),
(4, 'Elijah', 'bacarisas', 'el@gmail.com', '$2y$10$QO7RYQ2K3Eb5m3Oa5D8NYeWIvDTZXXQW.mrdEOOkUJ85vGwpuz/qm', '09932184932', 'Caloocan City', 'user', 0, NULL, NULL, NULL, '2026-04-01 06:05:17'),
(5, 'Elijah', 'bacarisas', 'eljun@gmail.com', '$2y$10$8A6AuNThvuYNTKg2Mx.1GeFOEspL20ZwqQ5k8dpguLrb7L/G/oeAm', '09932184932', 'Caloocan City', 'admin', 5, '2026-04-01 08:17:49', NULL, NULL, '2026-04-01 06:08:18'),
(6, 'eljun', 'bacarisas', 'eljunbacarisas10@gmail.com', '$2y$10$15V2Qut/yynywIBz2bmkee07Ie1OyD2NstgXjV/r76vpm.enD5Bam', '09631832322', 'kapak sabalo', 'admin', 0, NULL, 'e9b25b620f500e009de1d968a15bac7058c0894db329ccb1d2ad6c22da36d186', '2026-04-01 09:14:18', '2026-04-01 06:13:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `jwt_tokens`
--
ALTER TABLE `jwt_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `jwt_tokens`
--
ALTER TABLE `jwt_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `jwt_tokens`
--
ALTER TABLE `jwt_tokens`
  ADD CONSTRAINT `jwt_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
