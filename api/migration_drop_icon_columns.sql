-- Optional: run after deploying code that no longer uses icon columns.
-- Ignore errors if a column was already removed.

USE `event_booking_db`;

ALTER TABLE `categories` DROP COLUMN `icon`;
ALTER TABLE `service_categories` DROP COLUMN `icon`;
ALTER TABLE `add_ons` DROP COLUMN `icon`;
