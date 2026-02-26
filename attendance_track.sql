-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Feb 26, 2026 at 12:59 AM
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
-- Database: `attendance_track`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

CREATE TABLE `attendance_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `log_date` date NOT NULL,
  `time_in` datetime DEFAULT NULL,
  `time_out` datetime DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Present',
  `auth_lat` decimal(10,8) DEFAULT NULL,
  `auth_lng` decimal(11,8) DEFAULT NULL,
  `distance_meter` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_logs`
--

INSERT INTO `attendance_logs` (`id`, `user_id`, `log_date`, `time_in`, `time_out`, `status`, `auth_lat`, `auth_lng`, `distance_meter`) VALUES
(33, 47, '2026-02-20', '2026-02-20 10:27:20', NULL, 'Present', 14.55699800, 121.07951660, 0.80),
(36, 54, '2026-02-20', '2026-02-20 15:30:55', '2026-02-20 15:30:59', 'Present', 14.55692450, 121.07970250, 0.53),
(37, 55, '2026-02-21', '2026-02-21 13:49:20', '2026-02-21 13:49:22', 'Present', 14.55700700, 121.08009900, 0.00),
(38, 56, '2026-02-21', '2026-02-21 13:51:01', '2026-02-21 13:51:03', 'Present', 14.55700700, 121.08009900, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `pinnedlocations`
--

CREATE TABLE `pinnedlocations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `pinnedLat` decimal(10,8) NOT NULL,
  `pinnedLng` decimal(11,8) NOT NULL,
  `radius_meters` int(11) NOT NULL DEFAULT 15,
  `radius` int(11) DEFAULT 100,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pinnedlocations`
--

INSERT INTO `pinnedlocations` (`id`, `user_id`, `pinnedLat`, `pinnedLng`, `radius_meters`, `radius`, `created_at`) VALUES
(19, NULL, 14.55700700, 121.08009900, 15, 100, '2026-02-20 02:23:31');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `contact_no` int(255) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(150) NOT NULL,
  `photo` varchar(255) NOT NULL,
  `role` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `contact_no`, `name`, `password`, `email`, `photo`, `role`) VALUES
(37, 2147483647, 'Admin', 'admin@example.com', 'admin@example.com', 'profile_37_1771652820.jpg', 1),
(47, 2147483647, 'Gon', '123456', 'gon@gmail.com', 'profile_47_1771554485.jpg', 0),
(54, 2147483647, 'Kaaarl', 'karl@gmail.com', 'karl@gmail.com', 'profile_54_1771572638.png', 0),
(55, 2147483647, 'King Chester', 'king@example.com', 'king@example.com', 'profile_55_1771652941.jpg', 0),
(56, NULL, 'Chessss', 'ches@gmail.com', 'ches@gmail.com', '', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `log_date` (`log_date`);

--
-- Indexes for table `pinnedlocations`
--
ALTER TABLE `pinnedlocations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `pinnedlocations`
--
ALTER TABLE `pinnedlocations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD CONSTRAINT `attendance_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
