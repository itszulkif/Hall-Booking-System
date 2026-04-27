-- Run this migration once on existing databases.

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(40) NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE admins
    ADD COLUMN role ENUM('super_admin','venue_partner') NOT NULL DEFAULT 'super_admin' AFTER password_hash,
    ADD COLUMN venue_id INT NULL AFTER role,
    ADD CONSTRAINT fk_admin_partner_venue FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE SET NULL;

ALTER TABLE bookings
    ADD COLUMN user_id INT NULL AFTER id,
    ADD CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
