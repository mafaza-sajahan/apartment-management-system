-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 19, 2026 at 12:30 PM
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
-- Database: `apartment_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `role` enum('admin','resident') DEFAULT 'admin',
  `action` text DEFAULT NULL,
  `module` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_log`
--

INSERT INTO `activity_log` (`id`, `user_id`, `user_name`, `role`, `action`, `module`, `created_at`) VALUES
(3, 2, 'Admin', 'admin', 'Added rent record · Amount: Rs.25000', 'Rents', '2026-06-29 08:37:16'),
(4, 2, 'Admin', 'admin', 'Added rent record · Amount: Rs.25000', 'Rents', '2026-06-29 08:48:29'),
(5, 2, 'Admin', 'admin', 'Updated rent record ID: 2 · Status: paid', 'Rents', '2026-06-29 08:49:20'),
(6, 2, 'Admin', 'admin', 'Updated rent record ID: 2 · Status: paid', 'Rents', '2026-06-30 11:04:33'),
(7, 2, 'Admin', 'admin', 'Updated rent record ID: 7 · Status: paid', 'Rents', '2026-06-30 11:05:02'),
(8, 2, 'Admin', 'admin', 'Updated rent record ID: 6 · Status: paid', 'Rents', '2026-06-30 11:05:19'),
(9, 2, 'Admin', 'admin', 'Updated profile information', 'Profile', '2026-06-30 11:37:31'),
(10, 2, 'Admin', 'admin', 'Deleted resident ID: 5', 'Residents', '2026-07-02 16:31:13'),
(11, 2, 'Admin', 'admin', 'Deleted resident ID: 4', 'Residents', '2026-07-02 16:43:52'),
(12, 2, 'Admin', 'admin', 'Deleted resident ID: 3', 'Residents', '2026-07-02 16:44:01'),
(13, 2, 'Admin', 'admin', 'Deleted resident ID: 14', 'Residents', '2026-07-02 18:27:07'),
(14, 2, 'Admin', 'admin', 'Deleted resident ID: 15', 'Residents', '2026-07-02 18:27:12'),
(15, 2, 'Admin', 'admin', 'Deleted resident ID: 16', 'Residents', '2026-07-02 18:50:59'),
(16, 2, 'Admin', 'admin', 'Added rent record · Amount: Rs.25000', 'Rents', '2026-07-03 08:46:20'),
(17, 2, 'Admin', 'admin', 'Added water utility bill. Rs.1250', 'Utilities', '2026-07-03 08:46:52'),
(18, 2, 'Admin', 'admin', 'Added electricity utility bill. Rs.1450', 'Utilities', '2026-07-03 08:47:15'),
(19, 2, 'Admin', 'admin', 'Updated rent record ID: 8 · Status: paid', 'Rents', '2026-07-04 09:33:00'),
(20, 2, 'Admin', 'admin', 'Added rent record · Amount: Rs.25000', 'Rents', '2026-07-04 09:34:39'),
(21, 2, 'Admin', 'admin', 'Added rent record · Amount: Rs.15000', 'Rents', '2026-07-04 09:36:32'),
(22, 2, 'Admin', 'admin', 'Added rent record · Amount: Rs.25000', 'Rents', '2026-07-04 09:37:59'),
(23, 2, 'Admin', 'admin', 'Added rent record · Amount: Rs.15000', 'Rents', '2026-07-04 09:38:29'),
(24, 2, 'Admin', 'admin', 'Added rent record · Amount: Rs.15000', 'Rents', '2026-07-04 09:39:27'),
(25, 2, 'Admin', 'admin', 'Added rent record · Amount: Rs.25000', 'Rents', '2026-07-04 09:41:19'),
(26, 2, 'Admin', 'admin', 'Added water utility bill. Rs.1350', 'Utilities', '2026-07-04 09:42:55'),
(27, 2, 'Admin', 'admin', 'Added electricity utility bill. Rs.2380', 'Utilities', '2026-07-04 09:43:29'),
(28, 2, 'Admin', 'admin', 'Added water utility bill. Rs.2135', 'Utilities', '2026-07-04 09:44:12'),
(29, 2, 'Admin', 'admin', 'Added electricity utility bill. Rs.3212', 'Utilities', '2026-07-04 09:45:00'),
(30, 6, 'Inshaf', 'resident', 'Submitted complaint: noise disturbance', 'Complaints', '2026-07-07 13:20:41'),
(31, NULL, 'Inshaf', 'resident', 'Submitted complaint: Ceiling fan ot working', 'Complaints', '2026-07-07 14:18:15'),
(32, 6, 'Inshaf', 'resident', 'Submitted maintenance request: leaking pipe', 'Maintenance', '2026-07-07 14:25:11'),
(33, 2, 'Admin', 'admin', 'Assigned parking slot to resident', 'Parking', '2026-07-07 15:48:27'),
(34, 2, 'Admin', 'admin', 'Updated maintenance.Worker:justin.Status:pending', 'Maintenance', '2026-07-07 15:49:29'),
(35, 2, 'Admin', 'admin', 'Updated maintenance.Worker:justin.Status:pending', 'Maintenance', '2026-07-07 15:49:35'),
(36, 2, 'Admin', 'admin', 'Updated maintenance.Worker:justin.Status:in progress', 'Maintenance', '2026-07-07 15:54:08'),
(37, 2, 'Admin', 'admin', 'Posted announcement: Monthly Rent Reminder', 'Announcements', '2026-07-07 15:57:54'),
(38, 2, 'Admin', 'admin', 'Posted announcement: Monthly Rent Reminder', 'Announcements', '2026-07-07 16:00:38'),
(39, 6, 'Inshaf', 'resident', 'Sent EMERGENCY ALERT', 'Emergency', '2026-07-08 16:01:38'),
(40, 2, 'Admin', 'admin', 'Deactivated resident: Aleena', 'Residents', '2026-07-08 17:05:52'),
(41, 2, 'Admin', 'admin', 'Deactivated resident: Aleena', 'Residents', '2026-07-08 17:08:26'),
(42, 2, 'Admin', 'admin', 'Deactivated resident: Aleena', 'Residents', '2026-07-08 17:08:32'),
(43, 2, 'Admin', 'admin', 'Deactivated resident: Zeeshan', 'Residents', '2026-07-08 17:08:38'),
(44, 2, 'Admin', 'admin', 'Updated resident: Aleena', 'Residents', '2026-07-08 17:23:37'),
(45, 2, 'Admin', 'admin', 'Updated resident: Zeeshan', 'Residents', '2026-07-08 17:24:55'),
(46, 2, 'Admin', 'admin', 'Updated resident: Aleena', 'Residents', '2026-07-08 17:50:07'),
(47, 2, 'Admin', 'admin', 'Updated resident: Aleena', 'Residents', '2026-07-08 17:50:25'),
(48, 2, 'Admin', 'admin', 'Updated resident: Zeeshan', 'Residents', '2026-07-08 17:50:33'),
(49, 2, 'Admin', 'admin', 'Updated complaint ststus to: in progress', 'Complaints', '2026-07-09 05:51:18'),
(50, 2, 'Admin', 'admin', 'Updated complaint ststus to: completed', 'Complaints', '2026-07-09 05:51:24'),
(51, 2, 'Admin', 'admin', 'Updated profile information', 'Profile', '2026-07-09 10:55:07'),
(52, 6, 'Inshaf', 'resident', 'Updated profile information', 'Profile', '2026-07-09 16:44:05'),
(53, 6, 'Inshaf', 'resident', 'Updated profile information', 'Profile', '2026-07-09 16:44:13'),
(54, 6, 'Inshaf', 'resident', 'Changed account password', 'Profile', '2026-07-09 16:44:45'),
(55, 6, 'Inshaf', 'resident', 'Submitted complaint: noise disturbance', 'Complaints', '2026-07-09 19:29:21'),
(56, 6, 'Inshaf', 'resident', 'Submitted maintenance request: Broken door lock', 'Maintenance', '2026-07-09 19:30:27'),
(57, 2, 'Admin', 'admin', 'Acknowledged emergency alert ID: 7', 'Emergency', '2026-07-10 06:11:22'),
(58, 6, 'Inshaf', 'resident', 'Sent EMERGENCY ALERT', 'Emergency', '2026-07-10 06:15:03'),
(59, 2, 'Admin', 'admin', 'Added new resident: rikza (Unit assigned)', 'Residents', '2026-07-10 06:21:06'),
(60, 2, 'Admin', 'admin', 'Added rent record · Amount: Rs.25000', 'Rents', '2026-07-10 06:23:05'),
(61, 2, 'Admin', 'admin', 'Deleted rent record ID: 11', 'Rents', '2026-07-10 06:23:32'),
(62, 18, 'Mafaza', 'resident', 'Sent EMERGENCY ALERT', 'Emergency', '2026-07-12 19:20:34'),
(63, 2, 'Admin', 'admin', 'Deactivated resident: Aleena', 'Residents', '2026-07-16 17:22:55'),
(64, 2, 'Admin', 'admin', 'Deactivated resident: Zeeshan', 'Residents', '2026-07-16 17:23:26'),
(65, 6, 'Inshaf', 'resident', 'Paid utility bill ID: 2 using Online', 'Utility Bills', '2026-07-16 19:35:11'),
(66, 2, 'Admin', 'admin', 'Deleted announcement ID: 2', 'Announcements', '2026-07-17 17:57:27'),
(67, 2, 'Admin', 'admin', 'Deleted announcement ID: 1', 'Announcements', '2026-07-17 17:57:30'),
(68, 2, 'Admin', 'admin', 'Updated complaint status to: completed', 'Complaints', '2026-07-17 17:58:18'),
(69, 2, 'Admin', 'admin', 'Deactivated resident: Krishan', 'Residents', '2026-07-19 15:59:38'),
(70, 2, 'Admin', 'admin', 'Deactivated resident: Mafaza', 'Residents', '2026-07-19 15:59:54'),
(71, 2, 'Admin', 'admin', 'Deactivated resident: Savindu', 'Residents', '2026-07-19 16:00:04'),
(72, 2, 'Admin', 'admin', 'Deactivated resident: Sarah', 'Residents', '2026-07-19 16:00:10'),
(73, 2, 'Admin', 'admin', 'Deactivated resident: Mahdhi', 'Residents', '2026-07-19 16:00:15'),
(74, 2, 'Admin', 'admin', 'Deactivated resident: rikza', 'Residents', '2026-07-19 16:00:23'),
(75, 2, 'Admin', 'admin', 'Deactivated resident: rimza', 'Residents', '2026-07-19 16:00:29'),
(76, 2, 'Admin', 'admin', 'Deactivated resident: Rizna', 'Residents', '2026-07-19 16:00:35'),
(77, 6, 'Inshaf', 'resident', 'Sent EMERGENCY ALERT', 'Emergency', '2026-07-21 08:29:34'),
(78, 2, 'Admin', 'admin', 'Approved rent payment #16', 'Rent', '2026-07-21 12:53:21'),
(79, 2, 'Admin', 'admin', 'Added water utility bill · Rs.1550', 'Utilities', '2026-07-21 12:58:49'),
(80, 2, 'Admin', 'admin', 'Added electricity utility bill · Rs.2350', 'Utilities', '2026-07-21 12:59:05'),
(81, 20, 'zidan', 'resident', 'Paid utility bill ID: 8 using Online', 'Utility Bills', '2026-07-21 15:03:00'),
(82, 20, 'zidan', 'resident', 'Paid utility bill ID: 7 using Cash', 'Utility Bills', '2026-07-21 15:35:55'),
(83, 20, 'zidan', 'resident', 'Paid utility bill ID: 7 using Cash', 'Utility Bills', '2026-07-21 15:36:30'),
(84, 2, 'Admin', 'admin', 'Confirmed utility bill cash payment. Bill ID: 7', 'Utility Bills', '2026-07-21 15:37:32'),
(85, 2, 'Admin', 'admin', 'Unassigned parking slot: P1', 'Parking', '2026-07-22 18:43:30'),
(86, 6, 'Inshaf', 'resident', 'Requested a parking slot', 'Parking', '2026-07-22 18:44:56'),
(87, 2, 'Admin', 'admin', 'Approved parking request and assigned a slot', 'Parking', '2026-07-22 18:46:40'),
(88, 2, 'Admin', 'admin', 'Deactivated resident: zidan', 'Residents', '2026-07-22 18:56:08'),
(89, 2, 'Admin', 'admin', 'Added new unit: 09', 'Units', '2026-07-23 14:43:18'),
(90, 2, 'Admin', 'admin', 'Updated resident: Aleena', 'Residents', '2026-08-19 10:17:54'),
(91, 2, 'Admin', 'admin', 'Updated resident: hana', 'Residents', '2026-08-19 10:18:19'),
(92, 2, 'Admin', 'admin', 'Updated resident: ayna', 'Residents', '2026-08-19 10:18:57'),
(93, 2, 'Admin', 'admin', 'Assigned parking slot to resident', 'Parking', '2026-08-19 10:19:46');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `priority` enum('normal','important','urgent') DEFAULT 'normal',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `duration_months` tinyint(4) NOT NULL,
  `preferred_start_date` date NOT NULL,
  `monthly_rent` decimal(10,2) NOT NULL,
  `advance_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','awaiting_advance','confirmed','rejected','cancelled','expired') NOT NULL DEFAULT 'pending',
  `resident_note` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `payment_deadline` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `resident_id`, `unit_id`, `duration_months`, `preferred_start_date`, `monthly_rent`, `advance_amount`, `status`, `resident_note`, `rejection_reason`, `approved_by`, `approved_at`, `payment_deadline`, `created_at`, `updated_at`) VALUES
(1, 18, 11, 3, '2026-07-12', 25000.00, 12500.00, 'rejected', NULL, 'This unit is no longer available because another booking request was approved.', NULL, NULL, NULL, '2026-07-10 16:45:48', '2026-07-16 07:59:20'),
(2, 6, 11, 6, '2026-07-17', 25000.00, 12500.00, 'confirmed', NULL, NULL, 2, '2026-07-16 13:29:20', '2026-07-17 13:29:20', '2026-07-16 07:54:09', '2026-07-16 08:57:21'),
(3, 19, 3, 3, '2026-07-18', 15000.00, 7500.00, 'rejected', NULL, 'This unit is no longer available because another booking request was approved.', NULL, NULL, NULL, '2026-07-16 21:00:36', '2026-07-21 11:03:15'),
(4, 20, 3, 3, '2026-07-21', 15000.00, 7500.00, 'confirmed', NULL, NULL, 2, '2026-07-21 16:33:15', '2026-07-22 16:33:15', '2026-07-21 11:02:19', '2026-07-21 11:05:35'),
(5, 21, 4, 6, '2026-07-25', 25000.00, 12500.00, 'confirmed', NULL, NULL, 2, '2026-07-23 22:17:43', '2026-07-24 22:17:43', '2026-07-23 16:33:32', '2026-07-23 16:54:50');

-- --------------------------------------------------------

--
-- Table structure for table `emergency_alerts`
--

CREATE TABLE `emergency_alerts` (
  `id` int(11) NOT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `message` varchar(255) DEFAULT NULL,
  `status` enum('new','acknowledged') DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `emergency_alerts`
--

INSERT INTO `emergency_alerts` (`id`, `resident_id`, `message`, `status`, `created_at`) VALUES
(5, 6, 'EMERGENCY from Inshaf - Unit 01', 'new', '2026-07-03 09:10:33'),
(6, 6, 'EMERGENCY from Inshaf - Unit 01', 'new', '2026-07-07 13:34:18'),
(7, 6, '🚨 EMERGENCY from Inshaf - Unit 01', 'acknowledged', '2026-07-08 16:01:38'),
(8, 6, '🚨 EMERGENCY from Inshaf - Unit 01', 'new', '2026-07-10 06:15:03'),
(9, 18, '🚨 EMERGENCY from Mafaza - Unit Not Assigned', 'new', '2026-07-12 19:20:34'),
(10, 6, '🚨 EMERGENCY from Inshaf - Unit 01', 'new', '2026-07-21 08:29:34');

-- --------------------------------------------------------

--
-- Table structure for table `leases`
--

CREATE TABLE `leases` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `duration_months` tinyint(4) NOT NULL,
  `agreed_monthly_rent` decimal(10,2) NOT NULL,
  `status` enum('upcoming','active','completed','expired','terminated') NOT NULL DEFAULT 'upcoming',
  `activated_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `leases`
