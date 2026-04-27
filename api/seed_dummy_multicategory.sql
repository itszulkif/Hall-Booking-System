-- Dummy venues across Weddings, Corporate, Birthdays, and Galas.
-- Idempotent: safe to run more than once (skips venues that already exist by name).
-- mysql -u root event_booking_db < api/seed_dummy_multicategory.sql
USE `event_booking_db`;

INSERT INTO `categories` (`id`, `name`, `description`, `icon`) VALUES
(2, 'Corporate Events', 'Professional spaces for conferences, launches, and team offsites.', 'fa-briefcase')
ON DUPLICATE KEY UPDATE
    `description` = VALUES(`description`),
    `icon` = VALUES(`icon`);

INSERT INTO `venues` (`category_id`, `name`, `description`, `capacity`, `price`, `video_url`, `featured_image`, `address`, `map_embed`, `is_active`)
SELECT 2, 'Executive Summit Hall', 'Tiered seating, stage, and adjacent breakout rooms for conferences and product launches.', 180, 4200.00, NULL, NULL, '88 Business Park, Sector 7', NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `venues` WHERE `name` = 'Executive Summit Hall' LIMIT 1);

INSERT INTO `venues` (`category_id`, `name`, `description`, `capacity`, `price`, `video_url`, `featured_image`, `address`, `map_embed`, `is_active`)
SELECT 2, 'Innovation Campus Atrium', 'Sunlit atrium with LED wall, modular seating, and café bar for corporate mixers.', 220, 3800.00, NULL, NULL, '12 Tech Corridor', NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `venues` WHERE `name` = 'Innovation Campus Atrium' LIMIT 1);

INSERT INTO `venues` (`category_id`, `name`, `description`, `capacity`, `price`, `video_url`, `featured_image`, `address`, `map_embed`, `is_active`)
SELECT 3, 'Party Den Arcade Lounge', 'Retro arcade, dance floor, and DJ booth — built for milestone birthdays.', 90, 980.00, NULL, NULL, '5 Fun Street', NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `venues` WHERE `name` = 'Party Den Arcade Lounge' LIMIT 1);

INSERT INTO `venues` (`category_id`, `name`, `description`, `capacity`, `price`, `video_url`, `featured_image`, `address`, `map_embed`, `is_active`)
SELECT 3, 'Rooftop Garden Party Deck', 'Outdoor deck with pergola, string lights, and skyline views.', 65, 1450.00, NULL, NULL, '22 Skyline Rooftop', NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `venues` WHERE `name` = 'Rooftop Garden Party Deck' LIMIT 1);

INSERT INTO `venues` (`category_id`, `name`, `description`, `capacity`, `price`, `video_url`, `featured_image`, `address`, `map_embed`, `is_active`)
SELECT 4, 'Crystal Opera Hall', 'Balcony seating, orchestra pit, and chandelier lighting for formal galas.', 400, 6200.00, NULL, NULL, '1 Arts Avenue', NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `venues` WHERE `name` = 'Crystal Opera Hall' LIMIT 1);

INSERT INTO `venues` (`category_id`, `name`, `description`, `capacity`, `price`, `video_url`, `featured_image`, `address`, `map_embed`, `is_active`)
SELECT 4, 'Heritage Mansion Grand Hall', 'Marble floors, twin staircases, and period details for black-tie evenings.', 160, 5100.00, NULL, NULL, '9 Heritage Lane', NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `venues` WHERE `name` = 'Heritage Mansion Grand Hall' LIMIT 1);

INSERT INTO `venues` (`category_id`, `name`, `description`, `capacity`, `price`, `video_url`, `featured_image`, `address`, `map_embed`, `is_active`)
SELECT 1, 'Vineyard Estate Lawn', 'Outdoor lawn with optional sailcloth tent beside rolling hills — ideal for receptions.', 220, 3200.00, NULL, NULL, '77 Wine Country Road', NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `venues` WHERE `name` = 'Vineyard Estate Lawn' LIMIT 1);

INSERT INTO `venue_images` (`venue_id`, `image_path`)
SELECT v.`id`, 'images/venues/executive_summit.webp' FROM `venues` v
WHERE v.`name` = 'Executive Summit Hall'
  AND NOT EXISTS (SELECT 1 FROM `venue_images` vi WHERE vi.`venue_id` = v.`id` AND vi.`image_path` = 'images/venues/executive_summit.webp' LIMIT 1)
LIMIT 1;

INSERT INTO `venue_images` (`venue_id`, `image_path`)
SELECT v.`id`, 'images/venues/campus_atrium.webp' FROM `venues` v
WHERE v.`name` = 'Innovation Campus Atrium'
  AND NOT EXISTS (SELECT 1 FROM `venue_images` vi WHERE vi.`venue_id` = v.`id` AND vi.`image_path` = 'images/venues/campus_atrium.webp' LIMIT 1)
LIMIT 1;

INSERT INTO `venue_images` (`venue_id`, `image_path`)
SELECT v.`id`, 'images/venues/party_den.webp' FROM `venues` v
WHERE v.`name` = 'Party Den Arcade Lounge'
  AND NOT EXISTS (SELECT 1 FROM `venue_images` vi WHERE vi.`venue_id` = v.`id` AND vi.`image_path` = 'images/venues/party_den.webp' LIMIT 1)
LIMIT 1;

