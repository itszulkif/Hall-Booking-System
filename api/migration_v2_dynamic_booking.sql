-- Run once on existing event_booking_db (pre-v2) to add dynamic service catalog and venue fields.
-- Backup your database first.

USE `event_booking_db`;

-- Venue extensions
ALTER TABLE `venues` MODIFY `video_url` VARCHAR(512) NULL;

ALTER TABLE `venues`
    ADD COLUMN `featured_image` VARCHAR(512) NULL AFTER `video_url`,
    ADD COLUMN `address` TEXT NULL AFTER `featured_image`,
    ADD COLUMN `map_embed` TEXT NULL AFTER `address`,
    ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `map_embed`;

ALTER TABLE `bookings`
    ADD COLUMN `event_end_date` DATE NULL AFTER `booking_date`;

CREATE TABLE IF NOT EXISTS `service_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `sort_order` INT NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS `add_ons` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `service_category_id` INT NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `price` DECIMAL(10, 2) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    FOREIGN KEY (`service_category_id`) REFERENCES `service_categories`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `venue_service_categories` (
    `venue_id` INT NOT NULL,
    `service_category_id` INT NOT NULL,
    PRIMARY KEY (`venue_id`, `service_category_id`),
    FOREIGN KEY (`venue_id`) REFERENCES `venues`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`service_category_id`) REFERENCES `service_categories`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `venue_add_ons` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `venue_id` INT NOT NULL,
    `add_on_id` INT NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    UNIQUE KEY `uq_venue_addon` (`venue_id`, `add_on_id`),
    FOREIGN KEY (`venue_id`) REFERENCES `venues`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`add_on_id`) REFERENCES `add_ons`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `booking_add_ons` (
    `booking_id` INT NOT NULL,
    `add_on_id` INT NOT NULL,
    `price_applied` DECIMAL(10, 2) NOT NULL,
    PRIMARY KEY (`booking_id`, `add_on_id`),
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`add_on_id`) REFERENCES `add_ons`(`id`) ON DELETE CASCADE
);

-- Migrate legacy `services` → `service_categories` (skip if already populated)
INSERT INTO `service_categories` (`id`, `name`, `description`, `sort_order`)
SELECT `id`, `name`, `description`, `id` * 10 FROM `services` s
WHERE NOT EXISTS (SELECT 1 FROM `service_categories` sc WHERE sc.id = s.id);

-- One add-on row per legacy venue_services row (preserves per-venue pricing)
INSERT INTO `add_ons` (`service_category_id`, `name`, `description`, `price`, `sort_order`)
SELECT vs.`service_id`, srv.`name`, COALESCE(NULLIF(vs.`detailed_info`, ''), srv.`description`), vs.`price`, vs.`id`
FROM `venue_services` vs
JOIN `services` srv ON srv.`id` = vs.`service_id`
WHERE NOT EXISTS (SELECT 1 FROM `add_ons` ao WHERE ao.`sort_order` = vs.`id` AND ao.`service_category_id` = vs.`service_id`);

INSERT INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT vs.`venue_id`, ao.`id`, vs.`price`
FROM `venue_services` vs
JOIN `add_ons` ao ON ao.`service_category_id` = vs.`service_id` AND ao.`sort_order` = vs.`id`
WHERE NOT EXISTS (
    SELECT 1 FROM `venue_add_ons` x WHERE x.`venue_id` = vs.`venue_id` AND x.`add_on_id` = ao.`id`
);

INSERT IGNORE INTO `venue_service_categories` (`venue_id`, `service_category_id`)
SELECT DISTINCT `venue_id`, `service_id` FROM `venue_services`;

-- Migrate booking line items
INSERT INTO `booking_add_ons` (`booking_id`, `add_on_id`, `price_applied`)
SELECT bs.`booking_id`, ao.`id`, ao.`price`
FROM `booking_services` bs
JOIN `venue_services` vs ON vs.`id` = bs.`venue_service_id`
JOIN `add_ons` ao ON ao.`service_category_id` = vs.`service_id` AND ao.`sort_order` = vs.`id`
WHERE NOT EXISTS (
    SELECT 1 FROM `booking_add_ons` b WHERE b.`booking_id` = bs.`booking_id` AND b.`add_on_id` = ao.`id`
);

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `booking_services`;
DROP TABLE IF EXISTS `venue_services`;
DROP TABLE IF EXISTS `services`;
SET FOREIGN_KEY_CHECKS = 1;