--

INSERT INTO `leases` (`id`, `booking_id`, `resident_id`, `unit_id`, `start_date`, `end_date`, `duration_months`, `agreed_monthly_rent`, `status`, `activated_at`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 2, 6, 11, '2026-07-17', '2027-01-16', 6, 25000.00, 'active', NULL, NULL, '2026-07-16 08:57:21', '2026-07-18 16:17:31'),
(2, 4, 20, 3, '2026-07-21', '2026-10-20', 3, 15000.00, 'active', '2026-07-21 16:35:35', '2026-07-21 19:38:01', '2026-07-21 11:05:35', '2026-07-21 15:02:06'),
(3, 5, 21, 4, '2026-07-25', '2027-01-24', 6, 25000.00, 'upcoming', NULL, NULL, '2026-07-23 16:54:50', '2026-07-23 16:54:50');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `type` enum('booking','advance','lease','rent','bill','payment','complaint','maintenance','announcement','system') NOT NULL DEFAULT 'system',
  `is_read` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `type`, `is_read`, `created_at`) VALUES
(10, 6, 'Your booking request has been submitted successfully and is waiting for admin review.', 'booking', 0, '2026-07-16 07:54:09'),
(11, 6, 'Your booking request for Unit 10 has been approved. Please complete the 50% advance payment within 24 hours before 17 Jul 2026, 01:29 PM.', 'advance', 0, '2026-07-16 07:59:20'),
(12, 18, 'Your booking request for Unit 10 could not be approved because the unit has been reserved for another approved booking.', 'booking', 0, '2026-07-16 07:59:20'),
(13, 6, 'Your advance payment for Unit 10 was successful. Your booking is confirmed and your lease will start on 16 Jan 2027.', 'payment', 0, '2026-07-16 08:57:21'),
(14, 6, 'Electricity bill payment successful.', '', 0, '2026-07-16 19:35:11'),
(15, 19, 'Your booking request has been submitted successfully and is waiting for admin review.', 'booking', 0, '2026-07-16 21:00:36'),
(16, 6, 'Cash payment request submitted.', 'payment', 0, '2026-07-17 15:22:13'),
(17, 2, 'New cash rent payment request submitted by resident.', 'payment', 0, '2026-07-17 15:22:13'),
(18, 6, 'Cash payment request submitted.', 'payment', 0, '2026-07-17 15:23:09'),
(19, 2, 'New cash rent payment request submitted by resident.', 'payment', 0, '2026-07-17 15:23:09'),
(20, 6, 'Cash payment request submitted.', 'payment', 0, '2026-07-17 15:27:53'),
(21, 2, 'New cash rent payment request submitted by resident.', 'payment', 0, '2026-07-17 15:27:53'),
(22, 6, 'Monthly rent payment successful.', 'payment', 0, '2026-07-17 15:28:48'),
(23, 6, 'Cash payment request submitted.', 'payment', 0, '2026-07-17 16:11:40'),
(24, 2, 'New cash rent payment request submitted by resident.', 'payment', 0, '2026-07-17 16:11:40'),
(25, 6, 'Cash payment request submitted.', 'payment', 0, '2026-07-17 16:12:20'),
(26, 2, 'New cash rent payment request submitted by resident.', 'payment', 0, '2026-07-17 16:12:20'),
(27, 6, 'Cash payment request submitted. Please wait for admin approval.', 'payment', 0, '2026-07-17 17:02:56'),
(28, 2, 'New cash rent payment request submitted by resident.', 'payment', 0, '2026-07-17 17:02:56'),
(29, 6, 'Cash payment request submitted. Please wait for admin approval.', 'payment', 0, '2026-07-18 07:46:24'),
(30, 2, 'New cash rent payment request submitted by resident.', 'payment', 0, '2026-07-18 07:46:24'),
(31, 6, 'Monthly rent payment successful.', 'payment', 0, '2026-07-18 09:24:00'),
(32, 6, 'Cash payment request submitted. Please wait for admin approval.', 'payment', 0, '2026-07-18 10:14:24'),
(33, 2, 'New cash rent payment request submitted by resident.', 'payment', 0, '2026-07-18 10:14:24'),
(34, 6, 'Monthly rent payment successful.', 'payment', 0, '2026-07-18 13:44:59'),
(35, 20, 'Your booking request has been submitted successfully and is waiting for admin review.', 'booking', 1, '2026-07-21 11:02:19'),
(36, 20, 'Your booking request for Unit 02 has been approved. Please complete the 50% advance payment within 24 hours before 22 Jul 2026, 04:33 PM.', 'advance', 1, '2026-07-21 11:03:15'),
(37, 19, 'Your booking request for Unit 02 could not be approved because the unit has been reserved for another approved booking.', 'booking', 0, '2026-07-21 11:03:15'),
(38, 20, 'Your advance payment for Unit 02 was successful. Your booking is confirmed and your lease is now active.', 'payment', 1, '2026-07-21 11:05:35'),
(39, 20, 'Monthly rent payment successful.', 'payment', 0, '2026-07-21 12:39:28'),
(40, 20, 'Cash payment request submitted. Please wait for admin approval.', 'payment', 0, '2026-07-21 12:40:01'),
(41, 2, 'New cash rent payment request submitted by resident.', 'payment', 0, '2026-07-21 12:40:01'),
(42, 20, 'Your lease has been completed successfully. Thank you for choosing Apartment Hub.', 'lease', 0, '2026-07-21 14:08:01'),
(43, 20, 'Electricity bill payment successful.', '', 0, '2026-07-21 15:03:00'),
(44, 20, 'Water bill cash payment request submitted.', '', 0, '2026-07-21 15:35:55'),
(45, 20, 'Water bill cash payment request submitted.', '', 0, '2026-07-21 15:36:30'),
(46, 20, 'Your Water bill payment for Unit 02 has been confirmed successfully.', '', 0, '2026-07-21 15:37:32'),
(47, 2, 'New parking slot request submitted by Inshaf.', 'system', 0, '2026-07-22 18:44:56'),
(48, 6, 'Your parking slot request has been approved.', 'system', 0, '2026-07-22 18:46:40'),
(49, 21, 'Your booking request has been submitted successfully and is waiting for admin review.', 'booking', 0, '2026-07-23 16:33:32'),
(50, 21, 'Your booking request for Unit 03 has been approved. Please complete the 50% advance payment within 24 hours before 24 Jul 2026, 10:17 PM.', 'advance', 0, '2026-07-23 16:47:44'),
(51, 21, 'Your advance payment for Unit 03 was successful. Your booking is confirmed and your lease will start on 25 Jan 2027.', 'payment', 0, '2026-07-23 16:54:50'),
(52, 21, 'Monthly rent payment successful.', 'payment', 0, '2026-07-23 18:21:57'),
(53, 21, 'Monthly rent payment successful.', 'payment', 0, '2026-07-24 09:07:12');

