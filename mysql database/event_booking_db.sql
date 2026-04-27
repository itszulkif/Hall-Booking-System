-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 27, 2026 at 01:17 PM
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
-- Database: `event_booking_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `add_ons`
--

CREATE TABLE `add_ons` (
  `id` int(11) NOT NULL,
  `service_category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `add_ons`
--

INSERT INTO `add_ons` (`id`, `service_category_id`, `name`, `description`, `price`, `sort_order`) VALUES
(11, 9, 'Drone Coverage', 'Aerial cinematic shots of the venue', 15000.00, 1),
(12, 9, '2-Camera Setup', 'One for stage, one for guests', 25000.00, 2),
(13, 9, 'Highlight Video', '3-5 minute cinematic event summary', 10000.00, 3),
(16, 11, 'fsfsfasf', 'asf', 1110.00, 10);

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('super_admin','venue_partner') NOT NULL DEFAULT 'super_admin',
  `venue_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password_hash`, `role`, `venue_id`) VALUES
(1, 'admin', '$2y$10$yqC.f9AEfXMq3RPrVPVMHe6gn9IisfBWBjek/lfAUfrpDvYONo7lC', 'super_admin', NULL),
(5, 'sheraz', '$2y$10$qgkZMXwchmSTvwu8oHWSkexau86p26TX9IHPeW/P8KVHjQgV6zB5G', 'venue_partner', 17),
(7, 'redrose', '$2y$10$doVy20.NQK/bNVn6T.K4vu7cxmBDrbq06iW91P4o94XYwvAjkckDq', 'venue_partner', 18),
(8, 'alsafa', '$2y$10$ltO4CXJEK61cerVoyOEHmuoTpKrvE1u8JZfGJ8fYcc9mrPiVBOb82', 'venue_partner', 17);

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `event_end_date` date DEFAULT NULL,
  `booking_time` time NOT NULL,
  `guest_count` int(11) NOT NULL,
  `venue_id` int(11) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `advance_payment` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_type` varchar(20) DEFAULT NULL,
  `discount_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `contact_name` varchar(255) NOT NULL,
  `contact_email` varchar(255) NOT NULL,
  `contact_phone` varchar(50) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT 'pending|confirmed|cancelled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `category_id`, `booking_date`, `event_end_date`, `booking_time`, `guest_count`, `venue_id`, `total_price`, `advance_payment`, `discount_type`, `discount_value`, `discount_amount`, `contact_name`, `contact_email`, `contact_phone`, `status`, `created_at`) VALUES
(16, 13, '2026-04-30', '2026-04-30', '09:00:00', 50, 21, 215000.00, 0.00, NULL, 0.00, 0.00, 'kamal', 'kamal@gmail.com', '234434423', 'completed', '2026-04-23 12:01:26'),
(20, 15, '2026-04-24', '2026-04-24', '09:00:00', 50, 21, 200000.00, 0.00, NULL, 0.00, 0.00, 'kamal', 'kamal@gmail.com', '234434423', 'pending', '2026-04-23 13:24:07'),
(21, 12, '2026-04-25', '2026-04-25', '09:00:00', 50, 18, 50000.00, 0.00, NULL, 0.00, 0.00, 'booking test', 'bok@gmail.com', '23423434', 'confirmed', '2026-04-24 08:51:01'),
(22, 12, '2026-04-25', '2026-04-25', '17:00:00', 50, 18, 40000.00, 2220.00, 'percent', 20.00, 10000.00, 'asif', 'asif@gmail.com', '23423443', 'confirmed', '2026-04-24 08:52:10'),
(23, 12, '2026-04-30', '2026-04-30', '09:00:00', 50, 17, 84000.00, 220.00, 'percent', 20.00, 21000.00, 'asif', 'asif@gmail.com', '23423443', 'in_progress', '2026-04-24 08:59:59'),
(24, 25, '2026-04-25', '2026-04-25', '09:00:00', 100, 17, 105000.00, 0.00, NULL, 0.00, 0.00, 'alsafa', 'alsafa@booking.local', 'Staff account', 'pending', '2026-04-24 09:03:59'),
(25, 12, '2026-04-30', '2026-04-30', '09:00:00', 50, 21, 215000.00, 0.00, NULL, 0.00, 0.00, 'asif', 'asif@gmail.com', '23423443', 'pending', '2026-04-24 10:26:39');

-- --------------------------------------------------------

