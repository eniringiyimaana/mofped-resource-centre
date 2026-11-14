-- XAMPP-Lite
-- version 8.5.5
-- https://xampplite.sf.net/
--
-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 22, 2026 at 08:02 AM
-- Server version: 11.4.10-MariaDB-log
-- PHP Version: 8.5.5

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mofped_resource_centre`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(2, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 09:06:53'),
(3, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 09:09:38'),
(4, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 10:08:09'),
(5, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 10:11:35'),
(6, 1, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-11 10:11:39'),
(7, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 10:12:35'),
(8, 1, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-11 10:14:36'),
(9, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 10:15:29'),
(10, 2, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-11 10:15:32'),
(11, 2, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 10:18:13'),
(12, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 10:29:41'),
(13, 2, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-11 10:29:47'),
(14, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 10:32:42'),
(15, 2, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-11 10:34:38'),
(16, 2, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 10:38:36'),
(17, 1, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-11 10:38:44'),
(18, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 11:20:49'),
(19, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-11 11:36:20'),
(20, 1, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-11 11:36:42'),
(21, 1, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-12 05:34:57'),
(22, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-12 05:39:45'),
(23, 1, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-12 05:40:01'),
(24, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-12 05:42:35'),
(25, 2, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-12 05:42:40'),
(26, 2, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-13 06:25:06'),
(27, 1, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-13 06:29:05'),
(28, 2, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-18 11:57:21'),
(29, 2, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-06-18 11:57:30'),
(30, 1, 'login', 'User logged in', '127.0.0.1', NULL, '2026-06-18 11:57:54'),
(31, 1, 'logout', 'User logged out', '127.0.0.1', NULL, '2026-07-12 10:05:16'),
(32, 1, 'login', 'User logged in', '127.0.0.1', NULL, '2026-07-12 10:05:48'),
(33, 1, 'login', 'User logged in', '127.0.0.1', NULL, '2026-07-22 06:34:00');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `content` text DEFAULT NULL,
  `announcement_type` enum('news','event','update','alert') DEFAULT 'news',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `content`, `announcement_type`, `start_date`, `end_date`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'New Budget Documents Available', 'The National Budget Framework Paper for 2024/2025 has been uploaded to the repository. Access it now from the Resources section.', 'update', '2026-06-11 11:19:32', '2026-07-11 11:19:32', 1, NULL, '2026-06-11 08:19:32', '2026-06-11 08:19:32'),
(2, 'System Maintenance Scheduled', 'The system will be offline for maintenance on Sunday, 2 AM to 5 AM EAT. We apologize for any inconvenience.', 'alert', '2026-06-18 11:19:32', '2026-06-19 11:19:32', 1, NULL, '2026-06-11 08:19:32', '2026-06-11 08:19:32'),
(3, 'User Training Workshop', 'Join our virtual training workshop on effective use of the Resource Centre on March 15, 2024 at 10:00 AM.', 'event', '2026-06-25 11:19:32', '2026-06-26 11:19:32', 1, NULL, '2026-06-11 08:19:32', '2026-06-11 08:19:32'),
(4, 'New Feature: Advanced Search', 'We have launched an improved search engine with better filters and faster results. Try it out today!', 'update', '2026-06-11 11:19:32', '2026-08-10 11:19:32', 1, NULL, '2026-06-11 08:19:32', '2026-06-11 08:19:32'),
(5, 'New Budget Documents Available', 'The National Budget Framework Paper for 2024/2025 has been uploaded to the repository. Access it now from the Resources section.', 'update', '2026-06-11 11:20:01', '2026-07-11 11:20:01', 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01'),
(6, 'System Maintenance Scheduled', 'The system will be offline for maintenance on Sunday, 2 AM to 5 AM EAT. We apologize for any inconvenience.', 'alert', '2026-06-18 11:20:01', '2026-06-19 11:20:01', 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01'),
(7, 'User Training Workshop', 'Join our virtual training workshop on effective use of the Resource Centre on March 15, 2024 at 10:00 AM.', 'event', '2026-06-25 11:20:01', '2026-06-26 11:20:01', 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01'),
(8, 'New Feature: Advanced Search', 'We have launched an improved search engine with better filters and faster results. Try it out today!', 'update', '2026-06-11 11:20:01', '2026-08-10 11:20:01', 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `table_name` varchar(100) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_data`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bookmarks`
--

CREATE TABLE `bookmarks` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `resource_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(100) DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `message` text NOT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` enum('unread','read','replied') DEFAULT 'unread',
  `replied_by` int(11) DEFAULT NULL,
  `reply_message` text DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `document_requests`
--

CREATE TABLE `document_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(200) DEFAULT NULL,
  `publication_year` year(4) DEFAULT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `urgency_level` enum('low','medium','high') DEFAULT 'medium',
  `status` enum('pending','approved','rejected','fulfilled') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_requests`
--

INSERT INTO `document_requests` (`id`, `user_id`, `title`, `author`, `publication_year`, `isbn`, `reason`, `urgency_level`, `status`, `approved_by`, `approved_at`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 'demo', 'demo', '2011', '94985764', 'demo', 'high', 'approved', 1, '2026-06-11 14:46:43', '', '2026-06-11 11:44:24', '2026-06-11 11:46:43');

-- --------------------------------------------------------

--
-- Table structure for table `downloads`
--

CREATE TABLE `downloads` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `resource_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `downloaded_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `downloads`
--

INSERT INTO `downloads` (`id`, `user_id`, `resource_id`, `ip_address`, `user_agent`, `downloaded_at`) VALUES
(1, 1, 17, '127.0.0.1', NULL, '2026-06-11 08:37:49'),
(2, 1, 17, '127.0.0.1', NULL, '2026-06-11 10:25:18');

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` int(11) NOT NULL,
  `question` text NOT NULL,
  `answer` text NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `helpful_count` int(11) DEFAULT 0,
  `not_helpful_count` int(11) DEFAULT 0,
  `view_count` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `question`, `answer`, `category`, `display_order`, `helpful_count`, `not_helpful_count`, `view_count`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'How do I create an account?', 'Click the \"Register\" button at the top right corner. Fill in your details including name, email, and create a password. You will receive a verification email to activate your account.', 'Account', 1, 0, 0, 0, 1, NULL, '2026-06-11 08:01:41', '2026-06-11 08:01:41'),