-- --------------------------------------------------------

--
-- Table structure for table `parking`
--

CREATE TABLE `parking` (
  `id` int(11) NOT NULL,
  `slot_number` varchar(20) NOT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `status` enum('available','assigned') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parking`
--

INSERT INTO `parking` (`id`, `slot_number`, `resident_id`, `status`) VALUES
(1, 'P1', 6, 'assigned'),
(2, 'P2', NULL, 'available'),
(3, 'P3', NULL, 'available'),
(4, 'P4', 21, 'assigned'),
(5, 'P5', NULL, 'available'),
(6, 'P6', NULL, 'available'),
(7, 'P7', NULL, 'available'),
(8, 'P8', NULL, 'available'),
(9, 'P9', NULL, 'available'),
(10, 'P10', NULL, 'available');

-- --------------------------------------------------------

--
-- Table structure for table `parking_requests`
--

CREATE TABLE `parking_requests` (
  `id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `assigned_slot_id` int(11) DEFAULT NULL,
  `admin_reply` varchar(255) DEFAULT NULL,
  `handled_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `handled_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parking_requests`
--

INSERT INTO `parking_requests` (`id`, `resident_id`, `unit_id`, `note`, `status`, `assigned_slot_id`, `admin_reply`, `handled_by`, `created_at`, `handled_at`) VALUES
(1, 6, 2, '', 'approved', 1, NULL, 2, '2026-07-22 18:44:56', '2026-07-22 18:46:40');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `payment_type` enum('advance','rent','utility') NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `rent_id` int(11) DEFAULT NULL,
  `utility_bill_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('online','cash') NOT NULL,
  `status` enum('pending','awaiting_cash_confirmation','confirmed','failed','cancelled') NOT NULL DEFAULT 'pending',
  `transaction_reference` varchar(100) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `confirmed_by` int(11) DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `resident_id`, `payment_type`, `booking_id`, `rent_id`, `utility_bill_id`, `amount`, `payment_method`, `status`, `transaction_reference`, `paid_at`, `confirmed_by`, `confirmed_at`, `created_at`, `updated_at`) VALUES
