-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 08, 2026 at 03:54 PM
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
-- Database: `school_parent_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` int(11) NOT NULL,
  `title` varchar(120) NOT NULL,
  `content` text DEFAULT NULL,
  `body` text NOT NULL,
  `audience` enum('All Parents','Class','Level','Selected Parents') NOT NULL DEFAULT 'All Parents',
  `class_id` int(11) DEFAULT NULL,
  `published_by` int(11) DEFAULT NULL,
  `publish_date` date NOT NULL DEFAULT curdate(),
  `expiry_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`announcement_id`, `title`, `content`, `body`, `audience`, `class_id`, `published_by`, `publish_date`, `expiry_date`, `created_at`, `updated_at`, `expires_at`) VALUES
(4, 'MEMO', 'Always pick u children in time', 'Always pick u children in time', 'All Parents', NULL, NULL, '2026-10-06', NULL, '2026-10-06 14:41:32', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `announcement_parents`
--

CREATE TABLE `announcement_parents` (
  `announcement_parent_id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `api_tokens`
--

CREATE TABLE `api_tokens` (
  `token_id` bigint(20) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `account_type` enum('staff','parent') NOT NULL,
  `account_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `api_tokens`
--

INSERT INTO `api_tokens` (`token_id`, `token_hash`, `account_type`, `account_id`, `created_at`, `expires_at`, `revoked_at`) VALUES
(1, '773883b9a094641a174f30e7bd2be070dc92df6b8e6e76cdea7cb37c21dbbc68', 'staff', 9, '2026-10-26 16:27:16', '2026-11-25 16:27:16', NULL),
(2, '4368f1049c6d096b1c9cbf8613b9e8671af82970b58556579f2e1cd080d24a3b', 'staff', 9, '2026-10-26 16:27:39', '2026-11-25 16:27:39', NULL),
(3, 'c1920e6457f8c25e38a33c5691161f6476aa1c117b01f675d2bd3265cf1c06dd', 'staff', 9, '2026-10-26 16:46:59', '2026-11-25 16:46:59', NULL),
(4, '202ee346bc4322d4ca5a4324f6adeb5f2db877dae3e77411f18e727fd6b6a76d', 'staff', 9, '2026-10-26 16:56:05', '2026-11-25 16:56:05', NULL),
(5, '5e880b378f37d0d5e34ceb92a9cd2d9d5debc0ca7b0129b44d28e89a9c4f257f', 'staff', 9, '2026-10-26 17:37:19', '2026-11-25 17:37:19', '2026-10-26 18:15:25'),
(6, '2164c1996f70a6aa0ea0b8caa40463d6f968004b6a1bbfb27249f1ab78cbd100', 'staff', 9, '2026-10-26 17:39:36', '2026-11-25 17:39:36', '2026-10-26 17:44:10'),
(7, 'e3e3df44d4648cfa7e9fd47bd55bcd10d3668a52bc3a188496378d9bc2134f1e', 'parent', 5, '2026-10-26 17:44:25', '2026-11-25 17:44:25', '2026-10-26 17:45:14'),
(8, '9eab7d7fd667f313da58bf47466a8770c54cf8f044f29ccb048dcceae573a4e1', 'staff', 9, '2026-10-26 17:45:44', '2026-11-25 17:45:44', '2026-10-26 17:51:21'),
(9, '6f22ccf9fe5b7f1c024aad1a0a42c5a9803bda35b11ee4be38dcf9017f79a1e9', 'staff', 10, '2026-10-26 17:52:39', '2026-11-25 17:52:39', '2026-10-26 17:56:46'),
(10, '5118c6d009ec23f806ea441e0bf6de2154449f204ef6233b3a0a50b8faddad9d', 'staff', 9, '2026-10-26 18:16:09', '2026-11-25 18:16:09', '2026-10-26 18:17:21'),
(11, 'cd7cf4a21781447c1461fd01a48b787d28cc32040db0e5fe7f13260f28327c64', 'staff', 9, '2026-10-26 19:38:02', '2026-11-25 19:38:02', '2026-10-26 19:44:43'),
(12, 'a98704d2f482ad3aed375a37c34e8bcab01f32055ce6472b706677d5d555fd50', 'parent', 5, '2026-10-26 19:44:58', '2026-11-25 19:44:58', '2026-10-26 20:03:59'),
(13, '1d7176d5f5a212f149dbdbd0fbba1c32742f13d556f3b04735a67769b25f714d', 'staff', 9, '2026-10-26 20:04:16', '2026-11-25 20:04:16', '2026-10-26 20:08:12'),
(14, '9fea31b2b0a2f8efcf8c0aaceba2562781634f77d1e11c8b40c3303ac9bc5855', 'staff', 10, '2026-10-26 20:08:33', '2026-11-25 20:08:33', '2026-10-26 20:21:10'),
(15, '2f0fc6f3cd4cd7dfb235fbd144061db9512d80e2b12855979340c3ddcc3802f3', 'staff', 9, '2026-10-27 07:41:32', '2026-11-26 07:41:32', NULL),
(16, 'cf1588e25237c3602e23274f94bc15cba4e61d0617b122f7caa74f5d6b33ee86', 'staff', 9, '2026-10-27 07:57:19', '2026-11-26 07:57:19', '2026-10-27 08:45:21'),
(17, '3c607be3df7235d4d5e3ec87ede94d18c3a679cf7bddba7768c3003c9964ecd8', 'staff', 9, '2026-10-27 08:10:36', '2026-11-26 08:10:36', '2026-10-27 08:12:08'),
(18, '0f8be5d63ccf0284be4fcef5aed10c1cd940becb8ba9c14f04797c6d601c845a', 'staff', 9, '2026-10-27 08:11:29', '2026-11-26 08:11:29', NULL),
(19, '6a3e74a592130deb27dd4aebe6626c5b4607b93442de382b0255053b5ebe4dde', 'staff', 12, '2026-10-27 08:13:52', '2026-11-26 08:13:52', '2026-10-27 08:18:52'),
(20, '7005f1a04b09f874c2d7472c7b4778fbecb6ce8efc840e1625e828a36e8126b9', 'staff', 9, '2026-10-27 08:19:13', '2026-11-26 08:19:13', '2026-10-27 08:25:48'),
(21, 'eec7aaaeba3c2198a5970ef49a69246d604b20f8bf4f517cd1313b619c780ebf', 'staff', 9, '2026-10-27 08:46:19', '2026-11-26 08:46:19', '2026-10-27 08:47:52'),
(22, '6721062f92e6aaf14fec4475e283b964e18c9c4eb5ed2525c9ba56c29cd10150', 'staff', 9, '2026-10-27 08:48:26', '2026-11-26 08:48:26', '2026-10-27 08:51:51'),
(23, '54c9f09e78f7fa82645b6f4372cad380ac10fefbe714dcef7fc861f0e3613fbf', 'staff', 9, '2026-10-27 08:52:40', '2026-11-26 08:52:40', '2026-10-27 08:54:41'),
(24, '25ffba62bd90110be4046f847e6421f83a7cd52e03467b7d635c84d3369d2a4c', 'parent', 6, '2026-10-27 08:55:39', '2026-11-26 08:55:39', '2026-10-27 09:04:13'),
(25, '4e22eaef5f39b2b873c1f8c6d942783442fb26df11a669c7f15a7514435863f4', 'staff', 9, '2026-10-27 09:04:36', '2026-11-26 09:04:36', '2026-10-27 09:25:17'),
(26, 'e01734e7731d3acae7c303a43f6e07c7273b11b9dfe1573a109b2aa4d962fb35', 'staff', 9, '2026-10-27 09:29:09', '2026-11-26 09:29:09', '2026-10-27 09:31:04'),
(27, 'd5f5bad4ea4888e89614c660a5acc89aee1a1fdd2e11d0cd3d8feb4830361ab2', 'parent', 4, '2026-10-27 09:31:33', '2026-11-26 09:31:33', '2026-10-27 09:32:51'),
(28, '6f0b6cfc50043a449aff5c1aba6a1d24144f1c8516805c7789ebba518f0da2c4', 'staff', 9, '2026-10-27 09:33:33', '2026-11-26 09:33:33', '2026-10-27 09:35:04'),
(29, 'af9e908a457e0f6bba27f907d7299114ca4ec60d0d4de5354f934f91e4a6ca79', 'staff', 15, '2026-10-27 09:36:06', '2026-11-26 09:36:06', '2026-10-27 09:37:34'),
(30, 'f6a66d2e3d01821137568d9e16c7bc8ac6a5bb9b68dbd96fafc56a33a863e747', 'staff', 11, '2026-10-27 09:38:45', '2026-11-26 09:38:45', '2026-10-27 09:43:44'),
(31, '2b3be21043d4b9441dbc2f33a4750c4ea1cbbf35e8d1c4e984c84333f9ffdad0', 'staff', 10, '2026-10-27 09:45:27', '2026-11-26 09:45:27', '2026-10-27 09:46:06'),
(32, '6fc67a5289063370b0bb9893e75acc517cbc22d07ca7076664dbbe9fb870b76a', 'staff', 9, '2026-10-27 09:46:17', '2026-11-26 09:46:17', NULL),
(33, 'aa486161d6eef88c5727be29721b7e77f3c9e87e2720be6ba30b7527855fad80', 'staff', 9, '2026-10-27 09:53:47', '2026-11-26 09:53:47', '2026-10-27 10:30:53'),
(34, '77fc89e9da2d58f5ee08d7e8ce6afd8bb962f3a3ed11f7cf889820b6c36c77fa', 'parent', 4, '2026-10-27 10:31:31', '2026-11-26 10:31:31', '2026-10-27 10:33:21'),
(35, '11b49a7c211ec8676901d89379f881abeee83be6972f27dbbb6778b639e46ce7', 'staff', 9, '2026-10-27 10:33:37', '2026-11-26 10:33:37', '2026-10-27 10:36:47'),
(36, '3ea4ac48d54f48cf77f7bb1f87efa479dd5ce83faa3a13ce24a26fdd10d47307', 'staff', 11, '2026-10-27 10:37:12', '2026-11-26 10:37:12', '2026-10-27 12:28:12'),
(37, 'c9716d5122b81c4e8fc026c144625ae1462138e34c04ad7860bd87b5a4cd7b95', 'staff', 9, '2026-10-27 12:28:27', '2026-11-26 12:28:27', '2026-10-29 07:52:45'),
(38, 'fd7c4ec10c1a2842058f2a052889de2880cc6a0d0dea0a38eb4a7236b294374c', 'parent', 7, '2026-10-29 07:52:58', '2026-11-28 07:52:58', '2026-10-29 09:26:39'),
(39, '5cc6832bfb9c81ab27357989ee8021c66134f915a0d10efedc9762c34c95079c', 'staff', 9, '2026-10-29 09:17:36', '2026-11-28 09:17:36', '2026-10-29 09:18:31'),
(40, '4facc9129322630c3daa8b4c1e10fa261acd7601dc1323e5e503ca10855ee2e3', 'staff', 16, '2026-10-29 09:18:38', '2026-11-28 09:18:38', '2026-10-29 09:26:56'),
(41, 'f09c2c3b1e09a8be6f1a20e6ec201d58d59a4176d593b0dbefadd3ede4aa7260', 'staff', 16, '2026-10-29 09:27:12', '2026-11-28 09:27:12', NULL),
(43, 'eb65c156a4d5df4afc7ed35629c486acf28b6c09419e04009d6c4f246f8d8bf5', 'staff', 9, '2026-10-29 11:29:15', '2026-11-28 11:29:15', '2026-10-29 11:30:33'),
(44, '2b3f0440bbaae8c8b05b8f6f58262313f2d9f40158e733be3006cdef2c341ed9', 'staff', 11, '2026-10-29 11:30:54', '2026-11-28 11:30:54', NULL),
(45, 'e0b61b83509cfa7c51f997f2741f459148c3e7a99e79bc833dcf4193efa81bc3', 'staff', 9, '2026-10-29 11:34:10', '2026-11-28 11:34:10', '2026-10-29 11:36:10'),
(46, 'ba9e448e0207d9b5df7424ae890f8c91fe26ed6fcb0ac2cf77357b8b7a00e6f4', 'parent', 4, '2026-10-29 11:36:20', '2026-11-28 11:36:20', NULL),
(47, '83408e736572814ae404d450b7a3f1e7accacbac9bdf9e54f2196ea6d171b1a7', 'parent', 4, '2026-11-02 11:41:12', '2026-12-02 11:41:12', NULL),
(48, '429622cf26366519d3b333d20a6666acdee19c8d02908073be1505aeb4975c7a', 'staff', 9, '2026-11-02 16:41:26', '2026-12-02 16:41:26', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `appointment_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `appointment_date` date NOT NULL,
  `parent_name` varchar(120) DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`appointment_id`, `title`, `appointment_date`, `parent_name`, `student_id`, `notes`, `created_at`) VALUES
