-- Ocean & River Adventures - clean database schema
-- Prepared for importing into an EMPTY InfinityFree MySQL database.
-- Select your database in phpMyAdmin before importing this file.
-- This file intentionally does not create/select a database.
--
-- IMPORTANT:
-- This is a clean schema import. It does not include the old test users,
-- bookings, payments, tickets, admin accounts, or personal information.

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- Table: admins
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(40) COLLATE utf8mb4_unicode_ci NOT NULL,
    `password_hash` VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: users
-- Create this before bookings because bookings references users.
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `first_name` VARCHAR(80) COLLATE utf8mb4_unicode_ci NOT NULL,
    `last_name` VARCHAR(80) COLLATE utf8mb4_unicode_ci NOT NULL,
    `email` VARCHAR(190) COLLATE utf8mb4_unicode_ci NOT NULL,
    `password_hash` VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `phone` VARCHAR(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`),
    UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: tour_types
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tour_types` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
    `slug` VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
    `description` TEXT COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `price_per_person` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `currency` CHAR(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'LKR',
    `default_capacity` INT NOT NULL DEFAULT 10,
    `image` VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tour_types_name` (`name`),
    UNIQUE KEY `uq_tour_types_slug` (`slug`),
    KEY `idx_tour_types_active` (`is_active`),
    CONSTRAINT `chk_tour_types_default_capacity` CHECK (`default_capacity` BETWEEN 1 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial tour types. They remain inactive until you set real prices
-- and activate them through the admin portal.
INSERT IGNORE INTO `tour_types`
    (`id`, `name`, `slug`, `description`, `price_per_person`, `currency`, `default_capacity`, `image`, `is_active`)
VALUES
    (1, 'Whale Watching', 'whale_watching', 'Whale watching tour', 0.00, 'LKR', 20, NULL, 0),
    (2, 'Fishing', 'fishing', 'Fishing tour', 0.00, 'LKR', 10, NULL, 0),
    (3, 'River Safari', 'river_safari', 'River safari tour', 0.00, 'LKR', 10, NULL, 0);

-- --------------------------------------------------------
-- Table: tour_slots
-- Create this before bookings because bookings references tour_slots.
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tour_slots` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tour_type_id` INT UNSIGNED NOT NULL,
    `tour_date` DATE NOT NULL,
    `capacity` INT NOT NULL DEFAULT 10,
    `booked_count` INT NOT NULL DEFAULT 0,
    `is_open` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_tour_date` (`tour_type_id`, `tour_date`),
    KEY `idx_tour_slots_date` (`tour_date`),
    KEY `idx_tour_slots_tour_type` (`tour_type_id`),
    CONSTRAINT `fk_tour_slots_tour_type`
        FOREIGN KEY (`tour_type_id`) REFERENCES `tour_types` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `chk_tour_slots_booked_capacity`
        CHECK (`booked_count` <= `capacity`),
    CONSTRAINT `chk_tour_slots_capacity`
        CHECK (`capacity` BETWEEN 1 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: bookings
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_reference` VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `slot_id` INT UNSIGNED NOT NULL,
    `customer_name` VARCHAR(160) COLLATE utf8mb4_unicode_ci NOT NULL,
    `email` VARCHAR(190) COLLATE utf8mb4_unicode_ci NOT NULL,
    `phone` VARCHAR(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `people` TINYINT UNSIGNED NOT NULL,
    `status` ENUM('pending','confirmed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `booking_reference` (`booking_reference`),
    UNIQUE KEY `unique_user_slot` (`user_id`, `slot_id`),
    KEY `idx_booking_slot_status` (`slot_id`, `status`),
    CONSTRAINT `fk_booking_slot`
        FOREIGN KEY (`slot_id`) REFERENCES `tour_slots` (`id`),
    CONSTRAINT `fk_booking_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `chk_people`
        CHECK (`people` BETWEEN 1 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: payments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_id` BIGINT UNSIGNED NOT NULL,
    `payment_provider` VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paypal',
    `attempt_id` VARCHAR(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `paypal_order_id` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `paypal_capture_id` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
    `payment_status` ENUM('pending','processing','completed','cancelled','failed','refunded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
    `expires_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `paid_at` DATETIME DEFAULT NULL,
    `paypal_amount` DECIMAL(10,2) DEFAULT NULL,
    `paypal_currency` VARCHAR(3) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payments_attempt_id` (`attempt_id`),
    UNIQUE KEY `paypal_order_id` (`paypal_order_id`),
    KEY `idx_payments_booking` (`booking_id`),
    CONSTRAINT `fk_payment_booking`
        FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: e_tickets
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `e_tickets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_id` BIGINT UNSIGNED NOT NULL,
    `ticket_number` VARCHAR(40) COLLATE utf8mb4_unicode_ci NOT NULL,
    `ticket_status` ENUM('valid','used','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'valid',
    `email_sent` TINYINT(1) NOT NULL DEFAULT 0,
    `email_sent_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `booking_id` (`booking_id`),
    UNIQUE KEY `ticket_number` (`ticket_number`),
    CONSTRAINT `fk_ticket_booking`
        FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- End of clean schema.