INSERT INTO `venue_images` (`venue_id`, `image_path`)
SELECT v.`id`, 'images/venues/rooftop_garden.webp' FROM `venues` v
WHERE v.`name` = 'Rooftop Garden Party Deck'
  AND NOT EXISTS (SELECT 1 FROM `venue_images` vi WHERE vi.`venue_id` = v.`id` AND vi.`image_path` = 'images/venues/rooftop_garden.webp' LIMIT 1)
LIMIT 1;

INSERT INTO `venue_images` (`venue_id`, `image_path`)
SELECT v.`id`, 'images/venues/crystal_opera.webp' FROM `venues` v
WHERE v.`name` = 'Crystal Opera Hall'
  AND NOT EXISTS (SELECT 1 FROM `venue_images` vi WHERE vi.`venue_id` = v.`id` AND vi.`image_path` = 'images/venues/crystal_opera.webp' LIMIT 1)
LIMIT 1;

INSERT INTO `venue_images` (`venue_id`, `image_path`)
SELECT v.`id`, 'images/venues/heritage_mansion.webp' FROM `venues` v
WHERE v.`name` = 'Heritage Mansion Grand Hall'
  AND NOT EXISTS (SELECT 1 FROM `venue_images` vi WHERE vi.`venue_id` = v.`id` AND vi.`image_path` = 'images/venues/heritage_mansion.webp' LIMIT 1)
LIMIT 1;

INSERT INTO `venue_images` (`venue_id`, `image_path`)
SELECT v.`id`, 'images/venues/vineyard_lawn.webp' FROM `venues` v
WHERE v.`name` = 'Vineyard Estate Lawn'
  AND NOT EXISTS (SELECT 1 FROM `venue_images` vi WHERE vi.`venue_id` = v.`id` AND vi.`image_path` = 'images/venues/vineyard_lawn.webp' LIMIT 1)
LIMIT 1;

INSERT IGNORE INTO `venue_service_categories` (`venue_id`, `service_category_id`)
SELECT v.`id`, sc.`id` FROM `venues` v CROSS JOIN `service_categories` sc
WHERE v.`name` = 'Executive Summit Hall' AND sc.`id` IN (1, 2, 4);

INSERT IGNORE INTO `venue_service_categories` (`venue_id`, `service_category_id`)
SELECT v.`id`, sc.`id` FROM `venues` v CROSS JOIN `service_categories` sc
WHERE v.`name` = 'Innovation Campus Atrium' AND sc.`id` IN (1, 2, 3);

INSERT IGNORE INTO `venue_service_categories` (`venue_id`, `service_category_id`)
SELECT v.`id`, sc.`id` FROM `venues` v CROSS JOIN `service_categories` sc
WHERE v.`name` = 'Party Den Arcade Lounge' AND sc.`id` IN (1, 2, 4);

INSERT IGNORE INTO `venue_service_categories` (`venue_id`, `service_category_id`)
SELECT v.`id`, sc.`id` FROM `venues` v CROSS JOIN `service_categories` sc
WHERE v.`name` = 'Rooftop Garden Party Deck' AND sc.`id` IN (1, 2, 3);

INSERT IGNORE INTO `venue_service_categories` (`venue_id`, `service_category_id`)
SELECT v.`id`, sc.`id` FROM `venues` v CROSS JOIN `service_categories` sc
WHERE v.`name` = 'Crystal Opera Hall' AND sc.`id` IN (1, 2, 3, 4);

INSERT IGNORE INTO `venue_service_categories` (`venue_id`, `service_category_id`)
SELECT v.`id`, sc.`id` FROM `venues` v CROSS JOIN `service_categories` sc
WHERE v.`name` = 'Heritage Mansion Grand Hall' AND sc.`id` IN (1, 2, 3);

INSERT IGNORE INTO `venue_service_categories` (`venue_id`, `service_category_id`)
SELECT v.`id`, sc.`id` FROM `venues` v CROSS JOIN `service_categories` sc
WHERE v.`name` = 'Vineyard Estate Lawn' AND sc.`id` IN (1, 2, 3);

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 1 WHERE v.`name` = 'Executive Summit Hall' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 2 WHERE v.`name` = 'Executive Summit Hall' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, 850.00 FROM `venues` v JOIN `add_ons` a ON a.`id` = 4 WHERE v.`name` = 'Innovation Campus Atrium' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 2 WHERE v.`name` = 'Innovation Campus Atrium' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, 55.00 FROM `venues` v JOIN `add_ons` a ON a.`id` = 1 WHERE v.`name` = 'Party Den Arcade Lounge' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, 650.00 FROM `venues` v JOIN `add_ons` a ON a.`id` = 2 WHERE v.`name` = 'Party Den Arcade Lounge' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 4 WHERE v.`name` = 'Rooftop Garden Party Deck' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, 1100.00 FROM `venues` v JOIN `add_ons` a ON a.`id` = 5 WHERE v.`name` = 'Rooftop Garden Party Deck' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 1 WHERE v.`name` = 'Crystal Opera Hall' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 2 WHERE v.`name` = 'Crystal Opera Hall' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 3 WHERE v.`name` = 'Crystal Opera Hall' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 1 WHERE v.`name` = 'Heritage Mansion Grand Hall' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 5 WHERE v.`name` = 'Heritage Mansion Grand Hall' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 1 WHERE v.`name` = 'Vineyard Estate Lawn' LIMIT 1;

INSERT IGNORE INTO `venue_add_ons` (`venue_id`, `add_on_id`, `price`)
SELECT v.`id`, a.`id`, a.`price` FROM `venues` v JOIN `add_ons` a ON a.`id` = 3 WHERE v.`name` = 'Vineyard Estate Lawn' LIMIT 1;
