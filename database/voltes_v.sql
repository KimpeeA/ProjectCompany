-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 28, 2026 at 04:30 AM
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
-- Database: `voltes_v`
--

-- --------------------------------------------------------

--
-- Table structure for table `accountability`
--

CREATE TABLE `accountability` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `employee_name` varchar(120) DEFAULT NULL,
  `department` varchar(80) DEFAULT NULL,
  `company` varchar(80) DEFAULT NULL,
  `asset_type` varchar(120) DEFAULT NULL,
  `request_date` varchar(30) DEFAULT NULL,
  `processed_date` varchar(30) DEFAULT NULL,
  `specs` text DEFAULT NULL,
  `serial_number` varchar(255) DEFAULT NULL,
  `control_number` varchar(255) DEFAULT NULL,
  `date_acquired` varchar(30) DEFAULT NULL,
  `date_issued` varchar(30) DEFAULT NULL,
  `brand` varchar(255) DEFAULT NULL,
  `model` varchar(255) DEFAULT NULL,
  `monitor` varchar(255) DEFAULT NULL,
  `mouse` varchar(255) DEFAULT NULL,
  `keyboard` varchar(255) DEFAULT NULL,
  `others` text DEFAULT NULL,
  `additional_info` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `accountability_forms`
--

CREATE TABLE `accountability_forms` (
  `id` int(10) UNSIGNED NOT NULL,
  `form_type` varchar(100) DEFAULT NULL,
  `employee_name` varchar(200) DEFAULT NULL,
  `department_project` varchar(200) DEFAULT NULL,
  `items` text DEFAULT NULL,
  `additional_info` text DEFAULT NULL,
  `note` text DEFAULT NULL,
  `employee_signature` varchar(200) DEFAULT NULL,
  `checked_by` varchar(200) DEFAULT NULL,
  `noted_by` varchar(200) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `company` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accountability_forms`
--

INSERT INTO `accountability_forms` (`id`, `form_type`, `employee_name`, `department_project`, `items`, `additional_info`, `note`, `employee_signature`, `checked_by`, `noted_by`, `created_at`, `company`) VALUES
(7, 'New Issue', 'John Doe', 'IT', '[{\"description\":\"IT-1785115613\",\"serial\":\"N\\/A\",\"asset_tag\":\"TAG-4C2A904B\",\"issued\":\"2026-07-01\",\"returned\":\"\",\"remarks\":\"GOOD CONDITION BRAND NEW | Status: Active | Status: Active | Status: Active\"}]', 'PC SET (KEYBOARD, MOUSE)', '', 'RICKY JAMES SLAVETZY', 'CHERRY BUNDALIAN', 'MARK JAVIER', '2026-07-17 08:01:48', 'CMI'),
(8, 'Transfer', 'John Doe', 'IT', '[{\"description\":\"IT-1785115613\",\"serial\":\"N\\/A\",\"asset_tag\":\"TAG-4C2A904B\",\"issued\":\"2026-01-07\",\"returned\":\"\",\"remarks\":\"GOOD | Status: Active | Status: Active | Status: Active\"}]', 'PC SET (MINI PC, KEYBOARD, MOUSE, MONITOR WITH MINOR ISSUE ON THE SCREEN', 'TRANSFER FROM HBP IE', 'CHERRY BUNDALIAN', 'CHERRY BUNDALIAN', 'MARK JAVIER', '2026-07-18 01:27:06', 'HBP');

-- --------------------------------------------------------

--
-- Table structure for table `assets`
--

CREATE TABLE `assets` (
  `id` int(10) UNSIGNED NOT NULL,
  `asset_id` varchar(100) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `model` varchar(150) DEFAULT NULL,
  `serial` varchar(150) DEFAULT NULL,
  `asset_tag` varchar(100) DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `purchase_cost` decimal(12,2) DEFAULT 0.00,
  `warranty_expiration` date DEFAULT NULL,
  `supplier` varchar(200) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `assigned_employee` varchar(200) DEFAULT 'Unassigned',
  `department` varchar(150) DEFAULT NULL,
  `location` varchar(150) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `mac_address` varchar(50) DEFAULT NULL,
  `os` varchar(150) DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `maintenance_due` date DEFAULT NULL,
  `last_seen` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `device_type` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assets`
--

INSERT INTO `assets` (`id`, `asset_id`, `category`, `type`, `brand`, `model`, `serial`, `asset_tag`, `purchase_date`, `purchase_cost`, `warranty_expiration`, `supplier`, `status`, `assigned_employee`, `department`, `location`, `ip_address`, `mac_address`, `os`, `specifications`, `notes`, `maintenance_due`, `last_seen`, `created_at`, `device_type`) VALUES
(210, 'MP0058', 'Desktop PC', 'Equipment', 'Unknown', 'MINI PC TECLAST', 'N/A', 'MP0058', '2026-01-07', 0.00, '2028-07-16', 'BCP', 'Active', 'CHERRY BUNDALIAN', 'IT DEPARTMENT', 'HQ', 'N/A', 'N/A', 'N/A', 'GOOD', 'PC SET (MINI PC, KEYBOARD, MOUSE, MONITOR WITH MINOR ISSUE ON THE SCREEN\nGOOD', '2026-10-14', '2026-07-18 03:52:51', '2026-07-16 07:13:24', ''),
(211, 'MELANIE VALDEZ', 'IT Equipment', 'Equipment', 'HBP', 'MELANIE VALDEZ', 'N/A', 'TAG-0FEF3960', '2026-07-16', 0.00, '2028-07-16', 'HBP', 'Active', 'Unassigned', 'ACCOUNTING', 'HQ', 'N/A', 'N/A', 'N/A', '12TH GEN INTEL(R) CORE(TM) I5-12400, 8GB RAM, 477GB ROM', 'EQUIPMENT CHECKLIST:\nMonitor: VIEWPLUS\nKeyboard: A4TECH\nMouse: A4TECH\nCompany Phone: ✓\nHeadset: ✗\nCamera: ✗\nUPS/AVR: ✗\nCPU Rack: ✗\nWiFi Dongle: ✓', '2026-10-14', '2026-07-16 09:53:00', '2026-07-16 07:53:50', ''),
(212, 'REMALYN GAJAS', 'IT Equipment', 'Equipment', 'HPC', 'REMALYN GAJAS', 'N/A', 'TAG-8E596532', '2026-07-16', 0.00, '2028-07-16', 'HPC', 'Active', 'Unassigned', 'ACCOUNTING', 'HQ', 'N/A', 'N/A', 'N/A', '12TH GEN INTEL(R) CORE(TM) I5-12400, 8GB RAM, 466GB ROM', 'EQUIPMENT CHECKLIST:\nMonitor: N-VISION\nKeyboard: A4TECH\nMouse: A4TECH\nCompany Phone: ✗\nHeadset: ✗\nCamera: ✗\nUPS/AVR: ✓\nCPU Rack: ✗\nWiFi Dongle: ✓', '2026-10-14', '2026-07-16 09:55:00', '2026-07-16 07:55:20', ''),
(213, 'CARMIE BELTRAN', 'IT Equipment', 'Equipment', 'HBP', 'CARMIE BELTRAN', 'N/A', 'TAG-750BF988', '2026-07-16', 0.00, '2028-07-16', 'HBP', 'Active', 'Unassigned', 'ACCOUNTING', 'HQ', 'N/A', 'N/A', 'N/A', 'AMD A8-7600 RADEON R7, 10 COMPUTE CORES 4C+6G', 'EQUIPMENT CHECKLIST:\nMonitor: N-VISION\nKeyboard: A4TECH\nMouse: A4TECH\nCompany Phone: ✓\nHeadset: ✗\nCamera: ✗\nUPS/AVR: ✗\nCPU Rack: ✗\nWiFi Dongle: ✓', '2026-10-14', '2026-07-16 09:56:00', '2026-07-16 07:56:10', ''),
(214, 'LESTER ACMA', 'IT Equipment', 'Equipment', 'BBAKE', 'LESTER ACMA', 'N/A', 'TAG-4D2D0BC1', '2026-07-16', 0.00, '2028-07-16', 'BBAKE', 'Active', 'Unassigned', 'ACCOUNTING', 'HQ', 'N/A', 'N/A', 'N/A', 'AMD A8-7650K RADEON R7, 10 COMPUTE CORES 4C+6G', 'EQUIPMENT CHECKLIST:\nMonitor: N-VISION\nKeyboard: XIAOMI\nMouse: A4TECH\nCompany Phone: ✗\nHeadset: ✗\nCamera: ✗\nUPS/AVR: ✗\nCPU Rack: ✗\nWiFi Dongle: ✓', '2026-10-14', '2026-07-16 09:57:00', '2026-07-16 07:57:51', ''),
(215, 'REY MOLINA', 'IT Equipment', 'Equipment', 'CMI', 'REY MOLINA', 'N/A', 'TAG-94E0C3F2', '2026-07-16', 0.00, '2028-07-16', 'CMI', 'Active', 'Unassigned', 'CONSULTANT', 'HQ', 'N/A', 'N/A', 'N/A', 'INTEL(R) CORE(TM) I5-10400 CPU @ 2.90GHZ, 8GB RAM, 578GB ROM', 'EQUIPMENT CHECKLIST:\nMonitor: N-VISION\nKeyboard: XIAOMI\nMouse: XIAOMI\nCompany Phone: ✗\nHeadset: ✓\nCamera: ✓\nUPS/AVR: ✗\nCPU Rack: ✓\nWiFi Dongle: ✓', '2026-10-14', '2026-07-16 10:01:00', '2026-07-16 08:01:17', ''),
(258, 'Princess Talosig', 'IT Equipment', 'Equipment', 'BCP', 'Princess Talosig', 'N/A', 'TAG-C7966C26', '2026-07-25', 0.00, '2028-07-25', 'BCP', 'Active', 'Unassigned', 'ACCOUNTING', 'HQ', 'N/A', 'N/A', 'N/A', '12TH GEN INTEL(R) CORE(TM) I5-12400, 8GB RAN, 466GB ROM', 'EQUIPMENT CHECKLIST:\nMonitor: N-VISION\nKeyboard: A4TECH\nMouse: A4TECH\nCompany Phone: ✗\nHeadset: ✗\nCamera: ✗\nUPS/AVR: ✓\nCPU Rack: ✗\nWiFi Dongle: ✓', '2026-10-23', '2026-07-25 10:59:39', '2026-07-25 08:59:39', ''),
(260, 'IT-1785115613', 'IT Equipment', 'Desktop', 'Gigabyte Technology Co., Ltd.', 'H610M K DDR4', 'N/A', 'TAG-4C2A904B', '2026-07-27', 0.00, '2028-07-27', 'CMI', 'Active', 'John Doe', 'IT', 'HQ', 'N/A', 'N/A', 'N/A', '12th Gen Intel(R) Core(TM) i5-12400 (2.50 GHz) 8GB RAM 475GB ROM', 'EQUIPMENT CHECKLIST:\nDevice Type: Desktop\nMonitor: N-VISION\nKeyboard: A4TECH\nMouse: A4TECH\nCompany Phone: ✗\nHeadset: ✗\nCamera: ✗\nUPS/AVR: ✓\nCPU Rack: ✗\nWiFi Dongle: ✗', '2026-10-25', '2026-07-27 03:26:53', '2026-07-27 01:26:53', '');

-- --------------------------------------------------------

--
-- Table structure for table `asset_return_forms`
--

CREATE TABLE `asset_return_forms` (
  `id` int(10) UNSIGNED NOT NULL,
  `company` varchar(100) DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `employee_name` varchar(200) DEFAULT NULL,
  `department_project` varchar(200) DEFAULT NULL,
  `asset_tag` varchar(100) DEFAULT NULL,
  `serial_number` varchar(150) DEFAULT NULL,
  `item_description` varchar(255) DEFAULT NULL,
  `model` varchar(150) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `asset_condition` varchar(100) DEFAULT NULL,
  `return_reason` text DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `returned_by` varchar(200) DEFAULT NULL,
  `received_by` varchar(200) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `asset_return_forms`
--

INSERT INTO `asset_return_forms` (`id`, `company`, `return_date`, `employee_name`, `department_project`, `asset_tag`, `serial_number`, `item_description`, `model`, `category`, `asset_condition`, `return_reason`, `remarks`, `returned_by`, `received_by`, `created_at`) VALUES
(2, 'CMI', '2026-07-17', 'EVANGELINE ANCHETA', 'PURCHASING DEPARTMENT', 'MP0030', '24538467407576', 'PRIME H510M-K R2.0', '/', 'PC SET', 'Good', 'TRANSFER', 'THE PC SET IS IN THE CAPITOL OFFICE', 'EVANGELINE ANCHETA', 'CHERRY BUNDALIAN', '2026-07-18 08:00:26');

-- --------------------------------------------------------

--
-- Table structure for table `asset_turnovers`
--

CREATE TABLE `asset_turnovers` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `scope` varchar(64) DEFAULT NULL,
  `recipient_name` varchar(255) DEFAULT NULL,
  `recipient_company` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `document_path` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL,
  `request_code` varchar(20) NOT NULL,
  `employee_name` varchar(120) NOT NULL,
  `department` varchar(80) NOT NULL,
  `company` varchar(80) NOT NULL,
  `asset_type` varchar(120) NOT NULL,
  `request_date` varchar(30) NOT NULL,
  `processed_date` varchar(30) DEFAULT NULL,
  `request_image` varchar(255) DEFAULT NULL,
  `boss_approval_image` varchar(255) DEFAULT NULL,
  `status` varchar(80) NOT NULL DEFAULT 'Waiting for request letter',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `accountability` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transmittal_slips`
--

CREATE TABLE `transmittal_slips` (
  `id` int(10) UNSIGNED NOT NULL,
  `company` varchar(100) DEFAULT NULL,
  `transmittal_no` varchar(100) DEFAULT NULL,
  `date_sent` date DEFAULT NULL,
  `from_office` varchar(200) DEFAULT NULL,
  `to_office` varchar(200) DEFAULT NULL,
  `department` varchar(150) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `purpose` text DEFAULT NULL,
  `items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`items`)),
  `remarks` text DEFAULT NULL,
  `prepared_by` varchar(200) DEFAULT NULL,
  `checked_by` varchar(200) DEFAULT NULL,
  `approved_by` varchar(200) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transmittal_slips`
--

INSERT INTO `transmittal_slips` (`id`, `company`, `transmittal_no`, `date_sent`, `from_office`, `to_office`, `department`, `subject`, `purpose`, `items`, `remarks`, `prepared_by`, `checked_by`, `approved_by`, `created_at`) VALUES
(1, 'CMI', '', '2026-07-18', 'PONCE', 'ARELLANO', 'IT', 'PC SET', 'TRANSFERRING THE PC SET TO ARELLANO', '[{\"description\":\"MONITOR\",\"quantity\":\"1\",\"remarks\":\"\"},{\"description\":\"KEYBOARD\",\"quantity\":\"1\",\"remarks\":\"\"},{\"description\":\"MOUSE\",\"quantity\":\"1\",\"remarks\":\"\"},{\"description\":\"AVR\",\"quantity\":\"1\",\"remarks\":\"\"}]', '', 'RICKY JAMES SLAVETZKY', 'MARK JAVIER', 'RHEDAN MARAVILLAS', '2026-07-18 03:27:20'),
(2, 'CMI', 'TS-00001', '2026-07-20', 'PONCE', 'ARELLANO', NULL, 'ASUS LAPTOP', 'TRANSFER TO ARELLANO FOR DIAGNOSE THE LAPTOP', '[{\"description\":\"ASUS LAPTOP\",\"quantity\":\"1\",\"remarks\":\"\"}]', '', 'CHERRY BUNDALIAN', 'MARK JAVIER', 'RHEDAN MARAVILLAS', '2026-07-20 00:55:02'),
(3, 'HBP', 'TS-00002', '2026-07-21', 'PONCE', 'VIC', NULL, 'PSU AND POWER CORD', 'FOR PC OF THE INVENTORY SUPERVISOR', '[{\"description\":\"PSU\",\"quantity\":\"1\",\"remarks\":\"BRAND NEW (WITH PLASTIC WRAP)\"},{\"description\":\"POWER CORD\",\"quantity\":\"1\",\"remarks\":\"WORKING\"}]', '', 'RICKY JAMES SLAVETZKY', 'MARK JAVIER', 'AMOR WARREN', '2026-07-21 06:41:22'),
(4, 'CMI', 'TS-00003', '2026-07-23', 'PONCE', 'ARELLANO', NULL, 'GOING TO AYALA OFFICE (MAAM ANA LIZA)', 'DOCUMENTS', '[{\"description\":\"DOCUMENTS\",\"quantity\":\"1\",\"remarks\":\"\"}]', '', 'RICKY JAMES SLAVETZKY', 'CHERRY BUNDALIAN', 'STEVE PEREZ', '2026-07-23 02:25:03');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(80) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'itadmin', 'itadmin@company.com', '$2y$10$N9qo8uLOickgx2ZMRZoMye/7zAHRfJiDRCvJT4RjHQcMPOGFPMhBi', 'admin', '2026-07-10 04:55:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accountability`
--
ALTER TABLE `accountability`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `accountability_forms`
--
ALTER TABLE `accountability_forms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `asset_return_forms`
--
ALTER TABLE `asset_return_forms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `asset_turnovers`
--
ALTER TABLE `asset_turnovers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_code` (`request_code`),
  ADD KEY `idx_created_by` (`created_by`),
  ADD KEY `idx_request_date` (`request_date`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `transmittal_slips`
--
ALTER TABLE `transmittal_slips`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accountability`
--
ALTER TABLE `accountability`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `accountability_forms`
--
ALTER TABLE `accountability_forms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `assets`
--
ALTER TABLE `assets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=261;

--
-- AUTO_INCREMENT for table `asset_return_forms`
--
ALTER TABLE `asset_return_forms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `asset_turnovers`
--
ALTER TABLE `asset_turnovers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- AUTO_INCREMENT for table `transmittal_slips`
--
ALTER TABLE `transmittal_slips`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `accountability`
--
ALTER TABLE `accountability`
  ADD CONSTRAINT `fk_accountability_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- Default Super IT account (runs only if it does not exist yet).
-- Replace PASTE_HASH_HERE with a bcrypt hash made by:
--   php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_BCRYPT);"
INSERT INTO `users` (`username`, `email`, `password_hash`, `role`, `active`, `must_change_password`)
SELECT 'Super_IT', 'superit@company.com', 'PASTE_HASH_HERE', 'super_it', 1, 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE LOWER(`username`) = 'super_it');