(3, 'JOHN', '2026-10-17', 'AKAMPA DAVIS', NULL, 'IN', '2026-10-01 13:49:12'),
(4, 'Visit', '2026-10-27', 'Parent', NULL, NULL, '2026-10-27 05:15:33'),
(5, 'VISIT', '2026-10-28', NULL, 3, '', '2026-10-29 08:16:40');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `attendance_id` bigint(20) NOT NULL,
  `student_id` int(11) NOT NULL,
  `term_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','Late','Excused') NOT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`attendance_id`, `student_id`, `term_id`, `attendance_date`, `status`, `remarks`, `recorded_by`, `created_at`) VALUES
(3, 1, 1, '2026-10-29', 'Present', 'ACTIVE', 10, '2026-10-29 11:10:26'),
(4, 11, 1, '2026-10-29', 'Present', 'ACTIVE', 10, '2026-10-29 11:10:26'),
(5, 16, 1, '2026-10-29', 'Present', 'ACTIVE', 10, '2026-10-29 11:10:26'),
(6, 3, 1, '2026-10-29', 'Present', NULL, 10, '2026-10-29 17:30:46'),
(7, 14, 1, '2026-10-29', 'Absent', NULL, 10, '2026-10-29 17:30:46'),
(8, 15, 1, '2026-10-29', 'Late', NULL, 10, '2026-10-29 17:30:46');

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `log_id` bigint(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(30) NOT NULL,
  `table_affected` varchar(60) NOT NULL,
  `record_id` varchar(40) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `action_time` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `audit_id` bigint(20) NOT NULL,
  `actor_user_id` int(11) DEFAULT NULL,
  `actor_name` varchar(120) NOT NULL,
  `actor_role` varchar(40) NOT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(60) NOT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`audit_id`, `actor_user_id`, `actor_name`, `actor_role`, `action`, `entity_type`, `entity_id`, `details`, `created_at`) VALUES
(1, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 1, NULL, '2026-10-06 13:23:28'),
(2, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 2, NULL, '2026-10-06 13:23:32'),
(3, 10, 'School Head Teacher', 'head_teacher', 'announcement_deleted', 'announcement', 2, NULL, '2026-10-06 13:31:15'),
(5, 10, 'School Head Teacher', 'head_teacher', 'meeting_created', 'meeting', 7, NULL, '2026-10-06 13:58:10'),
(6, 12, 'Front Office Staff', 'front_office', 'parent_contact_updated', 'parent', 0, NULL, '2026-10-06 14:23:38'),
(7, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 3, 'User ID 11 linked to the only active staff record', '2026-10-06 14:36:37'),
(8, 9, 'System Administrator', 'administrator', 'class_teacher_assigned', 'class', 1, 'Staff ID 3 assigned from user ID 11', '2026-10-06 14:38:52'),
(9, 10, 'School Head Teacher', 'head_teacher', 'announcement_published', 'announcement', 4, NULL, '2026-10-06 14:41:32'),
(10, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 1, NULL, '2026-10-06 14:52:51'),
(11, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 2, NULL, '2026-10-06 14:52:58'),
(12, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 12, NULL, '2026-10-06 14:54:59'),
(13, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 3, 'User ID 11', '2026-10-06 14:55:59'),
(14, 2, 'MARVIN PAUL', 'parent_guardian', 'parent_contact_updated', 'parent', 7, NULL, '2026-10-06 14:57:33'),
(15, 9, 'System Administrator', 'administrator', 'class_created', 'class', 5, 'SENIOR SIX', '2026-10-06 16:15:57'),
(16, 9, 'System Administrator', 'administrator', 'class_created', 'class', 6, 'SENIOR THREE', '2026-10-06 16:18:04'),
(17, 9, 'System Administrator', 'administrator', 'consent_request_created', 'consent', 3, NULL, '2026-10-06 16:19:28'),
(18, 9, 'System Administrator', 'administrator', 'staff_account_created', 'staff', 5, 'Class Teacher', '2026-10-06 16:21:58'),
(19, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 5, 'User ID 14', '2026-10-06 16:22:22'),
(20, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 12, NULL, '2026-10-06 16:22:45'),
(21, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 3, 'User ID 11', '2026-10-06 16:22:57'),
(22, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 5, 'User ID 14', '2026-10-06 16:23:16'),
(23, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 14, NULL, '2026-10-06 16:24:50'),
(24, 12, 'Front Office Staff', 'front_office', 'parent_student_link_updated', 'student', 1, 'Parent ID 1', '2026-10-06 16:28:27'),
(25, 1, 'Jane Doe', 'parent_guardian', 'parent_contact_updated', 'parent', 1, NULL, '2026-10-06 16:37:45'),
(26, 1, 'Jane Doe', 'parent_guardian', 'parent_message_sent', 'student', 1, NULL, '2026-10-06 16:39:19'),
(27, 12, 'Front Office Staff', 'front_office', 'appointment_deleted', 'appointment', 1, NULL, '2026-10-06 16:47:58'),
(28, 9, 'System Administrator', 'administrator', 'student_registered', 'student', 14, 'ADM-000014', '2026-10-06 16:59:21'),
(29, 9, 'System Administrator', 'administrator', 'student_registered', 'student', 15, 'ADM-000015', '2026-10-06 17:00:15'),
(30, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 5, 'User ID 14', '2026-10-06 17:02:42'),
(31, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 14, NULL, '2026-10-06 17:04:09'),
(32, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 11, NULL, '2026-10-06 17:08:56'),
(33, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 3, 'User ID 11', '2026-10-06 17:09:09'),
(34, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 11, NULL, '2026-10-06 17:10:38'),
(35, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 5, 'User ID 14', '2026-10-06 17:10:58'),
(36, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 3, 'User ID 11', '2026-10-06 17:11:11'),
(37, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 1, NULL, '2026-10-07 14:08:22'),
(38, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 1, NULL, '2026-10-07 14:08:30'),
(39, 10, 'School Head Teacher', 'head_teacher', 'meeting_created', 'meeting', 8, NULL, '2026-10-07 14:12:30'),
(40, 9, 'System Administrator', 'administrator', 'parent_registered', 'parent', 11, NULL, '2026-10-07 14:40:13'),
(41, 9, 'System Administrator', 'administrator', 'parent_student_link_updated', 'student', 3, 'Parent ID 7', '2026-10-07 14:41:58'),
(42, 9, 'System Administrator', 'administrator', 'parent_student_link_updated', 'student', 14, 'Parent ID 6', '2026-10-07 14:42:29'),
(43, 9, 'System Administrator', 'administrator', 'parent_student_link_updated', 'student', 1, 'Parent ID 6', '2026-10-07 14:43:52'),
(44, 9, 'System Administrator', 'administrator', 'parent_account_created', 'parent', 10, 'ISAAC', '2026-10-07 14:47:55'),
(45, 4, 'ALARO ISAAC', 'parent_guardian', 'consent_response_submitted', 'consent', 3, 'Granted', '2026-10-07 14:50:42'),
(46, 9, 'System Administrator', 'administrator', 'staff_account_created', 'staff', 6, 'Front Office', '2026-10-07 14:55:52'),
(47, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 15, NULL, '2026-10-07 15:00:16'),
(48, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 9, NULL, '2026-10-07 15:00:40'),
(49, 9, 'System Administrator', 'administrator', 'parent_registered', 'parent', 12, NULL, '2026-10-07 16:03:59'),
(50, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 1, NULL, '2026-10-07 16:08:27'),
(51, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 1, NULL, '2026-10-07 16:09:45'),
(52, 9, 'System Administrator', 'administrator', 'student_registered', 'student', 16, 'ADM-000016', '2026-10-08 14:56:42'),
(53, 10, 'School Head Teacher', 'head_teacher', 'feedback_assigned', 'feedback', 2, 'Unassigned', '2026-10-08 14:58:09'),
(54, 10, 'School Head Teacher', 'head_teacher', 'feedback_assigned', 'feedback', 2, 'Unassigned', '2026-10-08 14:58:20'),
(55, 10, 'School Head Teacher', 'head_teacher', 'feedback_assigned', 'feedback', 2, 'Staff ID 6', '2026-10-08 14:58:51'),
(56, 10, 'School Head Teacher', 'head_teacher', 'meeting_created', 'meeting', 9, NULL, '2026-10-08 15:00:44'),
(57, 1, 'Jane Doe', 'parent_guardian', 'parent_contact_updated', 'parent', 1, NULL, '2026-10-08 15:03:30'),
(58, 11, 'Class Teacher', 'class_teacher', 'parent_message_sent', 'student', 11, NULL, '2026-10-26 12:57:12'),
(59, 4, 'ALARO ISAAC', 'parent_guardian', 'parent_message_replied', 'student', 11, NULL, '2026-10-26 12:58:53'),
(60, 9, 'System Administrator', 'administrator', 'parent_archived', 'parent', 4, NULL, '2026-10-26 17:40:00'),
(61, 9, 'System Administrator', 'administrator', 'parent_archived', 'parent', 7, NULL, '2026-10-26 17:40:11'),
(62, 9, 'System Administrator', 'administrator', 'student_updated', 'student', 1, NULL, '2026-10-26 17:41:42'),
(63, 9, 'System Administrator', 'administrator', 'student_updated', 'student', 1, NULL, '2026-10-26 17:42:11'),
(64, 9, 'System Administrator', 'administrator', 'parent_registered', 'parent', 13, NULL, '2026-10-26 17:43:32'),
(65, 9, 'System Administrator', 'administrator', 'parent_student_link_updated', 'student', 1, 'Parent ID 13', '2026-10-26 18:10:26'),
(66, 5, 'Nabimanya Noble', 'parent_guardian', 'parent_message_sent', 'student', 1, NULL, '2026-10-26 19:48:51'),
(67, 9, 'System Administrator', 'administrator', 'parent_archived', 'parent', 11, NULL, '2026-10-26 20:04:58'),
(68, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 1, 'Locked', '2026-10-27 07:42:17'),
(69, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 4, 'Locked', '2026-10-27 07:42:29'),
(70, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 5, 'Locked', '2026-10-27 07:42:40'),
(71, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 2, 'Locked', '2026-10-27 07:42:44'),
(72, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 1, 'Active', '2026-10-27 07:57:35'),
(73, 9, 'System Administrator', 'administrator', 'parent_registered', 'parent', 15, NULL, '2026-10-27 08:20:04'),
(74, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 6, 'Locked', '2026-10-27 08:48:50'),
(75, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 1, 'Locked', '2026-10-27 08:48:55'),
(76, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 6, 'User ID 15', '2026-10-27 08:50:21'),
(77, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 6, 'User ID 15', '2026-10-27 08:50:39'),
(78, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 6, 'User ID 15', '2026-10-27 08:50:47'),
(79, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 6, 'User ID 15', '2026-10-27 08:50:56'),
(80, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 6, 'User ID 15', '2026-10-27 08:51:03'),
(81, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 6, 'User ID 15', '2026-10-27 08:51:16'),
(82, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 6, 'User ID 15', '2026-10-27 08:51:23'),
(83, 9, 'System Administrator', 'administrator', 'staff_account_linked', 'staff', 6, 'User ID 15', '2026-10-27 08:51:37'),
(84, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 2, 'Active', '2026-10-27 08:53:24'),
(85, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 5, 'Active', '2026-10-27 08:53:32'),
(86, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 4, 'Active', '2026-10-27 08:53:42'),
(87, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 1, 'Active', '2026-10-27 08:53:49'),
(88, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 6, 'Active', '2026-10-27 08:53:56'),
(89, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 11, 'Locked', '2026-10-27 09:29:27'),
(90, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 11, 'Active', '2026-10-27 09:34:17'),
(91, 9, 'System Administrator', 'administrator', 'staff_account_status_changed', 'staff_account', 15, 'Active', '2026-10-27 09:34:49'),
(92, 11, 'Class Teacher', 'class_teacher', 'student_mark_uploaded', 'student', 16, 'SST / TEST', '2026-10-27 09:42:58'),
(93, 9, 'System Administrator', 'administrator', 'parent_student_link_updated', 'student', 15, 'Parent ID 10', '2026-10-27 09:47:33'),
(94, 9, 'System Administrator', 'administrator', 'parent_registered', 'parent', 16, NULL, '2026-10-27 09:56:22'),
(95, 11, 'Class Teacher', 'class_teacher', 'student_mark_uploaded', 'student', 11, 'Science / Test', '2026-10-27 10:38:10'),
(96, 11, 'Class Teacher', 'class_teacher', 'student_mark_uploaded', 'student', 1, 'Maths / Test', '2026-10-27 10:42:05'),
(97, 11, 'Class Teacher', 'class_teacher', 'student_mark_uploaded', 'student', 1, 'ENGLISH / TEST', '2026-10-28 13:50:22'),
(98, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 5, 'Locked', '2026-10-29 07:50:30'),
(99, 9, 'System Administrator', 'administrator', 'parent_account_status_changed', 'parent_account', 5, 'Active', '2026-10-29 07:50:33'),
(100, 9, 'System Administrator', 'administrator', 'parent_registered', 'parent', 27, NULL, '2026-10-29 07:51:53'),
(101, 9, 'System Administrator', 'administrator', 'parent_student_link_updated', 'student', 15, 'Parent ID 27', '2026-10-29 07:52:34'),
(102, 9, 'System Administrator', 'administrator', 'staff_account_created', 'staff', 7, 'Bursar', '2026-10-29 08:28:08'),
(103, 16, 'ARINDA NICOLE', 'bursar', 'fee_charge_created', 'fee_charge', 1, 'FEES', '2026-10-29 08:29:59'),
(104, 16, 'ARINDA NICOLE', 'bursar', 'fee_charge_created', 'fee_charge', 2, 'FEES', '2026-10-29 08:32:25'),
(105, 2, 'MARVIN PAUL', 'parent_guardian', 'fee_payment_notice_submitted', 'fee_payment', 1, NULL, '2026-10-29 08:36:26'),
(106, 16, 'ARINDA NICOLE', 'bursar', 'fee_payment_confirmed', 'fee_payment', 1, 'RCPT-20261029-F74E99FB', '2026-10-29 08:37:46'),
(107, 2, 'MARVIN PAUL', 'parent_guardian', 'fee_message_sent', 'student', 3, NULL, '2026-10-29 08:39:12'),
(108, 7, 'Ceaser Ayii', 'parent_guardian', 'fee_payment_notice_submitted', 'fee_payment', 2, NULL, '2026-10-29 09:24:13'),
(109, 16, 'ARINDA NICOLE', 'bursar', 'fee_payment_confirmed', 'fee_payment', 2, 'RCPT-20261029-9367F28F', '2026-10-29 09:27:57'),
(110, 11, 'Class Teacher', 'class_teacher', 'attendance_recorded', 'attendance', NULL, 'Class 4, date 2026-10-29, 3 students', '2026-10-29 11:10:26'),
(111, 15, 'NYATHI JOSHUA', 'front_office', 'appointment_created', 'student', 3, NULL, '2026-10-29 11:16:40'),
(112, 10, 'School Head Teacher', 'head_teacher', 'meeting_created', 'meeting', 10, NULL, '2026-10-29 16:58:04'),
(113, 2, 'MARVIN PAUL', 'parent_guardian', 'fee_payment_notice_submitted', 'fee_payment', 3, NULL, '2026-10-29 16:59:44'),
(114, 9, 'System Administrator', 'administrator', 'fee_payment_confirmed', 'fee_payment', 3, 'RCPT-20261029-E37C8269', '2026-10-29 17:02:21'),
(115, 14, 'DERRICK AJACK', 'class_teacher', 'student_mark_uploaded', 'student', 3, 'KISWAHILI / TEST', '2026-10-29 17:09:54'),
(116, 14, 'DERRICK AJACK', 'class_teacher', 'student_mark_uploaded', 'student', 15, 'KISWAHILI / TEST', '2026-10-29 17:10:30'),
(117, 14, 'DERRICK AJACK', 'class_teacher', 'student_mark_uploaded', 'student', 14, 'KISWAHILI / TEST', '2026-10-29 17:10:52'),
(118, 14, 'DERRICK AJACK', 'class_teacher', 'attendance_recorded', 'attendance', NULL, 'Class 3, date 2026-10-29, 3 students', '2026-10-29 17:30:46'),
(119, 9, 'System Administrator', 'administrator', 'attendance_recorded', 'attendance', NULL, 'Class 3, date 2026-10-29, 3 students', '2026-10-29 17:31:40'),
(120, 10, 'School Head Teacher', 'head_teacher', 'attendance_recorded', 'attendance', NULL, 'Class 4, date 2026-10-29, 3 students', '2026-10-29 17:32:34'),
(121, 10, 'School Head Teacher', 'head_teacher', 'attendance_recorded', 'attendance', NULL, 'Class 3, date 2026-10-29, 3 students', '2026-10-29 17:32:56'),
(122, 10, 'School Head Teacher', 'head_teacher', 'feedback_assigned', 'feedback', 4, 'Staff ID 6', '2026-11-02 09:14:03');

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `class_id` int(11) NOT NULL,
  `class_name` varchar(30) NOT NULL,
  `class_level` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `stream` varchar(20) DEFAULT NULL,
  `school_level` enum('Nursery','Primary','Secondary') NOT NULL,
  `class_teacher_id` int(11) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`class_id`, `class_name`, `class_level`, `description`, `stream`, `school_level`, `class_teacher_id`, `capacity`, `created_at`, `updated_at`) VALUES
(1, 'SENIOR TWO', 'O-LEVEL', 'ICT', NULL, 'Secondary', NULL, NULL, '2026-10-01 16:47:26', NULL),
(2, 'S1', NULL, NULL, NULL, 'Secondary', NULL, NULL, '2026-10-06 13:23:00', NULL),
(3, 'SENIOR 5', NULL, NULL, NULL, 'Secondary', 5, NULL, '2026-10-06 13:23:00', NULL),
(4, 'SENIOR FOUR', NULL, NULL, NULL, 'Secondary', 3, NULL, '2026-10-06 13:23:00', NULL),
(5, 'SENIOR SIX', 'A-LEVEL', 'GP', NULL, 'Secondary', NULL, NULL, '2026-10-06 16:15:57', NULL),
(6, 'SENIOR THREE', 'O-LEVEL', '', NULL, 'Secondary', NULL, NULL, '2026-10-06 16:18:04', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `consents`
--

CREATE TABLE `consents` (
  `consent_id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `activity` varchar(150) NOT NULL,
  `response` enum('Pending','Granted','Denied') NOT NULL DEFAULT 'Pending',
  `response_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `consents`
--

INSERT INTO `consents` (`consent_id`, `parent_id`, `student_id`, `activity`, `response`, `response_date`, `created_at`, `updated_at`) VALUES
(3, 10, 11, 'TRIP', 'Granted', '2026-10-07', '2026-10-06 16:19:28', '2026-10-07 14:50:42');

-- --------------------------------------------------------

--
-- Table structure for table `discussion_notes`
--

CREATE TABLE `discussion_notes` (
  `note_id` bigint(20) NOT NULL,
  `student_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `note` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `phone` varchar(30) NOT NULL DEFAULT '',
  `email` varchar(120) DEFAULT NULL,
  `category` enum('Enquiry','Suggestion','Compliment','Complaint') NOT NULL DEFAULT 'Enquiry',
  `message` text NOT NULL,
  `status` enum('Received','Under Review','Resolved','Closed') NOT NULL DEFAULT 'Received',
  `assigned_staff_id` int(11) DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`feedback_id`, `name`, `phone`, `email`, `category`, `message`, `status`, `assigned_staff_id`, `archived_at`, `created_at`) VALUES
