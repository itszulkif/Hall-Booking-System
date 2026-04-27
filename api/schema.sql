CREATE DATABASE IF NOT EXISTS `event_booking_db`;
USE `event_booking_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `booking_add_ons`;
DROP TABLE IF EXISTS `booking_services`;
DROP TABLE IF EXISTS `venue_add_ons`;
DROP TABLE IF EXISTS `venue_service_categories`;
DROP TABLE IF EXISTS `venue_services`;
DROP TABLE IF EXISTS `add_ons`;
DROP TABLE IF EXISTS `service_categories`;
DROP TABLE IF EXISTS `services`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `venue_images`;
DROP TABLE IF EXISTS `venues`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `admins`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('super_admin','venue_partner') NOT NULL DEFAULT 'super_admin',
    `venue_id` INT NULL
);

CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `image_path` VARCHAR(512) DEFAULT NULL
);

CREATE TABLE `venues` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `capacity` INT NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    `video_url` VARCHAR(512) DEFAULT NULL,
    `featured_image` VARCHAR(512) DEFAULT NULL,
    `address` TEXT,
    `map_embed` TEXT,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
);

CREATE TABLE `venue_images` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `venue_id` INT NOT NULL,
    `image_path` VARCHAR(512) NOT NULL,
    FOREIGN KEY (`venue_id`) REFERENCES `venues`(`id`) ON DELETE CASCADE
);

CREATE TABLE `service_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `sort_order` INT NOT NULL DEFAULT 0
);

CREATE TABLE `add_ons` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `service_category_id` INT NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `price` DECIMAL(10, 2) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    FOREIGN KEY (`service_category_id`) REFERENCES `service_categories`(`id`) ON DELETE CASCADE
);

CREATE TABLE `venue_service_categories` (
    `venue_id` INT NOT NULL,
    `service_category_id` INT NOT NULL,
    PRIMARY KEY (`venue_id`, `service_category_id`),
    FOREIGN KEY (`venue_id`) REFERENCES `venues`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`service_category_id`) REFERENCES `service_categories`(`id`) ON DELETE CASCADE
);

CREATE TABLE `venue_add_ons` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `venue_id` INT NOT NULL,
    `add_on_id` INT NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    UNIQUE KEY `uq_venue_addon` (`venue_id`, `add_on_id`),
    FOREIGN KEY (`venue_id`) REFERENCES `venues`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`add_on_id`) REFERENCES `add_ons`(`id`) ON DELETE CASCADE
);

CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `phone` VARCHAR(40) DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE `bookings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `category_id` INT NOT NULL,
    `booking_date` DATE NOT NULL,
    `event_end_date` DATE DEFAULT NULL,
    `booking_time` TIME NOT NULL,
    `guest_count` INT NOT NULL,
    `venue_id` INT NOT NULL,
    `total_price` DECIMAL(10, 2) NOT NULL,
    `contact_name` VARCHAR(255) NOT NULL,
    `contact_email` VARCHAR(255) NOT NULL,
    `contact_phone` VARCHAR(50) NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'pending' COMMENT 'pending|confirmed|cancelled',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`venue_id`) REFERENCES `venues`(`id`) ON DELETE CASCADE
);

CREATE TABLE `booking_add_ons` (
    `booking_id` INT NOT NULL,
    `add_on_id` INT NOT NULL,
    `price_applied` DECIMAL(10, 2) NOT NULL,
    PRIMARY KEY (`booking_id`, `add_on_id`),
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`add_on_id`) REFERENCES `add_ons`(`id`) ON DELETE CASCADE
);

INSERT INTO `admins` (`username`, `password_hash`, `role`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

INSERT INTO `categories` (`name`, `description`) VALUES
('Weddings', 'Elegant spaces for your perfect day.'),
('Corporate Events', 'Professional spaces for conferences and meetings.'),
('Birthdays', 'Fun and versatile spaces for celebrations.'),
('Galas', 'Luxurious venues for formal events.');

INSERT INTO `venues` (`category_id`, `name`, `description`, `capacity`, `price`, `video_url`, `featured_image`, `address`, `map_embed`, `is_active`) VALUES
(1, 'The Grand Ballroom', 'A luxurious ballroom perfect for large weddings and galas.', 500, 5000.00, 'https://www.youtube.com/embed/dQw4w9WgXcQ', NULL, '100 Elite Plaza, Downtown', '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3022.184132576894!2d-73.98811768459384!3d40.75889597932681!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c25855c6480299%3A0x55194ec5a1ae072e!2sTimes%20Square!5e0!3m2!1sen!2sus!4v1610000000000!5m2!1sen!2sus" width="100%" height="260" style="border:0;" allowfullscreen="" loading="lazy"></iframe>', 1),
(2, 'Skyline Terrace', 'An open-air venue with breathtaking city views.', 200, 3500.00, NULL, NULL, '200 Skyline Ave, Midtown', NULL, 1),
(1, 'Ocean Breeze Pavilion', 'A beautiful beachfront pavilion for serene events.', 150, 2500.00, NULL, NULL, '1 Coastal Road, Bayfront', NULL, 1),
(2, 'Modern Loft Studio', 'Industrial-chic loft space for creative and corporate events.', 80, 1500.00, NULL, NULL, '45 Loft Lane, Arts District', NULL, 1);

INSERT INTO `venue_images` (`venue_id`, `image_path`) VALUES
(1, 'images/venues/grand_ballroom.webp'),
(2, 'images/venues/skyline_terrace.webp'),
(3, 'images/venues/ocean_breeze.webp'),
(4, 'images/venues/modern_loft.webp'),
(1, 'images/venues/grand_ballroom.webp');

INSERT INTO `service_categories` (`name`, `description`, `sort_order`) VALUES
('Catering', 'Food and beverage services.', 10),
('Decor', 'Decoration services.', 20),
('Photography', 'Photography and video.', 30),
('Entertainment', 'Music and live shows.', 40);

INSERT INTO `add_ons` (`service_category_id`, `name`, `description`, `price`, `sort_order`) VALUES
(1, 'Premium 5-course dinner', 'Tailored menu for ballroom events.', 75.00, 1),
(1, 'Buffet service', 'Variety buffet with chef stations.', 60.00, 2),
(1, 'Seafood specialty', 'Coastal menu with fresh seafood.', 90.00, 3),
(1, 'Cocktail hour bites', 'Appetizers and small plates.', 50.00, 4),
(2, 'Ballroom décor package', 'Lighting, florals, and staging.', 1200.00, 1),
(2, 'Beachfront florals', 'Archways and coastal arrangements.', 1500.00, 2),
(2, 'Minimalist modern décor', 'Clean lines and accent pieces.', 800.00, 3),
(3, 'Two-camera photo + drone', 'Photo coverage with aerial shots.', 1500.00, 1),
(4, 'DJ & dance floor', 'Sound system and lighting.', 800.00, 1);

INSERT INTO `venue_service_categories` (`venue_id`, `service_category_id`) VALUES
(1, 1), (1, 2), (1, 3),
(2, 1), (2, 4),
(3, 1), (3, 2),
(4, 1), (4, 2);

INSERT INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`) VALUES
(1, 1, 75.00), (1, 5, 1200.00), (1, 8, 1500.00),
(2, 2, 60.00), (2, 9, 800.00),
(3, 3, 90.00), (3, 6, 1500.00),
(4, 4, 50.00), (4, 7, 800.00);