(1, 6, 'advance', 2, NULL, NULL, 12500.00, 'online', 'confirmed', 'ADV-20260716142721-3D8D0D8E', '2026-07-16 14:27:21', NULL, '2026-07-16 14:27:21', '2026-07-16 08:57:21', '2026-07-16 08:57:21'),
(2, 6, 'utility', NULL, NULL, 2, 1450.00, 'online', 'confirmed', 'UTL6A59326FCB22A', '2026-07-17 01:05:11', NULL, NULL, '2026-07-16 19:35:11', '2026-07-16 19:35:11'),
(3, 6, 'rent', NULL, 21, NULL, 25000.00, 'cash', 'awaiting_cash_confirmation', 'RNT6A5A48A555F0C', '2026-07-17 20:52:13', NULL, NULL, '2026-07-17 15:22:13', '2026-07-17 15:22:13'),
(4, 6, 'rent', NULL, 21, NULL, 25000.00, 'cash', 'awaiting_cash_confirmation', 'RNT6A5A48DD4BFB0', '2026-07-17 20:53:09', NULL, NULL, '2026-07-17 15:23:09', '2026-07-17 15:23:09'),
(5, 6, 'rent', NULL, 21, NULL, 25000.00, 'cash', 'awaiting_cash_confirmation', 'RNT6A5A49F91B6DC', '2026-07-17 20:57:53', NULL, NULL, '2026-07-17 15:27:53', '2026-07-17 15:27:53'),
(6, 6, 'rent', NULL, 21, NULL, 25000.00, 'online', 'confirmed', 'RNT6A5A4A308AD3C', '2026-07-17 20:58:48', NULL, NULL, '2026-07-17 15:28:48', '2026-07-17 15:28:48'),
(7, 6, 'rent', NULL, 20, NULL, 25000.00, 'cash', 'awaiting_cash_confirmation', 'RNT6A5A543C5E7B9', '2026-07-17 21:41:40', NULL, NULL, '2026-07-17 16:11:40', '2026-07-17 16:11:40'),
(8, 6, 'rent', NULL, 20, NULL, 25000.00, 'cash', 'awaiting_cash_confirmation', 'RNT6A5A546433F11', '2026-07-17 21:42:20', NULL, NULL, '2026-07-17 16:12:20', '2026-07-17 16:12:20'),
(9, 6, 'rent', NULL, 20, NULL, 25000.00, 'cash', 'awaiting_cash_confirmation', 'RNT6A5A60409B1AB', '2026-07-17 22:32:56', NULL, NULL, '2026-07-17 17:02:56', '2026-07-17 17:02:56'),
(10, 6, 'rent', NULL, 19, NULL, 25000.00, 'cash', 'awaiting_cash_confirmation', 'RNT6A5B2F505778F', '2026-07-18 13:16:24', NULL, NULL, '2026-07-18 07:46:24', '2026-07-18 07:46:24'),
(11, 6, 'rent', NULL, 18, NULL, 25000.00, 'online', 'confirmed', 'RNT6A5B46306BACA', '2026-07-18 14:54:00', NULL, NULL, '2026-07-18 09:24:00', '2026-07-18 09:24:00'),
(12, 6, 'rent', NULL, 17, NULL, 25000.00, 'cash', 'awaiting_cash_confirmation', 'RNT6A5B5200206DA', '2026-07-18 15:44:24', NULL, NULL, '2026-07-18 10:14:24', '2026-07-18 10:14:24'),
(13, 6, 'rent', NULL, 16, NULL, 25000.00, 'online', 'confirmed', 'RNT6A5B835B350E1', '2026-07-18 19:14:59', NULL, NULL, '2026-07-18 13:44:59', '2026-07-18 13:44:59'),
(14, 20, 'advance', 4, NULL, NULL, 7500.00, 'online', 'confirmed', 'ADV-20260721163535-7129DC16', '2026-07-21 16:35:35', NULL, '2026-07-21 16:35:35', '2026-07-21 11:05:35', '2026-07-21 11:05:35'),
(15, 20, 'rent', NULL, 22, NULL, 15000.00, 'online', 'confirmed', 'RNT6A5F6880BB729', '2026-07-21 18:09:28', NULL, NULL, '2026-07-21 12:39:28', '2026-07-21 12:39:28'),
(16, 20, 'rent', NULL, 23, NULL, 15000.00, 'cash', 'confirmed', 'RNT6A5F68A1BECBC', '2026-07-21 18:10:01', 2, '2026-07-21 18:23:21', '2026-07-21 12:40:01', '2026-07-21 12:53:21'),
(17, 20, 'utility', NULL, NULL, 8, 2350.00, 'online', 'confirmed', 'UTL6A5F8A243BF3F', '2026-07-21 20:33:00', NULL, NULL, '2026-07-21 15:03:00', '2026-07-21 15:03:00'),
(18, 20, 'utility', NULL, NULL, 7, 1550.00, 'cash', '', 'UTL6A5F91DBBC19D', '2026-07-21 21:07:32', NULL, NULL, '2026-07-21 15:35:55', '2026-07-21 15:37:32'),
(19, 20, 'utility', NULL, NULL, 7, 1550.00, 'cash', 'awaiting_cash_confirmation', 'UTL6A5F91FE55347', '2026-07-21 21:06:30', NULL, NULL, '2026-07-21 15:36:30', '2026-07-21 15:36:30'),
(20, 21, 'advance', 5, NULL, NULL, 12500.00, 'online', 'confirmed', 'ADV-20260723222450-22DBC193', '2026-07-23 22:24:50', NULL, '2026-07-23 22:24:50', '2026-07-23 16:54:50', '2026-07-23 16:54:50'),
(21, 21, 'rent', NULL, 25, NULL, 25000.00, 'online', 'confirmed', 'RNT6A625BC570D5F', '2026-07-23 23:51:57', NULL, NULL, '2026-07-23 18:21:57', '2026-07-23 18:21:57'),
(22, 21, 'rent', NULL, 26, NULL, 25000.00, 'online', 'confirmed', 'RNT6A632B40C11B4', '2026-07-24 14:37:12', NULL, NULL, '2026-07-24 09:07:12', '2026-07-24 09:07:12');

