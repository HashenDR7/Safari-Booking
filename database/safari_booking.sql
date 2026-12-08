-- MySQL dump 10.13  Distrib 8.0.29, for Win64 (x86_64)
--
-- Host: localhost    Database: safari_booking
-- ------------------------------------------------------
-- Server version	8.0.29

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins`
(
    `id`            int unsigned NOT NULL AUTO_INCREMENT,
    `username`      varchar(40) COLLATE utf8mb4_unicode_ci  NOT NULL,
    `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `created_at`    timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK
TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK
TABLES;


       -- --------------------------------------------------------
-- Table structure for table `tour_types`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tour_types`
(
    `id`
    INT
    UNSIGNED
    NOT
    NULL
    AUTO_INCREMENT,
    `name`
    VARCHAR
(
    100
) NOT NULL,
    `slug` VARCHAR
(
    100
) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `price_per_person` DECIMAL
(
    10,
    2
) NOT NULL DEFAULT 0.00,
    `currency` CHAR
(
    3
) NOT NULL DEFAULT 'LKR',
    `image` VARCHAR
(
    255
) DEFAULT NULL,
    `is_active` TINYINT
(
    1
) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY
(
    `id`
),
    UNIQUE KEY `uq_tour_types_name`
(
    `name`
),
    UNIQUE KEY `uq_tour_types_slug`
(
    `slug`
),
    KEY `idx_tour_types_active`
(
    `is_active`
)
    ) ENGINE=InnoDB
    DEFAULT CHARSET=utf8mb4
    COLLATE =utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Initial data for table `tour_types`
-- --------------------------------------------------------

INSERT INTO `tour_types`
(`name`, `slug`, `description`, `price_per_person`, `currency`, `is_active`)
VALUES ('Whale Watching', 'whale_watching', 'Whale watching tour', 0.00, 'LKR', 0),
       ('Fishing', 'fishing', 'Fishing tour', 0.00, 'LKR', 0),
       ('River Safari', 'river_safari', 'River safari tour', 0.00, 'LKR', 0);


--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookings`
(
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `booking_reference` varchar(30) COLLATE utf8mb4_unicode_ci  NOT NULL,
    `user_id`           int unsigned NOT NULL,
    `slot_id`           int unsigned NOT NULL,
    `customer_name`     varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
    `email`             varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
    `phone`             varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `people`            tinyint unsigned NOT NULL,
    `status`            enum('pending','confirmed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
    `created_at`        timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `booking_reference` (`booking_reference`),
    UNIQUE KEY `unique_user_slot` (`user_id`,`slot_id`),
    KEY                 `idx_booking_slot_status` (`slot_id`,`status`),
    CONSTRAINT `fk_booking_slot` FOREIGN KEY (`slot_id`) REFERENCES `tour_slots` (`id`),
    CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `chk_people` CHECK ((`people` between 1 and 20))
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK
TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings`
VALUES (1, 'SAF-FFFD3134D0', 1, 1, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'confirmed',
        '2026-11-28 10:11:57'),
       (2, 'SAF-1A68E206F8', 1, 2, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'confirmed',
        '2026-11-28 10:12:59'),
       (3, 'SAF-B34C163EEF', 1, 4, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 05:58:12'),
       (5, 'SAF-A6D734A6D9', 1, 6, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 06:23:34'),
       (6, 'SAF-28BD1552CA', 1, 7, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:11:59'),
       (7, 'SAF-0BEB149407', 1, 9, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:12:34'),
       (8, 'SAF-7A7B2DE056', 1, 10, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:12:43'),
       (9, 'SAF-81BDBF07BD', 1, 11, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:13:03'),
       (10, 'SAF-3EC559860D', 1, 12, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:13:37'),
       (11, 'SAF-33AA6BB696', 1, 13, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:23:58'),
       (12, 'SAF-0134981DA6', 1, 15, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:24:28'),
       (13, 'SAF-4030182CF0', 1, 17, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:26:38'),
       (14, 'SAF-7AA457A639', 1, 18, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:33:58'),
       (15, 'SAF-D6D42BECC2', 1, 19, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:34:07'),
       (16, 'SAF-7E11819B92', 1, 21, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:34:56'),
       (17, 'SAF-16E36EFDB6', 1, 23, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:36:45'),
       (18, 'SAF-9DEA10B8F8', 1, 24, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:38:00'),
       (19, 'SAF-343E637BC7', 1, 25, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:39:48'),
       (20, 'SAF-A0A73EEB43', 1, 26, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:40:00'),
       (21, 'SAF-B98C16C9D1', 1, 27, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 07:45:01'),
       (22, 'SAF-6A3E2751C3', 1, 29, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 08:02:55'),
       (23, 'SAF-D267DC403F', 1, 30, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'pending',
        '2026-11-29 08:05:50'),
       (24, 'SAF-A531754E5C', 1, 32, 'Hashen Rodrigo', 'hashenr242@gmail.com', '0702540059', 2, 'cancelled',
        '2026-11-29 08:20:34');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK
TABLES;

--
-- Table structure for table `e_tickets`
--

DROP TABLE IF EXISTS `e_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `e_tickets`
(
    `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
    `booking_id`    bigint unsigned NOT NULL,
    `ticket_number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
    `ticket_status` enum('valid','used','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'valid',
    `email_sent`    tinyint(1) NOT NULL DEFAULT '0',
    `email_sent_at` datetime DEFAULT NULL,
    `created_at`    timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `booking_id` (`booking_id`),
    UNIQUE KEY `ticket_number` (`ticket_number`),
    CONSTRAINT `fk_ticket_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `e_tickets`
--

LOCK
TABLES `e_tickets` WRITE;
/*!40000 ALTER TABLE `e_tickets` DISABLE KEYS */;
INSERT INTO `e_tickets`
VALUES (1, 1, 'TKT-E57317931808', 'valid', 0, NULL, '2026-11-28 10:11:57'),
       (2, 2, 'TKT-182A1AC1701F', 'valid', 0, NULL, '2026-11-28 10:12:59');
/*!40000 ALTER TABLE `e_tickets` ENABLE KEYS */;
UNLOCK
TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments`
(
    `id`                bigint unsigned NOT NULL AUTO_INCREMENT,
    `booking_id`        bigint unsigned NOT NULL,
    `payment_provider`  varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paypal',
    `attempt_id`        varchar(64) COLLATE utf8mb4_unicode_ci          DEFAULT NULL,
    `paypal_order_id`   varchar(100) COLLATE utf8mb4_unicode_ci         DEFAULT NULL,
    `paypal_capture_id` varchar(100) COLLATE utf8mb4_unicode_ci         DEFAULT NULL,
    `amount`            decimal(10, 2)                         NOT NULL,
    `currency`          varchar(3) COLLATE utf8mb4_unicode_ci  NOT NULL DEFAULT 'USD',
    `payment_status`    enum('pending','processing','completed','cancelled','failed','refunded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
    `expires_at`        datetime                                        DEFAULT NULL,
    `created_at`        timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `paid_at`           datetime                                        DEFAULT NULL,
    `paypal_amount`     decimal(10, 2)                                  DEFAULT NULL,
    `paypal_currency`   varchar(3) COLLATE utf8mb4_unicode_ci           DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payments_attempt_id` (`attempt_id`),
    UNIQUE KEY `paypal_order_id` (`paypal_order_id`),
    KEY                 `idx_payments_booking` (`booking_id`),
    CONSTRAINT `fk_payment_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK
TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` (`id`, `booking_id`, `paypal_order_id`, `paypal_capture_id`, `amount`, `currency`,
                        `payment_status`, `expires_at`, `created_at`, `paid_at`, `paypal_amount`, `paypal_currency`)
VALUES (1, 3, NULL, NULL, 160.00, 'USD', 'pending', '2026-11-29 11:48:12', '2026-11-29 05:58:12', NULL, NULL, NULL),
       (2, 5, NULL, NULL, 160.00, 'USD', 'pending', '2026-11-29 12:13:34', '2026-11-29 06:23:34', NULL, NULL, NULL),
       (3, 6, NULL, NULL, 10000.00, 'LKR', 'pending', '2026-11-29 13:01:59', '2026-11-29 07:11:59', NULL, NULL, NULL),
       (4, 7, NULL, NULL, 10000.00, 'LKR', 'pending', '2026-11-29 13:02:34', '2026-11-29 07:12:34', NULL, NULL, NULL),
       (5, 8, NULL, NULL, 20000.00, 'LKR', 'pending', '2026-11-29 13:02:43', '2026-11-29 07:12:43', NULL, NULL, NULL),
       (6, 9, NULL, NULL, 10000.00, 'LKR', 'pending', '2026-11-29 13:03:03', '2026-11-29 07:13:03', NULL, NULL, NULL),
       (7, 10, NULL, NULL, 10000.00, 'LKR', 'pending', '2026-11-29 13:03:37', '2026-11-29 07:13:37', NULL, NULL, NULL),
       (8, 11, NULL, NULL, 20000.00, 'LKR', 'pending', '2026-11-29 13:13:58', '2026-11-29 07:23:58', NULL, NULL, NULL),
       (9, 12, NULL, NULL, 10000.00, 'LKR', 'pending', '2026-11-29 13:14:28', '2026-11-29 07:24:28', NULL, NULL, NULL),
       (10, 13, NULL, NULL, 20000.00, 'LKR', 'pending', '2026-11-29 13:16:38', '2026-11-29 07:26:38', NULL, NULL, NULL),
       (11, 14, NULL, NULL, 20000.00, 'LKR', 'pending', '2026-11-29 13:23:58', '2026-11-29 07:33:58', NULL, NULL, NULL),
       (12, 15, NULL, NULL, 10000.00, 'LKR', 'pending', '2026-11-29 13:24:07', '2026-11-29 07:34:07', NULL, NULL, NULL),
       (13, 16, NULL, NULL, 20000.00, 'LKR', 'pending', '2026-11-29 13:24:56', '2026-11-29 07:34:56', NULL, NULL, NULL),
       (14, 17, NULL, NULL, 20000.00, 'LKR', 'pending', '2026-11-29 13:26:45', '2026-11-29 07:36:45', NULL, NULL, NULL),
       (15, 18, NULL, NULL, 20000.00, 'LKR', 'pending', '2026-11-29 13:28:00', '2026-11-29 07:38:00', NULL, NULL, NULL),
       (16, 19, NULL, NULL, 20000.00, 'LKR', 'pending', '2026-11-29 13:29:48', '2026-11-29 07:39:48', NULL, NULL, NULL),
       (17, 20, NULL, NULL, 15000.00, 'LKR', 'pending', '2026-11-29 13:30:00', '2026-11-29 07:40:00', NULL, NULL, NULL),
       (18, 21, '9UT60849UV184312M', NULL, 15000.00, 'LKR', 'pending', '2026-11-29 13:35:01', '2026-11-29 07:45:01',
        NULL, 50.00, 'USD'),
       (19, 22, '1PV31378MT820063R', NULL, 15000.00, 'LKR', 'pending', '2026-11-29 13:52:55', '2026-11-29 08:02:55',
        NULL, 50.00, 'USD'),
       (20, 23, '9UM07215KD545491V', NULL, 15000.00, 'LKR', 'pending', '2026-11-29 13:55:50', '2026-11-29 08:05:50',
        NULL, 50.00, 'USD'),
       (21, 24, '0ED71997XJ449900J', NULL, 15000.00, 'LKR', 'failed', '2026-11-29 14:10:34', '2026-11-29 08:20:34',
        NULL, 50.00, 'USD');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK
TABLES;

--
-- Table structure for table `tour_types`
--

DROP TABLE IF EXISTS `tour_slots`;
DROP TABLE IF EXISTS `tour_types`;
CREATE TABLE `tour_types`
(
    `id`               int unsigned NOT NULL AUTO_INCREMENT,
    `name`             varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
    `slug`             varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
    `description`      text COLLATE utf8mb4_unicode_ci,
    `price_per_person` decimal(10, 2)                          NOT NULL DEFAULT '0.00',
    `currency`         char(3) COLLATE utf8mb4_unicode_ci      NOT NULL DEFAULT 'LKR',
    `image`            varchar(255) COLLATE utf8mb4_unicode_ci          DEFAULT NULL,
    `is_active`        tinyint(1) NOT NULL DEFAULT '1',
    `created_at`       timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tour_types_name` (`name`),
    UNIQUE KEY `uq_tour_types_slug` (`slug`),
    KEY                `idx_tour_types_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tour_types` (`id`, `name`, `slug`, `description`, `price_per_person`, `currency`, `image`, `is_active`)
VALUES (1, 'Whale Watching', 'whale_watching', 'Whale watching tour', 0.00, 'LKR', NULL, 0),
       (2, 'Fishing', 'fishing', 'Fishing tour', 0.00, 'LKR', NULL, 0),
       (3, 'River Safari', 'river_safari', 'River safari tour', 0.00, 'LKR', NULL, 0);

--
-- Table structure for table `tour_slots`
--

DROP TABLE IF EXISTS `tour_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
-- --------------------------------------------------------
-- Table structure for table `tour_slots`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tour_slots`
(
    `id`
    INT
    UNSIGNED
    NOT
    NULL
    AUTO_INCREMENT,
    `tour_type_id`
    INT
    UNSIGNED
    NOT
    NULL,
    `tour_date`
    DATE
    NOT
    NULL,
    `capacity`
    INT
    NOT
    NULL
    DEFAULT
    10,
    `booked_count`
    INT
    NOT
    NULL
    DEFAULT
    0,
    `is_open`
    TINYINT
(
    1
) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY
(
    `id`
),
    UNIQUE KEY `unique_tour_date`
(
    `tour_type_id`,
    `tour_date`
),
    KEY `idx_tour_slots_date`
(
    `tour_date`
),
    KEY `idx_tour_slots_tour_type`
(
    `tour_type_id`
),
    CONSTRAINT `fk_tour_slots_tour_type`
    FOREIGN KEY
(
    `tour_type_id`
)
    REFERENCES `tour_types`
(
    `id`
)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
    CONSTRAINT `chk_tour_slots_booked_capacity`
    CHECK
(
    `booked_count`
    <=
    `capacity`
),
    CONSTRAINT `chk_tour_slots_capacity`
    CHECK
(
    `capacity`
    BETWEEN
    1
    AND
    20
)
    ) ENGINE=InnoDB
    DEFAULT CHARSET=utf8mb4
    COLLATE =utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tour_slots`
--

LOCK
TABLES `tour_slots` WRITE;
/*!40000 ALTER TABLE `tour_slots` DISABLE KEYS */;
INSERT INTO `tour_slots`
(`id`, `tour_type_id`, `tour_date`, `capacity`, `booked_count`, `is_open`)
VALUES (1, 1, '2026-12-10', 10, 2, 1);/*!40000 ALTER TABLE `tour_slots` ENABLE KEYS */;
UNLOCK
TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users`
(
    `id`            int unsigned NOT NULL AUTO_INCREMENT,
    `username`      varchar(50) COLLATE utf8mb4_unicode_ci  NOT NULL,
    `first_name`    varchar(80) COLLATE utf8mb4_unicode_ci  NOT NULL,
    `last_name`     varchar(80) COLLATE utf8mb4_unicode_ci  NOT NULL,
    `email`         varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
    `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `phone`         varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `is_active`     tinyint(1) NOT NULL DEFAULT '1',
    `created_at`    timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`),
    UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK
TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users`
VALUES (1, 'HashenDR7', 'Hashen', 'Rodrigo', 'hashenr242@gmail.com',
        '$2y$10$qiE6KNG.dkPT/LyXhDS1t.dvFGCwggcNkOquL9okU58hHnXeSl3BK', '0702540059', 1, '2026-11-28 10:04:20',
        '2026-11-28 10:04:20');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK
TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-03 20:48:32