--
-- Table structure for table `booking_add_ons`
--

CREATE TABLE `booking_add_ons` (
  `booking_id` int(11) NOT NULL,
  `add_on_id` int(11) NOT NULL,
  `price_applied` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_add_ons`
--

INSERT INTO `booking_add_ons` (`booking_id`, `add_on_id`, `price_applied`) VALUES
(16, 11, 15000.00),
(23, 11, 15000.00),
(23, 13, 10000.00),
(24, 11, 15000.00),
(24, 13, 10000.00),
(25, 11, 15000.00);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `image_path` varchar(512) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `icon`, `image_path`) VALUES
(12, 'Weddings', 'asfdfdfsd', NULL, NULL),
(13, 'Birthday Parties', 'asfsfdf', NULL, NULL),
(14, 'Anniversaries', 'asff', NULL, NULL),
(15, 'Engagements', 'asffdf', NULL, NULL),
(16, 'Baby Showers', 'asfdfdf', NULL, NULL),
(17, 'Graduation Parties', 'asffsd', NULL, NULL),
(18, 'Conferences & Seminars', 'safsdf', NULL, NULL),
(19, 'Product Launches', 'asff', NULL, NULL),
(20, 'Annual General Meetings (AGMs)', 'asfsfdf', NULL, NULL),
(21, 'Corporate Dinners/Galas', 'asfsfd', NULL, NULL),
(22, 'Workshops & Training', 'asfdffs', NULL, NULL),
(23, 'Religious Ceremonies', 'safsdfda', NULL, NULL),
(24, 'Fundraisers & Charity Balls', 'asffdfs', NULL, NULL),
(25, 'Holiday Parties', 'asfdf', NULL, NULL),
(27, 'Art Exhibitions or Fashion Shows', 'qwrerqwrere', NULL, NULL),
(28, 'Music & Talent Shows', 'radafsdfsa', NULL, 'uploads/categories/category_5a4907cdbded6f1d_1776944804.jpg'),
(29, 'Uncategorized', 'Fallback category for deleted main categories.', NULL, NULL),
(30, 'Proms & School Formals', 'sffsfdf', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `service_categories`
--

CREATE TABLE `service_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_categories`
--

INSERT INTO `service_categories` (`id`, `name`, `description`, `sort_order`) VALUES
(7, 'Catering', '', 2),
(9, 'Photography', '', 10),
(11, 'afsdff', 'asfd', 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `created_at`) VALUES
(1, 'Muhammad Zulkif', '2001@gmail.com', NULL, '$2y$10$KUfSqKdASA5aD4m2aqhWluLpcP0TVeNm5Qhi62KiMO7b39C9SwRky', '2026-04-06 15:56:26'),
(2, 'Test User', 'testuser_1775496077@example.com', '+1-555-0000', '$2y$10$Pp0xZMkSUcNi4NdrEyFcY.6Kswn29cL6DObgA.1RNqulr0Gz1uqRq', '2026-04-06 17:21:17'),
(3, 'Test User', 'testuser_1775496110_b@example.com', '+1-555-0000', '$2y$10$PfJoQMXSWwBY6H1jNphGx.eQQOJ.svmGOKEBrJVT0Lwq.PXyWx9Yq', '2026-04-06 17:21:50'),
(4, 'Test User', 'testuser_1775496134_b@example.com', '+1-555-0000', '$2y$10$ayH40mossarr/wOWOgsgvunUbzNUZaGEIJSZGRIYoBsKcqDInnBW2', '2026-04-06 17:22:14'),
(5, 'Test User', 'testuser_1775496296_c@example.com', '+1-555-0000', '$2y$10$Cy2W9rcRyWPPtv2EmetSMO/c8OhxlesK8pSvKJg32HVTzPgGBmWEy', '2026-04-06 17:24:57'),
(6, 'john', 'john@gmail.com', NULL, '$2y$10$ntGicE4Ca4JR551rdAwctOiicUW6223S1.GUlk9.SlqqqbkVwikQK', '2026-04-08 09:44:06'),
(7, 'shahzad', 'shahzad@gmail.com', '42343', '$2y$10$3ut29IOzx26vDdVuSo0u4eFGSjerBDQqyiANA/03HUpsFUx8Tb1DK', '2026-04-13 11:40:12'),
(8, 'kamal', 'kamal@gmail.com', '234434423', '$2y$10$q.Dnu4qYQK7I0ZUuHfm45Oieg2alTMBurUaIGvWm.xX/w4gOw9ssW', '2026-04-23 11:29:04'),
(9, 'booking test', 'bok@gmail.com', '23423434', '$2y$10$BTLwruJLVuh5ycnAolEHue6Vn39xsZ9n2POS3ZAI9GniZ6rpg1pi.', '2026-04-24 08:50:24'),
(10, 'asif', 'asif@gmail.com', '23423443', '$2y$10$NgRicPAENx54DRD21iCtZ.zTkEui8CX.2MSxEvzALuZENbVSsfjqe', '2026-04-24 08:51:45');

-- --------------------------------------------------------

--
-- Table structure for table `venues`
--

CREATE TABLE `venues` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `capacity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `video_url` varchar(512) DEFAULT NULL,
  `featured_image` varchar(512) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `map_embed` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venues`
--

INSERT INTO `venues` (`id`, `category_id`, `name`, `description`, `capacity`, `price`, `video_url`, `featured_image`, `address`, `map_embed`, `is_active`) VALUES
(17, 12, 'Al-SAFA', 'It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout. The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using \'Content here, content here\', making it look like readable English. Many desktop publishing packages and web page editors now use Lorem Ipsum as their default model text, and a search for \'lorem ipsum\' will uncover many web sites still in their infancy. Various versions have evolved over the years, sometimes by accident, sometimes on purpose (injected humour and the like).\r\n\r\n', 2500, 80000.00, 'https://www.youtube.com/watch?v=yLhoYkk5XCA', 'uploads/venues/featured_69d6377146c2a_1775646577.jpg', 'Faisal Colony, Near City Railway Station Peshawar, Peshawar City', '<iframe src=\"https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d6128.48517651935!2d71.59215906580026!3d34.01776878259373!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x38d93d55ea1fbd69%3A0xc0d849323cad513e!2sSAFA%20ROYAL%20WEDDING%20HALL!5e0!3m2!1sen!2s!4v1775646375613!5m2!1sen!2s\" width=\"600\" height=\"450\" style=\"border:0;\" allowfullscreen=\"\" loading=\"lazy\" referrerpolicy=\"no-referrer-when-downgrade\"></iframe>', 1),
(18, 14, 'RED ROSE', 'It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout. The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using \'Content here, content here\', making it look like readable English. Many desktop publishing packages and web page editors now use Lorem Ipsum as their default model text, and a search for \'lorem ipsum\' will uncover many web sites still in their infancy. Various versions have evolved over the years, sometimes by accident, sometimes on purpose (injected humour and the like).\r\n\r\n', 1000, 50000.00, 'https://www.youtube.com/shorts/QIRsAlhT7Cw', 'uploads/venues/featured_69d638a7727be_1775646887.png', 'Opposite to City Railway Station Peshawar, Peshawar city', '<iframe src=\"https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3306.975933492441!2d71.5859267!3d34.0188287!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x38d93d1e44c9e051%3A0x69dad5ed83193df8!2sNew%20Red%20Rose%20Wedding%20Hall!5e0!3m2!1sen!2s!4v1775646766287!5m2!1sen!2s\" width=\"600\" height=\"450\" style=\"border:0;\" allowfullscreen=\"\" loading=\"lazy\" referrerpolicy=\"no-referrer-when-downgrade\"></iframe>', 1),
(21, 12, 'EDEN MARQUEE', 'It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout. The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using \'Content here, content here\', making it look like readable English. Many desktop publishing packages and web page editors now use Lorem Ipsum as their default model text, and a search for \'lorem ipsum\' will uncover many web sites still in their infancy. Various versions have evolved over the years, sometimes by accident, sometimes on purpose (injected humour and the like).\r\n\r\n', 3000, 200000.00, 'https://www.youtube.com/watch?v=LWDSE8kwJ7g', 'uploads/venues/featured_69d63aafea00a_1775647407.jpg', 'Near Kabotar Chowk on Opposite site of Gelani Mart Peshawar city', '<iframe src=\"https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3306.4760152863246!2d71.6086366!3d34.0316586!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x38d93d003be1784d%3A0x243b7e3c28cd4375!2sEden%20Marquee!5e0!3m2!1sen!2s!4v1775647305214!5m2!1sen!2s\" width=\"600\" height=\"450\" style=\"border:0;\" allowfullscreen=\"\" loading=\"lazy\" referrerpolicy=\"no-referrer-when-downgrade\"></iframe>', 1);

-- --------------------------------------------------------

--
-- Table structure for table `venue_add_ons`
--

CREATE TABLE `venue_add_ons` (
  `id` int(11) NOT NULL,
  `venue_id` int(11) NOT NULL,
  `add_on_id` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venue_add_ons`
--

INSERT INTO `venue_add_ons` (`id`, `venue_id`, `add_on_id`, `price`) VALUES
(70, 17, 13, 10000.00),
(71, 17, 11, 15000.00),
(74, 21, 11, 15000.00);

-- --------------------------------------------------------

--
-- Table structure for table `venue_event_categories`
--

CREATE TABLE `venue_event_categories` (
  `venue_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venue_event_categories`
--

INSERT INTO `venue_event_categories` (`venue_id`, `category_id`) VALUES
(17, 12),
(17, 15),
(18, 12),
(18, 13),
(18, 14),
(21, 12),
(21, 13),
(21, 15),
(21, 23),
(21, 28);

-- --------------------------------------------------------

--
-- Table structure for table `venue_images`
--

CREATE TABLE `venue_images` (
  `id` int(11) NOT NULL,
  `venue_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `venue_service_categories`
--

CREATE TABLE `venue_service_categories` (
  `venue_id` int(11) NOT NULL,
  `service_category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venue_service_categories`
--

INSERT INTO `venue_service_categories` (`venue_id`, `service_category_id`) VALUES
(17, 7),
(17, 9),
(18, 7),
(21, 7),
(21, 9);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `add_ons`
--
ALTER TABLE `add_ons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_category_id` (`service_category_id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `venue_id` (`venue_id`);

--
-- Indexes for table `booking_add_ons`
--
ALTER TABLE `booking_add_ons`
  ADD PRIMARY KEY (`booking_id`,`add_on_id`),
  ADD KEY `add_on_id` (`add_on_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `service_categories`
--
ALTER TABLE `service_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `venues`
--
ALTER TABLE `venues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `venue_add_ons`
--
ALTER TABLE `venue_add_ons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_venue_addon` (`venue_id`,`add_on_id`),
  ADD KEY `add_on_id` (`add_on_id`);

--
-- Indexes for table `venue_event_categories`
--
ALTER TABLE `venue_event_categories`
  ADD PRIMARY KEY (`venue_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `venue_images`
--
ALTER TABLE `venue_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `venue_id` (`venue_id`);

--
-- Indexes for table `venue_service_categories`
--
ALTER TABLE `venue_service_categories`
  ADD PRIMARY KEY (`venue_id`,`service_category_id`),
  ADD KEY `service_category_id` (`service_category_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `add_ons`
--
ALTER TABLE `add_ons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `service_categories`
--
ALTER TABLE `service_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `venues`
--
ALTER TABLE `venues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `venue_add_ons`
--
ALTER TABLE `venue_add_ons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT for table `venue_images`
--
ALTER TABLE `venue_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `add_ons`
--
ALTER TABLE `add_ons`
  ADD CONSTRAINT `add_ons_ibfk_1` FOREIGN KEY (`service_category_id`) REFERENCES `service_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `booking_add_ons`
--
ALTER TABLE `booking_add_ons`
  ADD CONSTRAINT `booking_add_ons_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_add_ons_ibfk_2` FOREIGN KEY (`add_on_id`) REFERENCES `add_ons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `venues`
--
ALTER TABLE `venues`
  ADD CONSTRAINT `venues_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `venue_add_ons`
--
ALTER TABLE `venue_add_ons`
  ADD CONSTRAINT `venue_add_ons_ibfk_1` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `venue_add_ons_ibfk_2` FOREIGN KEY (`add_on_id`) REFERENCES `add_ons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `venue_event_categories`
--
ALTER TABLE `venue_event_categories`
  ADD CONSTRAINT `venue_event_categories_ibfk_1` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `venue_event_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `venue_images`
--
ALTER TABLE `venue_images`
  ADD CONSTRAINT `venue_images_ibfk_1` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `venue_service_categories`
--
ALTER TABLE `venue_service_categories`
  ADD CONSTRAINT `venue_service_categories_ibfk_1` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `venue_service_categories_ibfk_2` FOREIGN KEY (`service_category_id`) REFERENCES `service_categories` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
