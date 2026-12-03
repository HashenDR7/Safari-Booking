CREATE DATABASE  IF NOT EXISTS `safari_booking` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `safari_booking`;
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
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_reference` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int unsigned NOT NULL,
  `slot_id` int unsigned NOT NULL,
  `customer_name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `people` tinyint unsigned NOT NULL,
  `status` enum('pending','confirmed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_reference` (`booking_reference`),
  UNIQUE KEY `unique_user_slot` (`user_id`,`slot_id`),
  KEY `idx_booking_slot_status` (`slot_id`,`status`),
  CONSTRAINT `fk_booking_slot` FOREIGN KEY (`slot_id`) REFERENCES `tour_slots` (`id`),
  CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `chk_people` CHECK ((`people` between 1 and 20))
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1,'SAF-FFFD3134D0',1,1,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'confirmed','2026-11-28 10:11:57'),(2,'SAF-1A68E206F8',1,2,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'confirmed','2026-11-28 10:12:59'),(3,'SAF-B34C163EEF',1,4,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 05:58:12'),(5,'SAF-A6D734A6D9',1,6,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 06:23:34'),(6,'SAF-28BD1552CA',1,7,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:11:59'),(7,'SAF-0BEB149407',1,9,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:12:34'),(8,'SAF-7A7B2DE056',1,10,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:12:43'),(9,'SAF-81BDBF07BD',1,11,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:13:03'),(10,'SAF-3EC559860D',1,12,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:13:37'),(11,'SAF-33AA6BB696',1,13,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:23:58'),(12,'SAF-0134981DA6',1,15,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:24:28'),(13,'SAF-4030182CF0',1,17,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:26:38'),(14,'SAF-7AA457A639',1,18,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:33:58'),(15,'SAF-D6D42BECC2',1,19,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:34:07'),(16,'SAF-7E11819B92',1,21,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:34:56'),(17,'SAF-16E36EFDB6',1,23,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:36:45'),(18,'SAF-9DEA10B8F8',1,24,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:38:00'),(19,'SAF-343E637BC7',1,25,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:39:48'),(20,'SAF-A0A73EEB43',1,26,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:40:00'),(21,'SAF-B98C16C9D1',1,27,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 07:45:01'),(22,'SAF-6A3E2751C3',1,29,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 08:02:55'),(23,'SAF-D267DC403F',1,30,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'pending','2026-11-29 08:05:50'),(24,'SAF-A531754E5C',1,32,'Hashen Rodrigo','hashenr242@gmail.com','0702540059',2,'cancelled','2026-11-29 08:20:34');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-02 21:19:30
