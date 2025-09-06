-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 06, 2025 at 08:26 PM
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
-- Database: `sams`
--

-- --------------------------------------------------------

--
-- Table structure for table `borrow_requests`
--

CREATE TABLE `borrow_requests` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `item_type` varchar(100) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `location` varchar(255) DEFAULT NULL,
  `borrower_name` varchar(255) DEFAULT NULL,
  `borrower_role` enum('student','faculty','admin','staff') DEFAULT NULL,
  `request_date` date NOT NULL,
  `return_date` date NOT NULL,
  `status` enum('Pending','Approved','Returned','Cancelled') DEFAULT 'Pending',
  `approved_by` varchar(255) DEFAULT NULL,
  `submitted_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `borrow_requests`
--

INSERT INTO `borrow_requests` (`id`, `item_id`, `item_name`, `item_type`, `quantity`, `location`, `borrower_name`, `borrower_role`, `request_date`, `return_date`, `status`, `approved_by`, `submitted_at`) VALUES
(16, 10001, 'Monobloc Chairs (A)', 'Furniture', 100, 'Room 201', 'Lebron James', 'student', '2025-09-13', '2025-09-19', 'Returned', 'Bronny James', '2025-09-06 13:07:35'),
(17, 10001, 'Monobloc Chairs (A)', 'Furniture', 50, 'Comlab 1', 'Lebron James', 'student', '2025-09-13', '2025-09-14', 'Returned', 'Bronny James', '2025-09-06 14:23:36'),
(18, 10001, 'Monobloc Chairs (A)', 'Furniture', 50, 'Room 201', 'Lebron James', 'student', '2025-09-13', '2025-09-14', 'Returned', 'Bronny James', '2025-09-06 14:24:20'),
(19, 20001, 'CPU (solo)', 'Electronics', 1, 'Comlab 1', 'Lebron James', 'student', '2025-09-13', '2025-09-14', 'Approved', 'Bronny James', '2025-09-06 15:59:58');

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `item_type` varchar(100) DEFAULT NULL,
  `quantity` int(11) DEFAULT 0,
  `reserved_count` int(11) DEFAULT 0,
  `damaged` int(11) DEFAULT 0,
  `maintenance` int(11) DEFAULT 0,
  `borrowed` int(11) DEFAULT 0,
  `location` varchar(255) DEFAULT NULL,
  `added_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`id`, `item_name`, `item_type`, `quantity`, `reserved_count`, `damaged`, `maintenance`, `borrowed`, `location`, `added_at`) VALUES
(10001, 'Monobloc Chairs (A)', 'Furniture', 500, 0, 150, 10, 0, 'TCC stockroom', '2025-09-04 18:41:00'),
(10002, 'Monobloc Chairs (B)', 'Furniture', 100, 0, 50, 50, 0, 'TCC Stockroom', '2025-09-04 18:42:56'),
(20001, 'CPU (solo)', 'Electronics', 10, 0, 2, 5, 1, 'TCC ComLab #1', '2025-09-04 18:49:23'),
(20002, 'Mouse (Solo)', 'Electronics', 20, 0, 10, 0, 0, 'TCC ComLab #1', '2025-09-04 18:50:17'),
(30001, 'Projector ', 'Electronics', 10, 0, 10, 0, 0, 'TCC Admin Office', '2025-09-04 18:51:14'),
(30002, 'Aircon (Split Type) (A)', 'Appliances', 1, 0, 0, 0, 0, 'TCC OTR', '2025-09-06 23:27:00');

-- --------------------------------------------------------

--
-- Table structure for table `return_requests`
--

CREATE TABLE `return_requests` (
  `id` int(11) NOT NULL,
  `borrow_request_id` int(11) NOT NULL,
  `return_date` datetime DEFAULT current_timestamp(),
  `condition_report` text DEFAULT NULL,
  `reviewed_by` varchar(100) DEFAULT NULL,
  `review_status` enum('Pending','Approved','Rejected','Flagged') DEFAULT 'Pending',
  `remarks` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_updated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `return_requests`
--

INSERT INTO `return_requests` (`id`, `borrow_request_id`, `return_date`, `condition_report`, `reviewed_by`, `review_status`, `remarks`, `created_at`, `updated_at`, `last_updated`) VALUES
(37, 16, '2025-09-06 13:07:54', NULL, NULL, 'Approved', NULL, '2025-09-06 13:07:54', '2025-09-06 14:23:01', '2025-09-06 14:23:01'),
(38, 17, '2025-09-06 14:23:49', NULL, NULL, 'Approved', NULL, '2025-09-06 14:23:49', '2025-09-06 14:23:55', '2025-09-06 14:23:55'),
(39, 18, '2025-09-06 14:24:30', NULL, NULL, 'Approved', NULL, '2025-09-06 14:24:30', '2025-09-06 14:24:40', '2025-09-06 14:24:40'),
(40, 19, '2025-09-06 16:02:00', NULL, NULL, 'Rejected', NULL, '2025-09-06 16:02:00', '2025-09-07 02:23:33', '2025-09-07 02:23:33');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','faculty','admin','staff') NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `full_name`, `password`, `role`, `created_at`, `updated_at`) VALUES
(1101, 'ADadm1', 'Steve Kerr', '12345', 'admin', '2025-09-04 18:46:11', '2025-09-06 18:00:11'),
(2201, 'TCCstud1', 'Lebron James', '12345', 'student', '2025-09-04 18:36:17', '2025-09-06 17:28:22'),
(2202, 'TCCstud2', 'Kevin Durant', '12345', 'student', '2025-09-04 18:44:35', '2025-09-06 17:28:22'),
(3301, 'FCprof1', 'Michael Jordan', '12345', 'faculty', '2025-09-04 18:45:25', '2025-09-06 17:28:22'),
(5501, 'STemp1', 'Bronny James', '12345', 'staff', '2025-09-04 18:46:54', '2025-09-06 17:28:22'),
(5507, 'TCCstud3', 'Bryce James', '12345', 'student', '2025-09-07 02:05:10', '2025-09-06 18:05:10'),
(5508, 'STemp2', 'Isiah Thomas', '12345', 'staff', '2025-09-07 02:17:41', '2025-09-06 18:17:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `return_requests`
--
ALTER TABLE `return_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `borrow_request_id` (`borrow_request_id`);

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
-- AUTO_INCREMENT for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30004;

--
-- AUTO_INCREMENT for table `return_requests`
--
ALTER TABLE `return_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5509;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  ADD CONSTRAINT `borrow_requests_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory` (`id`);

--
-- Constraints for table `return_requests`
--
ALTER TABLE `return_requests`
  ADD CONSTRAINT `return_requests_ibfk_1` FOREIGN KEY (`borrow_request_id`) REFERENCES `borrow_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