(1, 'Akampa Davis', '256764496863', 'davisakampa19@gmail.com', 'Enquiry', 'BJFGHVNN', 'Received', NULL, '2026-10-05 14:07:05', '2026-10-01 13:51:10'),
(2, 'Akampa Davis', '256764496863', 'davisakampa19@gmail.com', 'Suggestion', 'thanks for u service', 'Received', 6, NULL, '2026-10-06 13:44:12'),
(3, 'Kiiza', '0772890616', 'kiiza@gmail.com', 'Enquiry', 'When is the term closing', 'Received', NULL, NULL, '2026-10-26 15:00:35'),
(4, 'HEADTEACHER', '0784612228', 'davisakampa19@gmail.com', 'Suggestion', 'WE REPPPORTING BACK BEFORE 16/11/2026', 'Received', 6, NULL, '2026-11-02 06:13:37');

-- --------------------------------------------------------

--
-- Table structure for table `fee_charges`
--

CREATE TABLE `fee_charges` (
  `charge_id` bigint(20) NOT NULL,
  `student_id` int(11) NOT NULL,
  `term_id` int(11) DEFAULT NULL,
  `description` varchar(180) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('Active','Voided') NOT NULL DEFAULT 'Active',
  `void_reason` varchar(500) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fee_charges`
--

INSERT INTO `fee_charges` (`charge_id`, `student_id`, `term_id`, `description`, `amount`, `due_date`, `status`, `void_reason`, `created_by`, `created_at`) VALUES
(1, 15, 1, 'FEES', 1000000.00, '2026-10-30', 'Active', NULL, 16, '2026-10-29 08:29:59'),
(2, 3, 1, 'FEES', 200000.00, NULL, 'Active', NULL, 16, '2026-10-29 08:32:25');

-- --------------------------------------------------------

--
-- Table structure for table `fee_messages`
--

CREATE TABLE `fee_messages` (
  `message_id` bigint(20) NOT NULL,
  `thread_id` bigint(20) DEFAULT NULL,
  `parent_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `sender_type` enum('Parent','Staff') NOT NULL,
  `sender_user_id` int(11) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fee_messages`
--

INSERT INTO `fee_messages` (`message_id`, `thread_id`, `parent_id`, `student_id`, `sender_type`, `sender_user_id`, `staff_id`, `body`, `created_at`) VALUES
(1, 1, 7, 3, 'Parent', 2, NULL, 'I SEEN IT THANKS', '2026-10-29 08:39:12');

-- --------------------------------------------------------

--
-- Table structure for table `fee_payments`
--

CREATE TABLE `fee_payments` (
  `payment_id` bigint(20) NOT NULL,
  `receipt_number` varchar(40) DEFAULT NULL,
  `student_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `method` enum('Cash','Bank Transfer','Mobile Money','Other') NOT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `status` enum('Pending','Received','Rejected','Voided') NOT NULL DEFAULT 'Pending',
  `void_reason` varchar(500) DEFAULT NULL,
  `submitted_by` int(11) DEFAULT NULL,
  `received_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fee_payments`
--

INSERT INTO `fee_payments` (`payment_id`, `receipt_number`, `student_id`, `amount`, `payment_date`, `method`, `reference`, `status`, `void_reason`, `submitted_by`, `received_by`, `created_at`) VALUES
(1, 'RCPT-20261029-F74E99FB', 3, 100000.00, '2026-10-29', 'Mobile Money', 'TID16005839309', 'Received', NULL, 2, 16, '2026-10-29 08:36:26'),
(2, 'RCPT-20261029-9367F28F', 15, 1000000.00, '2026-10-29', 'Cash', NULL, 'Received', NULL, 7, 16, '2026-10-29 09:24:13'),
(3, 'RCPT-20261029-E37C8269', 3, 100000.00, '2026-10-29', 'Cash', NULL, 'Received', NULL, 2, 9, '2026-10-29 16:59:44');

-- --------------------------------------------------------

--
-- Table structure for table `mark_comments`
--

CREATE TABLE `mark_comments` (
  `comment_id` bigint(20) NOT NULL,
  `mark_id` bigint(20) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `meetings`
--

CREATE TABLE `meetings` (
  `meeting_id` int(11) NOT NULL,
  `meeting_title` varchar(100) NOT NULL,
  `term_id` int(11) NOT NULL,
  `meeting_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `venue` varchar(80) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `title` varchar(150) NOT NULL DEFAULT 'School meeting',
  `location` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `meetings`
--

INSERT INTO `meetings` (`meeting_id`, `meeting_title`, `term_id`, `meeting_date`, `start_time`, `venue`, `class_id`, `created_at`, `updated_at`, `title`, `location`, `notes`) VALUES
(7, 'memo', 1, '2026-10-08', NULL, 'online', NULL, '2026-10-06 13:58:10', NULL, 'memo', 'online', 'plz keep time'),
(8, 'DEPARTMENT MEETING', 1, '2026-10-08', NULL, 'SCHOOL HALL', NULL, '2026-10-07 14:12:30', NULL, 'DEPARTMENT MEETING', 'SCHOOL HALL', ''),
(9, 'CARDINATE MEETING', 1, '2026-10-07', NULL, 'SCHOOL HALL', NULL, '2026-10-08 15:00:44', NULL, 'CARDINATE MEETING', 'SCHOOL HALL', ''),
(10, 'CANDIDATE MEETING', 1, '2026-10-31', NULL, 'SCHOOL HALL', NULL, '2026-10-29 16:58:04', NULL, 'CANDIDATE MEETING', 'SCHOOL HALL', '');

-- --------------------------------------------------------

--
-- Table structure for table `meeting_appointments`
--

CREATE TABLE `meeting_appointments` (
  `appointment_id` int(11) NOT NULL,
  `meeting_id` int(11) DEFAULT NULL,
  `parent_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `slot_time` time DEFAULT NULL,
  `status` enum('Booked','Attended','Missed','Cancelled') NOT NULL DEFAULT 'Booked',
  `discussion_notes` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL,
  `sender` varchar(80) NOT NULL,
  `recipient` varchar(80) NOT NULL,
  `subject` varchar(150) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`message_id`, `sender`, `recipient`, `subject`, `message`, `created_at`) VALUES
(1, 'BUBSER', 'PARENT', 'FEES', 'DEAR, PARENTS', '2026-10-01 13:48:34');

-- --------------------------------------------------------

--
-- Table structure for table `parents`
--

CREATE TABLE `parents` (
  `parent_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('Male','Female') DEFAULT NULL,
  `national_id` varchar(30) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `alt_phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `occupation` varchar(60) DEFAULT NULL,
  `address` varchar(150) DEFAULT NULL,
  `preferred_channel` varchar(30) NOT NULL DEFAULT 'Email',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parents`
--

INSERT INTO `parents` (`parent_id`, `first_name`, `last_name`, `gender`, `national_id`, `phone`, `alt_phone`, `email`, `occupation`, `address`, `preferred_channel`, `created_at`, `updated_at`, `archived_at`) VALUES
(1, 'Jane', 'Doe', NULL, NULL, '0770000001', '0776478909', 'jane2@gmail.com', 'ARMY', 'luwero', 'SMS', '2026-09-18 11:59:56', '2026-10-08 15:03:30', NULL),
(4, 'ATURINDE', 'MARVIN', NULL, NULL, '+256764496863', NULL, 'marvin@12gmail.com', NULL, 'kpla', 'SMS', '2026-09-18 15:30:58', NULL, '2026-10-26 17:40:00'),
(6, 'AYOREKA', 'NAUME', NULL, NULL, '0784612228', NULL, 'naume@gmail.com', NULL, 'kpla', 'SMS', '2026-09-18 15:43:20', NULL, NULL),
(7, 'MARVIN', 'PAUL', NULL, NULL, '+25676177148', '+256702890616', 'mervin@13gmaill.com', 'farmer', 'kisimu', 'SMS', '2026-09-18 21:22:18', '2026-10-06 14:57:33', '2026-10-26 17:40:11'),
(10, 'ALARO', 'ISAAC', NULL, NULL, '+256772890616', '+256702890616', 'isaac@gmail.com', 'farmer', 'KENYA', 'Email', '2026-10-06 10:56:49', '2026-10-27 09:32:36', NULL),
(11, 'TWINE', 'LAWRENCE', NULL, NULL, '+2567723406341', '', 'law2@gmail.com', '', '', 'Email', '2026-10-07 14:40:13', NULL, '2026-10-26 20:04:58'),
(12, 'MUHUMUNZA', 'BENECTO', NULL, NULL, '0776543215', '', 'bene@12gmail.com', 'ARMY', '', 'Email', '2026-10-07 16:03:59', NULL, NULL),
(13, 'Nabimanya', 'Noble', NULL, NULL, '0764496864', NULL, 'noble@gmail.com', 'Teacher', 'Gulu', 'Email', '2026-10-26 17:43:32', NULL, NULL),
(15, 'Steven', 'Bongo', NULL, NULL, '0764496863', NULL, NULL, 'Farmer', NULL, 'Email', '2026-10-27 08:20:04', NULL, NULL),
(16, 'MARVIN', 'PAUL', NULL, NULL, '0743758250', NULL, 'Marvin@gmail.com', 'Army', 'Gulu', 'Email', '2026-10-27 09:56:22', NULL, NULL),
(27, 'Ceaser', 'Ayii', NULL, NULL, '0764496963', NULL, 'ceaser@gmail.com', 'Farmer', 'Gulu', 'Email', '2026-10-29 07:51:53', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `parent_accounts`
--

CREATE TABLE `parent_accounts` (
  `account_id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Parent/Guardian') NOT NULL DEFAULT 'Parent/Guardian',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `failed_attempts` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parent_accounts`
--

INSERT INTO `parent_accounts` (`account_id`, `parent_id`, `username`, `password_hash`, `role`, `is_active`, `last_login`, `failed_attempts`, `created_at`, `updated_at`) VALUES
(1, 1, 'Akampa14', '$2y$10$ZXJQH3VFW3faYGlK46VxDetGZolz3LklCUqH9iQ7Sk5I40japJhC2', 'Parent/Guardian', 1, '2026-10-28 13:48:50', 0, '2026-09-18 11:59:56', NULL),
(2, 7, 'mervin', '$2y$10$EFzjcHdGKxSJQMVMXAM2/u48CVA07fz4klOVoS1RgoNIPVh4jgdd.', '', 1, '2026-10-29 16:58:58', 0, '2026-09-18 21:22:18', NULL),
(4, 10, 'ISAAC', '$2y$10$suPaie3taiP3nRALUG8mQOWmgPTHMEcw2UURsSW1eXCeVR/kP5Vmy', 'Parent/Guardian', 1, '2026-11-02 11:41:12', 0, '2026-10-07 14:47:55', NULL),
(5, 13, 'Noble', '$2y$10$pRJ2N/pbJi.2b4R3BK3yfOscaEyqh1NPbdiJGk5VxxYsYvROwcggC', 'Parent/Guardian', 1, '2026-10-26 19:44:58', 0, '2026-10-26 17:43:32', NULL),
(6, 15, 'Bongo', '$2y$10$ibFUH8J64piN30fSQ3UryeEWjPLOioFzFILfOJcB8mh0LM34qgnjG', 'Parent/Guardian', 1, '2026-10-27 08:55:39', 0, '2026-10-27 08:20:04', NULL),
(7, 27, 'Ceaser', '$2y$10$MjGb1olnTFiqMZmPjbOkAuTpvjNiuB1cDdtBKC5P0frs9OiZvtqiK', 'Parent/Guardian', 1, '2026-10-29 07:52:58', 4, '2026-10-29 07:51:53', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `parent_api_tokens`
--

CREATE TABLE `parent_api_tokens` (
  `token_id` bigint(20) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `revoked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `parent_feedback`
--

CREATE TABLE `parent_feedback` (
  `feedback_id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `category` enum('Complaint','Suggestion','Compliment','Enquiry') NOT NULL,
  `details` text NOT NULL,
  `date_received` date NOT NULL,
  `handled_by` int(11) DEFAULT NULL,
  `status` enum('Received','Under Review','Resolved','Closed') NOT NULL DEFAULT 'Received',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `parent_messages`
--

CREATE TABLE `parent_messages` (
  `message_id` bigint(20) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL,
  `direction` enum('School to Parent','Parent to School') NOT NULL,
  `subject` varchar(120) DEFAULT NULL,
  `body` text NOT NULL,
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `thread_id` bigint(20) DEFAULT NULL,
  `sender_type` enum('Parent','Staff') DEFAULT NULL,
  `sender_user_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parent_messages`
--

INSERT INTO `parent_messages` (`message_id`, `parent_id`, `staff_id`, `student_id`, `direction`, `subject`, `body`, `sent_at`, `is_read`, `created_at`, `updated_at`, `thread_id`, `sender_type`, `sender_user_id`, `message`) VALUES
(3, 1, NULL, 1, 'Parent to School', NULL, 'Marvin is nolonger performing well', '2026-10-06 16:39:19', 0, '2026-10-06 16:39:19', NULL, 3, 'Parent', 1, 'Marvin is nolonger performing well'),
(4, 10, 3, 11, 'School to Parent', NULL, 'COME IN TIME', '2026-10-26 12:57:12', 0, '2026-10-26 12:57:12', NULL, 4, 'Staff', 11, 'COME IN TIME'),
(5, 10, NULL, 11, 'Parent to School', NULL, 'OOH', '2026-10-26 12:58:53', 0, '2026-10-26 12:58:53', NULL, 4, 'Parent', 4, 'OOH'),
(6, 13, NULL, 1, 'Parent to School', NULL, 'He has decline in his performance', '2026-10-26 19:48:51', 0, '2026-10-26 19:48:51', NULL, 6, 'Parent', 5, 'He has decline in his performance');

-- --------------------------------------------------------

--
-- Table structure for table `parent_student_links`
--

CREATE TABLE `parent_student_links` (
  `link_id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `relationship` varchar(40) NOT NULL DEFAULT 'Parent/Guardian',
  `is_primary_contact` tinyint(1) NOT NULL DEFAULT 0,
  `can_collect_child` tinyint(1) NOT NULL DEFAULT 1,
  `receives_reports` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `can_collect` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('Active','Archived') NOT NULL DEFAULT 'Active',
  `relationship_verified` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parent_student_links`
--

INSERT INTO `parent_student_links` (`link_id`, `parent_id`, `student_id`, `relationship`, `is_primary_contact`, `can_collect_child`, `receives_reports`, `created_at`, `updated_at`, `can_collect`, `status`, `relationship_verified`) VALUES
(2, 10, 11, 'parent', 1, 0, 1, '2026-10-06 11:07:14', NULL, 0, 'Active', 0),
(3, 1, 1, 'Parent/Guardian', 0, 0, 0, '2026-10-06 16:28:27', NULL, 0, 'Active', 0),
(4, 7, 3, 'Parent', 0, 0, 1, '2026-10-07 14:41:58', NULL, 0, 'Active', 0),
(5, 6, 14, 'Parent', 0, 0, 1, '2026-10-07 14:42:29', NULL, 0, 'Active', 0),
(6, 6, 1, 'Parent/Guardian', 0, 0, 1, '2026-10-07 14:43:52', NULL, 0, 'Active', 0),
(7, 13, 1, 'Parent', 0, 0, 1, '2026-10-26 18:10:26', NULL, 0, 'Active', 0),
(8, 10, 15, 'Parent', 0, 0, 1, '2026-10-27 09:47:33', NULL, 0, 'Active', 0),
(9, 27, 15, 'Parent', 0, 0, 1, '2026-10-29 07:52:34', NULL, 0, 'Active', 0);

-- --------------------------------------------------------

--
-- Table structure for table `school_terms`
--

CREATE TABLE `school_terms` (
  `term_id` int(11) NOT NULL,
  `term_name` varchar(80) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_terms`
--

INSERT INTO `school_terms` (`term_id`, `term_name`, `start_date`, `end_date`, `is_current`) VALUES
(1, 'Current Term', NULL, NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` int(11) NOT NULL,
  `staff_no` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `position` varchar(80) DEFAULT NULL,
  `staff_type` enum('Teaching','Non-Teaching','Administration') NOT NULL,
  `status` enum('Active','On Leave','Suspended','Exited') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staff_id`, `staff_no`, `first_name`, `last_name`, `gender`, `phone`, `email`, `position`, `staff_type`, `status`, `created_at`, `updated_at`) VALUES
(3, '', 'AYO', 'MACIIN', 'Male', '0784612228', 'maciin@gmail.com', 'Teacher', 'Teaching', 'Active', '2026-09-18 15:58:02', NULL),
(5, 'STF-3561AACA', 'DERRICK', 'AJACK', 'Male', '+25678461228', 'jack6@gmail.com', 'TEACHER', 'Teaching', 'Active', '2026-10-06 16:21:58', NULL),
(6, 'STF-1C2BC0E5', 'NYATHI', 'JOSHUA', 'Male', '0776060202', 'josh@21gmail.com', 'Accountant', 'Non-Teaching', 'Active', '2026-10-07 14:55:51', NULL),
(7, 'STF-FCB3DA90', 'ARINDA', 'NICOLE', 'Female', '0772890616', 'nicole@gmail.com', 'BURSAR', 'Administration', 'Active', '2026-10-29 08:28:07', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
  `admission_no` varchar(20) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `admission_number` varchar(50) DEFAULT NULL,
  `class_name` varchar(80) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `school_level` enum('Nursery','Primary','Secondary') NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `status` enum('Active','Transferred','Graduated','Withdrawn') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `admission_no`, `first_name`, `last_name`, `date_of_birth`, `admission_number`, `class_name`, `gender`, `school_level`, `class_id`, `status`, `created_at`, `updated_at`, `archived_at`) VALUES
(1, '', 'Aine', 'Elijah', '2002-02-15', 'Adm-0012', 'SENIOR FOUR', 'Male', 'Nursery', 4, 'Active', '2026-09-18 15:40:50', NULL, NULL),
(3, 'PENDING', 'PAUL', 'JOHN', '2001-09-28', '009', 'SENIOR 5', 'Male', 'Nursery', 3, 'Active', '2026-10-01 16:54:16', NULL, NULL),
(11, NULL, 'MUJUNI', 'GODFREY', '2000-10-05', 'ADM-000011', 'SENIOR FOUR', 'Male', 'Nursery', 4, 'Active', '2026-10-06 10:36:35', NULL, NULL),
(14, NULL, 'AMPAIRE', 'PRECIOUS', '2004-10-07', 'ADM-000014', 'SENIOR 5', 'Female', 'Secondary', 3, 'Active', '2026-10-06 16:59:21', NULL, NULL),
(15, NULL, 'KAKANDE', 'MOSES', '2003-09-29', 'ADM-000015', 'SENIOR 5', 'Male', 'Secondary', 3, 'Active', '2026-10-06 17:00:15', NULL, NULL),
(16, NULL, 'KATO', 'JORDAN', '2004-10-26', 'ADM-000016', 'SENIOR FOUR', 'Male', 'Secondary', 4, 'Active', '2026-10-08 14:56:42', NULL, NULL),
(17, NULL, 'Agom', 'Hilary', '2003-06-15', NULL, 'Senior six', 'Male', 'Nursery', 5, 'Active', '2026-10-27 12:36:14', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `student_marks`
--

CREATE TABLE `student_marks` (
  `mark_id` bigint(20) NOT NULL,
  `student_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `term_id` int(11) DEFAULT NULL,
  `subject` varchar(100) NOT NULL,
  `assessment` varchar(120) NOT NULL,
  `score` decimal(7,2) NOT NULL,
  `max_score` decimal(7,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_marks`
--

INSERT INTO `student_marks` (`mark_id`, `student_id`, `staff_id`, `term_id`, `subject`, `assessment`, `score`, `max_score`, `created_at`) VALUES
(1, 16, 3, 1, 'SST', 'TEST', 70.00, 70.00, '2026-10-27 09:42:58'),
(2, 11, 3, 1, 'Science', 'Test', 49.00, 70.00, '2026-10-27 10:38:10'),
(3, 1, 3, 1, 'Maths', 'Test', 50.00, 65.00, '2026-10-27 10:42:05'),
(4, 1, 3, 1, 'ENGLISH', 'TEST', 69.00, 80.00, '2026-10-28 13:50:22'),
(5, 3, 5, 1, 'KISWAHILI', 'TEST', 29.00, 40.00, '2026-10-29 17:09:54'),
(6, 15, 5, 1, 'KISWAHILI', 'TEST', 23.00, 40.00, '2026-10-29 17:10:30'),
(7, 14, 5, 1, 'KISWAHILI', 'TEST', 30.00, 40.00, '2026-10-29 17:10:52');

-- --------------------------------------------------------

--
-- Table structure for table `terms`
--

CREATE TABLE `terms` (
  `term_id` int(11) NOT NULL,
  `academic_year` varchar(9) NOT NULL,
  `term_name` enum('Term 1','Term 2','Term 3') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `terms`
--

INSERT INTO `terms` (`term_id`, `academic_year`, `term_name`, `start_date`, `end_date`, `is_current`, `created_at`, `updated_at`) VALUES
(1, '2026-2027', 'Term 1', '2026-10-06', '2027-10-06', 1, '2026-10-06 13:55:26', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('Administrator','Head Teacher','Class Teacher','Front Office','Bursar','Parent/Guardian') NOT NULL DEFAULT 'Administrator',
  `linked_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password_hash`, `full_name`, `role`, `linked_id`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(9, 'admin', '$2y$10$88ngvLhIWWxRlFeQUD.jMeTL4Ydat/zmUHbhtNkJAIe7kXTMoY5CW', 'System Administrator', 'Administrator', NULL, 1, '2026-11-02 16:41:26', '2026-09-18 13:01:09', NULL),
(10, 'headteacher', '$2y$10$88ngvLhIWWxRlFeQUD.jMeTL4Ydat/zmUHbhtNkJAIe7kXTMoY5CW', 'School Head Teacher', 'Head Teacher', NULL, 1, '2026-11-02 09:11:06', '2026-09-18 13:01:09', NULL),
(11, 'classteacher', '$2y$10$88ngvLhIWWxRlFeQUD.jMeTL4Ydat/zmUHbhtNkJAIe7kXTMoY5CW', 'Class Teacher', 'Class Teacher', 3, 1, '2026-10-29 11:30:54', '2026-09-18 13:01:09', NULL),
(12, 'frontoffice', '$2y$10$88ngvLhIWWxRlFeQUD.jMeTL4Ydat/zmUHbhtNkJAIe7kXTMoY5CW', 'Front Office Staff', 'Front Office', NULL, 1, '2026-10-29 17:03:34', '2026-09-18 13:01:09', NULL),
(14, 'DERRICK', '$2y$10$ze64PpN7F4J7RFOyMA.k7.3jfoqetepq9U650jDvnQGipwZ54z0vG', 'DERRICK AJACK', 'Class Teacher', 5, 1, '2026-10-29 17:30:12', '2026-10-06 16:21:58', NULL),
(15, 'AKAMPA DAVIDO', '$2y$10$e4vJjV5hZbBcQZ/vvtMjjuLaej0XkSurjRPxkf3/wDtzHmcLRyzN2', 'NYATHI JOSHUA', 'Front Office', 6, 1, '2026-10-29 11:15:02', '2026-10-07 14:55:52', NULL),
(16, 'BURSAR', '$2y$10$o0lo0nCXhdw891rIyKl0seeXZ51hXSv7vpUhNx/9xhod41zezbKFq', 'ARINDA NICOLE', 'Bursar', 7, 1, '2026-10-29 17:02:53', '2026-10-29 08:28:08', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`),
  ADD KEY `fk_announcements_class_id` (`class_id`),
  ADD KEY `fk_announcements_published_by` (`published_by`);

--
-- Indexes for table `announcement_parents`
--
ALTER TABLE `announcement_parents`
  ADD PRIMARY KEY (`announcement_parent_id`),
  ADD UNIQUE KEY `uq_announcement_parent` (`announcement_id`,`parent_id`),
  ADD KEY `fk_ap_parent` (`parent_id`);

--
-- Indexes for table `api_tokens`
--
ALTER TABLE `api_tokens`
  ADD PRIMARY KEY (`token_id`),
  ADD UNIQUE KEY `uq_api_token_hash` (`token_hash`),
  ADD KEY `api_token_account` (`account_type`,`account_id`),
  ADD KEY `api_token_expiry` (`expires_at`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`appointment_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendance_id`),
  ADD UNIQUE KEY `uq_student_attendance_date` (`student_id`,`attendance_date`),
  ADD KEY `term_id` (`term_id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `fk_audit_log_user_id` (`user_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `audit_created_at` (`created_at`),
  ADD KEY `audit_entity` (`entity_type`,`entity_id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`class_id`),
  ADD KEY `fk_classes_class_teacher_id` (`class_teacher_id`);

--
-- Indexes for table `consents`
--
ALTER TABLE `consents`
  ADD PRIMARY KEY (`consent_id`),
  ADD KEY `fk_consents_parent_id` (`parent_id`),
  ADD KEY `fk_consents_student_id` (`student_id`);

--
-- Indexes for table `discussion_notes`
--
ALTER TABLE `discussion_notes`
  ADD PRIMARY KEY (`note_id`),
  ADD KEY `discussion_student_created` (`student_id`,`created_at`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`);

--
-- Indexes for table `fee_charges`
--
ALTER TABLE `fee_charges`
  ADD PRIMARY KEY (`charge_id`),
  ADD KEY `fee_charges_student_status` (`student_id`,`status`);

--
-- Indexes for table `fee_messages`
--
ALTER TABLE `fee_messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `fee_message_thread` (`thread_id`,`message_id`),
  ADD KEY `fee_message_parent` (`parent_id`,`student_id`,`created_at`),
  ADD KEY `fee_messages_student_fk` (`student_id`);

--
-- Indexes for table `fee_payments`
--
ALTER TABLE `fee_payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `uq_fee_payment_receipt` (`receipt_number`),
  ADD KEY `fee_payments_student_status` (`student_id`,`status`);

--
-- Indexes for table `mark_comments`
--
ALTER TABLE `mark_comments`
  ADD PRIMARY KEY (`comment_id`),
  ADD KEY `mark_comments_mark_created` (`mark_id`,`created_at`),
  ADD KEY `mark_comments_parent` (`parent_id`,`created_at`);

--
-- Indexes for table `meetings`
--
ALTER TABLE `meetings`
  ADD PRIMARY KEY (`meeting_id`),
  ADD KEY `fk_meetings_term_id` (`term_id`),
  ADD KEY `fk_meetings_class_id` (`class_id`);

--
-- Indexes for table `meeting_appointments`
--
ALTER TABLE `meeting_appointments`
  ADD PRIMARY KEY (`appointment_id`),
  ADD UNIQUE KEY `uq_teacher_meeting_slot` (`meeting_id`,`staff_id`,`slot_time`),
  ADD KEY `fk_meeting_appointments_parent_id` (`parent_id`),
  ADD KEY `fk_meeting_appointments_staff_id` (`staff_id`),
  ADD KEY `fk_meeting_appointments_student_id` (`student_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`);

--
-- Indexes for table `parents`
--
ALTER TABLE `parents`
  ADD PRIMARY KEY (`parent_id`),
  ADD UNIQUE KEY `phone` (`phone`),
  ADD UNIQUE KEY `national_id` (`national_id`);

--
-- Indexes for table `parent_accounts`
--
ALTER TABLE `parent_accounts`
  ADD PRIMARY KEY (`account_id`),
  ADD UNIQUE KEY `parent_id` (`parent_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `parent_api_tokens`
--
ALTER TABLE `parent_api_tokens`
  ADD PRIMARY KEY (`token_id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `idx_parent_token_lookup` (`token_hash`),
  ADD KEY `idx_parent_token_parent` (`parent_id`);

--
-- Indexes for table `parent_feedback`
--
ALTER TABLE `parent_feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `fk_parent_feedback_parent_id` (`parent_id`),
  ADD KEY `fk_parent_feedback_handled_by` (`handled_by`);

--
-- Indexes for table `parent_messages`
--
ALTER TABLE `parent_messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `fk_parent_messages_parent_id` (`parent_id`),
  ADD KEY `fk_parent_messages_staff_id` (`staff_id`),
  ADD KEY `fk_parent_messages_student_id` (`student_id`);

--
-- Indexes for table `parent_student_links`
--
ALTER TABLE `parent_student_links`
  ADD PRIMARY KEY (`link_id`),
  ADD UNIQUE KEY `uq_parent_student` (`parent_id`,`student_id`),
  ADD KEY `fk_parent_student_links_student_id` (`student_id`);

--
-- Indexes for table `school_terms`
--
ALTER TABLE `school_terms`
  ADD PRIMARY KEY (`term_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`),
  ADD UNIQUE KEY `staff_no` (`staff_no`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `admission_no` (`admission_no`),
  ADD UNIQUE KEY `uq_students_admission_number` (`admission_number`),
  ADD KEY `fk_students_class_id` (`class_id`);

--
-- Indexes for table `student_marks`
--
ALTER TABLE `student_marks`
  ADD PRIMARY KEY (`mark_id`),
  ADD KEY `student_marks_student_created` (`student_id`,`created_at`),
  ADD KEY `student_marks_term` (`term_id`);

--
-- Indexes for table `terms`
--
ALTER TABLE `terms`
  ADD PRIMARY KEY (`term_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `announcement_parents`
--
ALTER TABLE `announcement_parents`
  MODIFY `announcement_parent_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `api_tokens`
--
ALTER TABLE `api_tokens`
  MODIFY `token_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `attendance_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `log_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `audit_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=123;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `consents`
--
ALTER TABLE `consents`
  MODIFY `consent_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `discussion_notes`
--
ALTER TABLE `discussion_notes`
  MODIFY `note_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `fee_charges`
--
ALTER TABLE `fee_charges`
  MODIFY `charge_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `fee_messages`
--
ALTER TABLE `fee_messages`
  MODIFY `message_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `fee_payments`
--
ALTER TABLE `fee_payments`
  MODIFY `payment_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `mark_comments`
--
ALTER TABLE `mark_comments`
  MODIFY `comment_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `meetings`
--
ALTER TABLE `meetings`
  MODIFY `meeting_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `meeting_appointments`
--
ALTER TABLE `meeting_appointments`
  MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `parents`
--
ALTER TABLE `parents`
  MODIFY `parent_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `parent_accounts`
--
ALTER TABLE `parent_accounts`
  MODIFY `account_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `parent_api_tokens`
--
ALTER TABLE `parent_api_tokens`
  MODIFY `token_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `parent_feedback`
--
ALTER TABLE `parent_feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `parent_messages`
--
ALTER TABLE `parent_messages`
  MODIFY `message_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `parent_student_links`
--
ALTER TABLE `parent_student_links`
  MODIFY `link_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `school_terms`
--
ALTER TABLE `school_terms`
  MODIFY `term_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `staff_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `student_marks`
--
ALTER TABLE `student_marks`
  MODIFY `mark_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `terms`
--
ALTER TABLE `terms`
  MODIFY `term_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `fk_announcements_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`),
  ADD CONSTRAINT `fk_announcements_published_by` FOREIGN KEY (`published_by`) REFERENCES `staff` (`staff_id`);

--
-- Constraints for table `announcement_parents`
--
ALTER TABLE `announcement_parents`
  ADD CONSTRAINT `fk_ap_announcement` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`announcement_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ap_parent` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`term_id`) REFERENCES `terms` (`term_id`),
  ADD CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_log_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `fk_classes_class_teacher_id` FOREIGN KEY (`class_teacher_id`) REFERENCES `staff` (`staff_id`);

--
-- Constraints for table `consents`
--
ALTER TABLE `consents`
  ADD CONSTRAINT `fk_consents_parent_id` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`),
  ADD CONSTRAINT `fk_consents_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `fee_charges`
--
ALTER TABLE `fee_charges`
  ADD CONSTRAINT `fee_charges_student_fk` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `fee_messages`
--
ALTER TABLE `fee_messages`
  ADD CONSTRAINT `fee_messages_parent_fk` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`),
  ADD CONSTRAINT `fee_messages_student_fk` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `fee_payments`
--
ALTER TABLE `fee_payments`
  ADD CONSTRAINT `fee_payments_student_fk` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `meetings`
--
ALTER TABLE `meetings`
  ADD CONSTRAINT `fk_meetings_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`),
  ADD CONSTRAINT `fk_meetings_term_id` FOREIGN KEY (`term_id`) REFERENCES `terms` (`term_id`);

--
-- Constraints for table `meeting_appointments`
--
ALTER TABLE `meeting_appointments`
  ADD CONSTRAINT `fk_meeting_appointments_meeting_id` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`meeting_id`),
  ADD CONSTRAINT `fk_meeting_appointments_parent_id` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`),
  ADD CONSTRAINT `fk_meeting_appointments_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`),
  ADD CONSTRAINT `fk_meeting_appointments_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `parent_accounts`
--
ALTER TABLE `parent_accounts`
  ADD CONSTRAINT `fk_parent_accounts_parent_id` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`);

--
-- Constraints for table `parent_api_tokens`
--
ALTER TABLE `parent_api_tokens`
  ADD CONSTRAINT `fk_parent_api_tokens_parent` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`) ON DELETE CASCADE;

--
-- Constraints for table `parent_feedback`
--
ALTER TABLE `parent_feedback`
  ADD CONSTRAINT `fk_parent_feedback_handled_by` FOREIGN KEY (`handled_by`) REFERENCES `staff` (`staff_id`),
  ADD CONSTRAINT `fk_parent_feedback_parent_id` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`);

--
-- Constraints for table `parent_messages`
--
ALTER TABLE `parent_messages`
  ADD CONSTRAINT `fk_parent_messages_parent_id` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`),
  ADD CONSTRAINT `fk_parent_messages_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`),
  ADD CONSTRAINT `fk_parent_messages_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `parent_student_links`
--
ALTER TABLE `parent_student_links`
  ADD CONSTRAINT `fk_parent_student_links_parent_id` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`),
  ADD CONSTRAINT `fk_parent_student_links_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