(2, 'How can I reset my password?', 'Click on \"Forgot Password\" on the login page. Enter your registered email address. You will receive a password reset link. Click the link and create a new password.', 'Account', 2, 0, 0, 0, 1, NULL, '2026-06-11 08:01:41', '2026-06-11 08:01:41'),
(3, 'What types of documents are available?', 'We offer budget documents, economic reports, policy papers, statistical abstracts, strategic plans, research reports, and various government publications.', 'Resources', 3, 0, 0, 0, 1, NULL, '2026-06-11 08:01:41', '2026-06-11 08:01:41'),
(4, 'How do I search for specific documents?', 'Use the search bar on the homepage or Resources page. You can search by title, author, keywords, or publication year. Use filters to narrow down results by category or document type.', 'Resources', 4, 0, 0, 0, 1, NULL, '2026-06-11 08:01:41', '2026-06-11 08:01:41'),
(5, 'Can I download documents for free?', 'Yes, all documents in the repository are free to download for registered users. Some documents may require librarian approval before download.', 'Downloads', 5, 0, 0, 0, 1, NULL, '2026-06-11 08:01:41', '2026-06-11 08:01:41'),
(6, 'What if a document I need is not available?', 'Use the \"Request Document\" feature to submit a request. Our librarians will try to locate the document and notify you when available.', 'Resources', 6, 0, 0, 0, 1, NULL, '2026-06-11 08:01:41', '2026-06-11 08:01:41'),
(7, 'Is technical support available?', 'Yes, contact our support team via email at support@mofped.go.ug or call +256 414 123456. Live chat is also available during business hours.', 'Support', 7, 0, 0, 0, 1, NULL, '2026-06-11 08:01:41', '2026-06-11 08:01:41'),
(8, 'How do I create an account?', 'Click the \"Register\" button at the top right corner. Fill in your details including name, email, and create a password. You will receive a verification email to activate your account.', 'Account', 1, 0, 0, 0, 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01'),
(9, 'How can I reset my password?', 'Click on \"Forgot Password\" on the login page. Enter your registered email address. You will receive a password reset link. Click the link and create a new password.', 'Account', 2, 0, 0, 0, 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01'),
(10, 'What types of documents are available?', 'We offer budget documents, economic reports, policy papers, statistical abstracts, strategic plans, research reports, and various government publications.', 'Resources', 3, 0, 0, 0, 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01'),
(11, 'How do I search for specific documents?', 'Use the search bar on the homepage or Resources page. You can search by title, author, keywords, or publication year. Use filters to narrow down results by category or document type.', 'Resources', 4, 0, 0, 0, 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01'),
(12, 'Can I download documents for free?', 'Yes, all documents in the repository are free to download for registered users. Some documents may require librarian approval before download.', 'Downloads', 5, 0, 0, 0, 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01'),
(13, 'What if a document I need is not available?', 'Use the \"Request Document\" feature to submit a request. Our librarians will try to locate the document and notify you when available.', 'Resources', 6, 0, 0, 0, 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01'),
(14, 'Is technical support available?', 'Yes, contact our support team via email at support@mofped.go.ug or call +256 414 123456. Live chat is also available during business hours.', 'Support', 7, 0, 0, 0, 1, NULL, '2026-06-11 08:20:01', '2026-06-11 08:20:01');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `feedback_type` enum('suggestion','complaint','rating','survey') DEFAULT 'rating',
  `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `admin_reply` text DEFAULT NULL,
  `status` enum('pending','reviewed','resolved') DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `replied_by` int(11) DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `user_id`, `feedback_type`, `rating`, `comment`, `admin_reply`, `status`, `reviewed_by`, `replied_by`, `replied_at`, `reviewed_at`, `created_at`) VALUES
(1, 1, 'rating', 5, 'demo', 'Thank you', 'resolved', 1, 1, '2026-06-11 14:23:16', '2026-06-11 14:26:33', '2026-06-11 11:22:56'),
(2, 1, 'rating', 5, 'demo', NULL, 'resolved', 1, NULL, NULL, '2026-06-11 14:24:42', '2026-06-11 11:23:25');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `message` text DEFAULT NULL,
  `notification_type` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `link` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resources`
--

CREATE TABLE `resources` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `author` varchar(200) DEFAULT NULL,
  `publisher` varchar(200) DEFAULT NULL,
  `publication_year` year(4) DEFAULT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `resource_type_id` int(11) DEFAULT 1,
  `file_path` varchar(500) DEFAULT NULL,
  `file_size` bigint(20) DEFAULT NULL,
  `thumbnail_path` varchar(500) DEFAULT NULL,
  `download_count` int(11) DEFAULT 0,
  `view_count` int(11) DEFAULT 0,
  `is_featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `requires_approval` tinyint(1) DEFAULT 0,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resources`
--

INSERT INTO `resources` (`id`, `title`, `slug`, `description`, `author`, `publisher`, `publication_year`, `isbn`, `category_id`, `resource_type_id`, `file_path`, `file_size`, `thumbnail_path`, `download_count`, `view_count`, `is_featured`, `is_active`, `requires_approval`, `uploaded_by`, `created_at`, `updated_at`) VALUES
(1, 'National Budget Framework Paper 2024/2025', 'budget-framework-2024', 'Comprehensive budget framework for fiscal year 2024/2025 outlining government spending priorities and revenue projections.', 'Ministry of Finance', NULL, '2024', NULL, 4, 1, NULL, NULL, NULL, 1250, 3452, 1, 1, 0, NULL, '2026-06-11 08:19:32', '2026-07-20 06:33:53'),
(2, 'Uganda Economic Update 2024', 'economic-update-2024', 'Latest economic performance analysis and outlook for Uganda\'s economy.', 'World Bank', NULL, '2024', NULL, 3, 1, NULL, NULL, NULL, 890, 2100, 1, 1, 0, NULL, '2026-06-11 08:19:32', '2026-06-11 08:19:32'),
(3, 'National Development Plan IV', 'ndp-iv', 'Fourth National Development Plan 2025-2030 focusing on wealth creation and employment.', 'National Planning Authority', NULL, '2024', NULL, 2, 1, NULL, NULL, NULL, 2340, 5670, 1, 1, 0, NULL, '2026-06-11 08:19:32', '2026-06-11 08:19:32'),
(4, 'Statistical Abstract 2023', 'statistical-abstract-2023', 'Annual statistical digest of Uganda with comprehensive data and analysis.', 'Uganda Bureau of Statistics', NULL, '2023', NULL, 7, 1, NULL, NULL, NULL, 3450, 7894, 1, 1, 0, NULL, '2026-06-11 08:19:32', '2026-07-12 09:59:39'),
(5, 'Monetary Policy Statement 2024', 'monetary-policy-2024', 'Central bank monetary policy framework and interest rate decisions.', 'Bank of Uganda', NULL, '2024', NULL, 1, 1, NULL, NULL, NULL, 567, 1234, 0, 1, 0, NULL, '2026-06-11 08:19:32', '2026-06-11 08:19:32'),
(6, 'Public Finance Management Report', 'pfm-report-2023', 'Assessment of public financial management systems and reforms.', 'Ministry of Finance', NULL, '2023', NULL, 1, 1, NULL, NULL, NULL, 890, 2100, 0, 1, 0, NULL, '2026-06-11 08:19:32', '2026-06-11 08:19:32'),
(7, 'Uganda Vision 2040', 'uganda-vision-2040', 'National long-term development strategy document.', 'National Planning Authority', NULL, '2023', NULL, 6, 1, NULL, NULL, NULL, 4560, 8902, 1, 1, 0, NULL, '2026-06-11 08:19:32', '2026-07-12 09:59:52'),
(8, 'Sector Budget Performance Report', 'sector-budget-2023', 'Analysis of sector budget performance and outcomes.', 'Ministry of Finance', NULL, '2023', NULL, 4, 1, NULL, NULL, NULL, 345, 892, 0, 1, 0, NULL, '2026-06-11 08:19:32', '2026-07-20 06:33:59'),
(17, 'demo', 'demo', 'demo', 'demo', NULL, '2026', NULL, 1, 1, '1781166937_Certificate_pdf', NULL, NULL, 2, 3, 0, 1, 0, 1, '2026-06-11 08:35:37', '2026-06-11 10:25:18');

-- --------------------------------------------------------

--
-- Table structure for table `resource_categories`
--

CREATE TABLE `resource_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `icon_class` varchar(50) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resource_categories`
--

INSERT INTO `resource_categories` (`id`, `name`, `slug`, `description`, `display_order`, `icon_class`, `parent_id`, `is_active`, `created_at`) VALUES
(1, 'Finance', 'finance', 'Financial documents and reports', 1, NULL, NULL, 1, '2026-06-11 07:16:04'),
(2, 'Planning', 'planning', 'Planning documents and strategies', 2, NULL, NULL, 1, '2026-06-11 07:16:04'),
(3, 'Economic Development', 'economic-development', 'Economic development reports', 3, NULL, NULL, 1, '2026-06-11 07:16:04'),
(4, 'Budget Documents', 'budget-documents', 'Annual budget documents', 4, NULL, NULL, 1, '2026-06-11 07:16:04'),
(5, 'Research Reports', 'research-reports', 'Research publications', 5, NULL, NULL, 1, '2026-06-11 07:16:04'),
(6, 'Strategic Plans', 'strategic-plans', 'Strategic planning documents', 6, NULL, NULL, 1, '2026-06-11 07:16:04'),
(7, 'Statistical Abstracts', 'statistical-abstracts', 'Statistical data and abstracts', 7, NULL, NULL, 1, '2026-06-11 07:16:04'),
(8, 'Policy Documents', 'policy-documents', 'Government policy papers', 8, NULL, NULL, 1, '2026-06-11 07:16:04');

-- --------------------------------------------------------

--
-- Table structure for table `resource_types`
--

CREATE TABLE `resource_types` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `extension` varchar(50) DEFAULT NULL,
  `mime_type` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resource_types`
--

INSERT INTO `resource_types` (`id`, `name`, `extension`, `mime_type`) VALUES
(1, 'PDF', 'pdf', 'application/pdf'),
(2, 'Word Document', 'doc,docx', 'application/msword'),
(3, 'Excel Spreadsheet', 'xls,xlsx', 'application/vnd.ms-excel'),
(4, 'PowerPoint', 'ppt,pptx', 'application/vnd.ms-powerpoint'),
(5, 'Image', 'jpg,jpeg,png,gif', 'image/jpeg'),
(6, 'Video', 'mp4,avi,mkv', 'video/mp4');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'visitor', 'Default visitor role', '2026-06-11 07:16:04'),
(2, 'registered_user', 'Registered library user', '2026-06-11 07:16:04'),
(3, 'librarian', 'Librarian staff member', '2026-06-11 07:16:04'),
(4, 'administrator', 'System administrator', '2026-06-11 07:16:04');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `user_email` varchar(100) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `category` enum('technical','account','download','search','request','other') DEFAULT 'other',
  `message` text NOT NULL,
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `status` enum('open','in_progress','closed') DEFAULT 'open',
  `admin_reply` text DEFAULT NULL,
  `replied_by` int(11) DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `support_tickets`
--

INSERT INTO `support_tickets` (`id`, `user_id`, `user_name`, `user_email`, `subject`, `category`, `message`, `priority`, `status`, `admin_reply`, `replied_by`, `replied_at`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, NULL, 'Cannot download PDF files', 'technical', 'When I try to download budget documents, I get an error message. Please help.', 'high', 'in_progress', 'Noted', 1, '2026-06-12 08:37:08', '2026-06-11 12:14:09', '2026-06-12 05:37:08'),
(2, 2, NULL, NULL, 'How to reset password?', 'account', 'I forgot my password and cannot login. Need assistance resetting it.', 'high', 'in_progress', NULL, NULL, NULL, '2026-06-11 12:14:09', '2026-06-11 12:14:09'),
(3, NULL, 'Jane Doe', 'jane@example.com', 'Document request status', 'request', 'I requested a document last week but haven\'t received any update.', 'medium', 'open', NULL, NULL, NULL, '2026-06-11 12:14:09', '2026-06-11 12:14:09'),
(4, 1, NULL, NULL, 'Search not working properly', 'search', 'The search feature doesn\'t return results for older documents.', 'low', 'closed', NULL, NULL, NULL, '2026-06-11 12:14:09', '2026-06-11 12:14:09'),
(5, 1, 'Guest', '', 'Re: volunteer', 'account', 'Demo', 'high', 'in_progress', 'okay', 1, '2026-06-11 15:33:36', '2026-06-11 12:32:43', '2026-06-12 05:36:34');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('text','number','boolean','json') DEFAULT 'text',
  `description` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `description`, `updated_at`) VALUES
(1, 'site_name', 'MoFPED Resource Centre', 'text', 'Website name', '2026-06-11 08:19:32'),
(2, 'site_description', 'Ministry of Finance Resource Centre', 'text', 'Site description', '2026-06-11 08:19:32'),
(3, 'items_per_page', '12', 'number', 'Resources per page', '2026-06-11 08:19:32'),
(4, 'max_upload_size', '10485760', 'number', 'Max file upload size in bytes', '2026-06-11 08:19:32'),
(5, 'allowed_file_types', 'pdf,doc,docx,xls,xlsx', 'text', 'Allowed file extensions', '2026-06-11 08:19:32'),
(6, 'maintenance_mode', 'false', 'boolean', 'Maintenance mode status', '2026-06-11 08:19:32'),
(7, 'email_notifications', 'true', 'boolean', 'Enable email notifications', '2026-06-11 08:19:32'),
(8, 'contact_email', 'resource@mofped.go.ug', 'text', 'Contact email address', '2026-06-11 12:32:07');

-- --------------------------------------------------------

--
-- Table structure for table `tutorials`
--

CREATE TABLE `tutorials` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `content` text DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `tutorial_type` enum('text','video','pdf') DEFAULT 'text',
  `file_path` varchar(500) DEFAULT NULL,
  `duration` varchar(20) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tutorials`
--

INSERT INTO `tutorials` (`id`, `title`, `slug`, `description`, `content`, `video_url`, `tutorial_type`, `file_path`, `duration`, `display_order`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Getting Started with the Resource Centre', 'getting-started', 'Learn how to navigate and use the basic features of the Resource Centre.', '', '', 'text', '', '', 1, 1, NULL, '2026-06-11 08:19:32', '2026-06-11 09:21:28'),
(2, 'How to Search Effectively', 'effective-search', 'Advanced search techniques to find exactly what you need.', '', '', 'text', '', '', 2, 1, NULL, '2026-06-11 08:19:32', '2026-06-11 09:21:28'),
(3, 'Managing Your Account', 'account-management', 'Learn how to update your profile, change password, and manage settings.', 'This tutorial will guide you through managing your account settings, updating your profile information, changing your password, and configuring notification preferences.', '', 'text', '', '', 3, 1, NULL, '2026-06-11 08:19:32', '2026-06-11 09:21:28'),
(4, 'demo', 'demo', 'demo', 'demo', '', 'text', '', '1 minute read', 1, 1, 1, '2026-06-11 09:11:57', '2026-06-11 09:11:57');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `role_id` int(11) DEFAULT 2,
  `is_active` tinyint(1) DEFAULT 1,
  `email_verified` tinyint(1) DEFAULT 0,
  `verification_token` varchar(255) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `full_name`, `phone`, `department`, `role_id`, `is_active`, `email_verified`, `verification_token`, `reset_token`, `reset_token_expiry`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@mofped.go.ug', '$2y$12$17uNddLYi7llwIH.4gYmMuuSlrb256Krn8AR93BsGchmKz5AJgOXK', 'System Administrator', NULL, NULL, 4, 1, 1, NULL, NULL, NULL, '2026-07-22 09:34:00', '2026-06-11 08:22:07', '2026-07-22 06:34:00'),
(2, 'emma', 'demo@account.org', '$2y$12$sY5KfnqB01of1QwKtz99outXRkvVYT9rZgXPgNhWNIpdmtcm2O726', 'Emma Loic', NULL, NULL, 1, 1, 1, NULL, NULL, NULL, '2026-06-18 14:57:21', '2026-06-11 10:15:20', '2026-06-18 11:57:21');

-- --------------------------------------------------------

--
-- Table structure for table `user_manuals`
--

CREATE TABLE `user_manuals` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` varchar(50) DEFAULT NULL,
  `version` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `download_count` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_manuals`
--

INSERT INTO `user_manuals` (`id`, `title`, `description`, `file_path`, `file_size`, `version`, `is_active`, `display_order`, `download_count`, `created_by`, `created_at`, `updated_at`) VALUES
(3, 'User Manual Luganda Version', 'User Manual Luganda Version', '1784702547_agatabo_k_omukozesa_pdf', '33.78 KB', '1.0', 1, 1, 1, 1, '2026-07-22 06:42:27', '2026-07-22 06:42:41'),
(4, 'User Guide - MoFPED Resource Centre English Version', 'User Guide - MoFPED Resource Centre English Version', '1784702928_User_Guide___MoFPED_Resource_Centre_English_Version_pdf', '349.71 KB', '1.0', 1, 1, 1, 1, '2026-07-22 06:48:48', '2026-07-22 07:01:24');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_dates` (`start_date`,`end_date`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_action` (`user_id`,`action`);

--
-- Indexes for table `bookmarks`
--
ALTER TABLE `bookmarks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_bookmark` (`user_id`,`resource_id`),
  ADD KEY `resource_id` (`resource_id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_session` (`session_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `replied_by` (`replied_by`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `document_requests`
--
ALTER TABLE `document_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `downloads`
--
ALTER TABLE `downloads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_resource` (`resource_id`),
  ADD KEY `idx_date` (`downloaded_at`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_active` (`is_active`);
ALTER TABLE `faqs` ADD FULLTEXT KEY `idx_search` (`question`,`answer`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `resources`
--
ALTER TABLE `resources`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `uploaded_by` (`uploaded_by`),
  ADD KEY `idx_category` (`category_id`),
  ADD KEY `idx_year` (`publication_year`),
  ADD KEY `idx_active` (`is_active`);
ALTER TABLE `resources` ADD FULLTEXT KEY `idx_search` (`title`,`description`,`author`);

--
-- Indexes for table `resource_categories`
--
ALTER TABLE `resource_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Indexes for table `resource_types`
--
ALTER TABLE `resource_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_priority` (`priority`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `tutorials`
--
ALTER TABLE `tutorials`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_username` (`username`);

--
-- Indexes for table `user_manuals`
--
ALTER TABLE `user_manuals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_order` (`display_order`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bookmarks`
--
ALTER TABLE `bookmarks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `document_requests`
--
ALTER TABLE `document_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `downloads`
--
ALTER TABLE `downloads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resources`
--
ALTER TABLE `resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `resource_categories`
--
ALTER TABLE `resource_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `resource_types`
--
ALTER TABLE `resource_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `tutorials`
--
ALTER TABLE `tutorials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `user_manuals`
--
ALTER TABLE `user_manuals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bookmarks`
--
ALTER TABLE `bookmarks`
  ADD CONSTRAINT `bookmarks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookmarks_ibfk_2` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD CONSTRAINT `contact_messages_ibfk_1` FOREIGN KEY (`replied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `document_requests`
--
ALTER TABLE `document_requests`
  ADD CONSTRAINT `document_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `document_requests_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `downloads`
--
ALTER TABLE `downloads`
  ADD CONSTRAINT `downloads_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `downloads_ibfk_2` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `resources`
--
ALTER TABLE `resources`
  ADD CONSTRAINT `resources_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `resource_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `resources_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `resource_categories`
--
ALTER TABLE `resource_categories`
  ADD CONSTRAINT `resource_categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `resource_categories` (`id`);

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  ADD CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`);

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `support_tickets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `tutorials`
--
ALTER TABLE `tutorials`
  ADD CONSTRAINT `tutorials_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `user_manuals`
--
ALTER TABLE `user_manuals`
  ADD CONSTRAINT `user_manuals_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
