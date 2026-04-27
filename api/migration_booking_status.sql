-- Run once. New column defaults to pending; existing rows are marked confirmed so they keep blocking dates.
USE `event_booking_db`;

ALTER TABLE `bookings`
    ADD COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'pending'
    COMMENT 'pending|confirmed|cancelled'
    AFTER `contact_phone`;

UPDATE `bookings` SET `status` = 'confirmed';
