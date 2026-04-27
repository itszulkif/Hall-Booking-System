USE `event_booking_db`;

ALTER TABLE `categories`
    ADD COLUMN `image_path` VARCHAR(512) DEFAULT NULL;