-- --------------------------------------------------------

--
-- Table structure for table `receipts`
--

CREATE TABLE `receipts` (
  `id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `receipt_number` varchar(50) NOT NULL,
  `issued_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `receipts`
--

INSERT INTO `receipts` (`id`, `payment_id`, `receipt_number`, `issued_at`) VALUES
(1, 1, 'RCP-20260716-000001-73E7', '2026-07-16 08:57:21'),
(2, 2, 'UTR-20260717010511-2', '2026-07-16 19:35:11'),
(3, 6, 'RCP-20260717-6', '2026-07-17 15:28:48'),
(4, 11, 'RCP-20260718-11', '2026-07-18 09:24:00'),
(5, 13, 'RCP-20260718-13', '2026-07-18 13:44:59'),
(6, 14, 'RCP-20260721-000014-B509', '2026-07-21 11:05:35'),
(7, 15, 'RCP-20260721-15', '2026-07-21 12:39:28'),
(8, 17, 'UTR-20260721203300-17', '2026-07-21 15:03:00'),
(9, 18, 'UTR-20260721210732-7', '2026-07-21 15:37:32'),
(10, 20, 'RCP-20260723-000020-2333', '2026-07-23 16:54:50'),
(11, 21, 'RCP-20260723-21', '2026-07-23 18:21:57'),
(12, 22, 'RCP-20260724-22', '2026-07-24 09:07:12');

-- --------------------------------------------------------

--
-- Table structure for table `rents`
--

CREATE TABLE `rents` (
  `id` int(11) NOT NULL,
  `lease_id` int(11) DEFAULT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `billing_month` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `paid_date` date DEFAULT NULL,
  `status` enum('pending','paid','overdue') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rents`
--

INSERT INTO `rents` (`id`, `lease_id`, `resident_id`, `unit_id`, `amount`, `billing_month`, `due_date`, `paid_date`, `status`) VALUES
(8, NULL, 6, 2, 25000.00, '2026-06-01', '2026-06-30', NULL, 'overdue'),
(16, 1, 6, 11, 25000.00, '2026-07-01', '2026-07-30', '2026-07-18', 'paid'),
(17, 1, 6, 11, 25000.00, '2026-08-01', '2026-08-30', NULL, 'pending'),
(18, 1, 6, 11, 25000.00, '2026-09-01', '2026-09-30', '2026-07-18', 'paid'),
(19, 1, 6, 11, 25000.00, '2026-10-01', '2026-10-30', NULL, 'pending'),
(20, 1, 6, 11, 25000.00, '2026-11-01', '2026-11-30', NULL, 'pending'),
(21, 1, 6, 11, 25000.00, '2026-12-01', '2026-12-30', '2026-07-17', 'paid'),
(22, 2, 20, 3, 15000.00, '2026-07-01', '2026-07-30', '2026-07-21', 'paid'),
(23, 2, 20, 3, 15000.00, '2026-08-01', '2026-08-30', '2026-07-21', 'paid'),
(24, 2, 20, 3, 15000.00, '2026-09-01', '2026-09-30', NULL, ''),
(25, 3, 21, 4, 25000.00, '2026-07-01', '2026-07-30', '2026-07-23', 'paid'),
(26, 3, 21, 4, 25000.00, '2026-08-01', '2026-08-30', '2026-07-24', 'paid'),
(27, 3, 21, 4, 25000.00, '2026-09-01', '2026-09-30', NULL, 'pending'),
(28, 3, 21, 4, 25000.00, '2026-10-01', '2026-10-30', NULL, 'pending'),
(29, 3, 21, 4, 25000.00, '2026-11-01', '2026-11-30', NULL, 'pending'),
(30, 3, 21, 4, 25000.00, '2026-12-01', '2026-12-30', NULL, 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `type` enum('complaint','maintenance') NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `priority` enum('Low','Medium','High') DEFAULT 'Medium',
  `title` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','in progress','completed') DEFAULT 'pending',
  `admin_reply` text DEFAULT NULL,
  `assigned_worker` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `requests`
--

INSERT INTO `requests` (`id`, `resident_id`, `unit_id`, `type`, `category`, `priority`, `title`, `description`, `status`, `admin_reply`, `assigned_worker`, `created_at`) VALUES
(9, 6, 2, 'maintenance', NULL, 'Medium', 'Blocked Drain', 'The kitchen sink drains very slowly and may be blocked\r\n', 'in progress', NULL, 'justin', '2026-07-07 13:45:04'),
(13, 6, 2, 'complaint', NULL, 'Medium', 'noise disturbance', 'loud music from a nearby unit during late night is causing disturbance.', 'completed', '', NULL, '2026-07-09 19:29:21'),
(14, 6, 2, 'maintenance', NULL, 'Medium', 'Broken door lock', 'the main door lock is difficult to open.', 'pending', NULL, NULL, '2026-07-09 19:30:27');

-- --------------------------------------------------------

--
-- Table structure for table `units`
--

CREATE TABLE `units` (
  `id` int(11) NOT NULL,
  `unit_number` varchar(20) NOT NULL,
  `bedrooms` int(11) DEFAULT NULL,
  `bathrooms` int(11) DEFAULT NULL,
  `rent_amount` decimal(10,2) DEFAULT NULL,
  `status` enum('available','reserved','occupied','maintenance') NOT NULL DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `units`
--

INSERT INTO `units` (`id`, `unit_number`, `bedrooms`, `bathrooms`, `rent_amount`, `status`) VALUES
(2, '01', 2, 1, 25000.00, 'occupied'),
(3, '02', 1, 1, 15000.00, 'available'),
(4, '03', 2, 1, 25000.00, 'reserved'),
(5, '04', 2, 1, 25000.00, 'occupied'),
(6, '05', 1, 1, 15000.00, 'available'),
(7, '06', 2, 1, 25000.00, 'available'),
(8, '07', 2, 1, 25000.00, 'occupied'),
(9, '08', 1, 1, 15000.00, 'occupied'),
(11, '10', 2, 1, 25000.00, 'available'),
(13, '09', 1, 2, 25000.00, '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `moving_date` date DEFAULT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `role` enum('admin','resident') DEFAULT 'resident',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `moving_date`, `unit_id`, `role`, `status`, `created_at`) VALUES
(2, 'Admin', 'admin@gmail.com', '$2y$10$hFbp1GLhbXJsairoa0ejh.eORfbRn21Vp/0Cc4CUIldwHNhvu9i.m', '0706083601', NULL, NULL, 'admin', 'active', '2026-06-13 14:27:35'),
(6, 'Inshaf', 'inshaf@gmail.com', '$2y$10$fTHPBJnXkfJLnmrMMddRVOIgS05FCS8MFRcaJ6LWKrvG8c.kLZSn2', '0770754845', '2026-01-13', 2, 'resident', 'active', '2026-07-02 16:23:44'),
(7, 'Sarah', 'sarah@gmail.com', '$2y$10$scZAxq40Cz5hjAQgQuzIS.74o9lHdkkI0purk0iaBSfI/g0EdIxC.', '0779196081', '2025-12-12', NULL, 'resident', 'inactive', '2026-07-02 16:27:44'),
(8, 'Savindu', 'savindu@gmail.com', '$2y$10$tKfOKstZ2VVsVwWnguhTOOe/o2Gl.qCpm4Lp35s2IFQFGvLNKsDZO', '0762553767', '2026-01-25', NULL, 'resident', 'inactive', '2026-07-02 16:29:33'),
(9, 'Rizna', 'rizna@gmail.com', '$2y$10$gcjjr8MOa5PsM4tbI7vyROttnnFQox5SgsF2FYvAyTpMY0EB485b6', '0758890494', '2025-10-15', NULL, 'resident', 'inactive', '2026-07-02 16:36:52'),
(10, 'Aleena', 'aleena@gmail.com', '$2y$10$.JBayOuD6RA7R5NAk1kJwO/uzWHQAIOy7pnLCWN6Bv.j5TvPSvDZ.', '0740082043', '2026-02-03', 9, 'resident', 'inactive', '2026-07-02 16:50:11'),
(11, 'ayna', 'krishan@gmail.com', '$2y$10$/KnBMtouwMapduP268a6WOoUHXx7AMxfWmUo3QsKK6pYzzQp2ap3K', '0776983979', '2025-11-27', 5, 'resident', 'inactive', '2026-07-02 16:53:42'),
(12, 'Mahdhi', 'mahdhi@gmail.com', '$2y$10$DG/Yql3FfL//vxcXDCicEuRqmrIczh1i8dzNC7hbMbX0BYHlySaqa', '0742193582', '2026-05-23', NULL, 'resident', 'inactive', '2026-07-02 16:54:57'),
(13, 'Zeeshan', 'zeeshan@gmail.com', '$2y$10$LUBsg5MBhEPC1F6ewjZDWeBJ8TDBBASIuxMhiCP7kgxKI6UoUfWWy', '0752545818', '2025-09-29', NULL, 'resident', 'inactive', '2026-07-02 17:00:26'),
(17, 'rikza', 'rikza@gmail.com', '$2y$10$qCR7i.xWtNiBFpPt.3JtJuGjM/mbsTfZ2aWWOoxkxFs8sQYASpZt2', '0779376520', '2026-07-05', NULL, 'resident', 'inactive', '2026-07-10 06:21:06'),
(18, 'Mafaza', 'mafaza@gmail.com', '$2y$10$RXz5hJfMZsziPUsRNX3Xlua6wkBREoGIyCrTz10yWhnXNWAp3PSHy', '0758890494', NULL, NULL, 'resident', 'inactive', '2026-07-10 16:17:38'),
(19, 'rimza', 'rimza@gmail.com', '$2y$10$w7NwzPgVwm/OXCnr2WRANuz9zNDlYmMmXy7ZVJOPaourQEAg/79nm', '0758890494', NULL, NULL, 'resident', 'inactive', '2026-07-16 20:56:10'),
(20, 'zidan', 'zidan@gmail.com', '$2y$10$pdhO2U30ceeAc6qUI2i8AuEB/jJV88gvDFPRV.0Y2FvirdCZ18L7y', '0742193582', NULL, NULL, 'resident', 'inactive', '2026-07-21 11:00:35'),
(21, 'hana', 'hana@gmail.com', '$2y$10$sAaum/6lwe..//C6CN94e.B6QfmjGZBIrzIYrkOAscUD0zE6KlAcK', '0752545818', '2026-08-12', 8, 'resident', 'active', '2026-07-23 16:32:24');

-- --------------------------------------------------------

--
-- Table structure for table `utility_bills`
--

CREATE TABLE `utility_bills` (
  `id` int(11) NOT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `type` enum('water','electricity') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `month` varchar(20) NOT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('pending','paid') DEFAULT 'pending',
  `paid_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `utility_bills`
--

INSERT INTO `utility_bills` (`id`, `unit_id`, `resident_id`, `type`, `amount`, `month`, `due_date`, `status`, `paid_date`, `created_at`) VALUES
(1, 2, 6, 'water', 1250.00, '2026-07', NULL, 'paid', '2026-07-01', '2026-07-03 08:46:52'),
(2, 8, 6, 'electricity', 1450.00, '2026-07', NULL, 'paid', '2026-07-17', '2026-07-03 08:47:15'),
(7, 3, 20, 'water', 1550.00, '2026-07', NULL, 'paid', '2026-07-21', '2026-07-21 12:58:48'),
(8, 3, 20, 'electricity', 2350.00, '2026-07', NULL, 'paid', '2026-07-21', '2026-07-21 12:59:05');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_booking_resident` (`resident_id`),
  ADD KEY `idx_booking_unit` (`unit_id`),
  ADD KEY `idx_booking_status` (`status`),
  ADD KEY `fk_booking_approved_by` (`approved_by`);

--
-- Indexes for table `emergency_alerts`
--
ALTER TABLE `emergency_alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `resident_id` (`resident_id`);

--
-- Indexes for table `leases`
--
ALTER TABLE `leases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_lease_booking` (`booking_id`),
  ADD KEY `idx_lease_resident` (`resident_id`),
  ADD KEY `idx_lease_unit` (`unit_id`),
  ADD KEY `idx_lease_status` (`status`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `parking`
--
ALTER TABLE `parking`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slot_number` (`slot_number`),
  ADD KEY `resident_id` (`resident_id`);

--
-- Indexes for table `parking_requests`
--
ALTER TABLE `parking_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pr_resident` (`resident_id`),
  ADD KEY `idx_pr_status` (`status`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payment_resident` (`resident_id`),
  ADD KEY `idx_payment_booking` (`booking_id`),
  ADD KEY `idx_payment_rent` (`rent_id`),
  ADD KEY `idx_payment_utility` (`utility_bill_id`),
  ADD KEY `idx_payment_status` (`status`),
  ADD KEY `idx_payment_type` (`payment_type`),
  ADD KEY `fk_payment_confirmed_by` (`confirmed_by`);

--
-- Indexes for table `receipts`
--
ALTER TABLE `receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_receipt_payment` (`payment_id`),
  ADD UNIQUE KEY `uq_receipt_number` (`receipt_number`);

--
-- Indexes for table `rents`
--
ALTER TABLE `rents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `resident_id` (`resident_id`),
  ADD KEY `unit_id` (`unit_id`),
  ADD KEY `idx_rents_lease` (`lease_id`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `resident_id` (`resident_id`),
  ADD KEY `unit_id` (`unit_id`);

--
-- Indexes for table `units`
--
ALTER TABLE `units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unit_number` (`unit_number`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `unit_id` (`unit_id`);

--
-- Indexes for table `utility_bills`
--
ALTER TABLE `utility_bills`
  ADD PRIMARY KEY (`id`),
  ADD KEY `unit_id` (`unit_id`),
  ADD KEY `resident_id` (`resident_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=94;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `emergency_alerts`
--
ALTER TABLE `emergency_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `leases`
--
ALTER TABLE `leases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `parking`
--
ALTER TABLE `parking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `parking_requests`
--
ALTER TABLE `parking_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `receipts`
--
ALTER TABLE `receipts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `rents`
--
ALTER TABLE `rents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `units`
--
ALTER TABLE `units`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `utility_bills`
--
ALTER TABLE `utility_bills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD CONSTRAINT `activity_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_booking_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_resident` FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `emergency_alerts`
--
ALTER TABLE `emergency_alerts`
  ADD CONSTRAINT `emergency_alerts_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leases`
--
ALTER TABLE `leases`
  ADD CONSTRAINT `fk_lease_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lease_resident` FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lease_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `parking`
--
ALTER TABLE `parking`
  ADD CONSTRAINT `parking_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payment_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payment_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payment_rent` FOREIGN KEY (`rent_id`) REFERENCES `rents` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payment_resident` FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payment_utility` FOREIGN KEY (`utility_bill_id`) REFERENCES `utility_bills` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `receipts`
--
ALTER TABLE `receipts`
  ADD CONSTRAINT `fk_receipt_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `rents`
--
ALTER TABLE `rents`
  ADD CONSTRAINT `fk_rents_lease` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `rents_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `rents_ibfk_2` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`);

--
-- Constraints for table `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`);

--
-- Constraints for table `utility_bills`
--
ALTER TABLE `utility_bills`
  ADD CONSTRAINT `utility_bills_ibfk_1` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `utility_bills_ibfk_2` FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
