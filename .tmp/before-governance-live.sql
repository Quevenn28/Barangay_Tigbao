-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: barangayconnect
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_type` enum('resident','admin') NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_logs_user` (`user_type`,`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-01 19:12:51'),(2,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-01 19:18:07'),(3,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-01 19:19:00'),(6,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-02 14:00:23'),(7,'resident',2,'register','New resident registered','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-02 14:01:32'),(8,'resident',2,'cert_request','Requested: good_moral_certificate','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-02 14:01:52'),(9,'admin',1,'cert_status_update','Request #2 → released','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-02 14:02:05'),(10,'admin',1,'cert_request_delete','Deleted request #2 (CERT-2026-226363)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-02 14:02:33'),(11,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (iPad; CPU OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1','2026-09-09 09:37:02'),(12,'resident',2,'cert_request','Requested: barangay_clearance','::1','Mozilla/5.0 (iPad; CPU OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1','2026-09-09 09:37:19'),(13,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (iPad; CPU OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1','2026-09-09 16:58:21'),(14,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (iPad; CPU OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1','2026-09-09 16:59:04'),(15,'admin',1,'cert_status_update','Request #3 → processing','::1','Mozilla/5.0 (iPad; CPU OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1','2026-09-09 16:59:44'),(16,'admin',1,'cert_status_update','Request #3 → released','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-09 17:00:09'),(17,'admin',1,'cert_status_update','Request #3 → released','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-09 17:00:15'),(18,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (iPad; CPU OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1','2026-09-10 07:36:34'),(19,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (iPad; CPU OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1','2026-09-10 07:41:33'),(20,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:10:33'),(21,'admin',1,'password_reset_issued','Issued reset link for resident ID 2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:12:38'),(22,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:13:43'),(23,'admin',1,'password_reset_issued','Issued reset link for resident ID 2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:13:55'),(24,'resident',2,'password_reset','Password reset completed','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:14:27'),(25,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:14:45'),(26,'resident',2,'profile_photo_update','Updated profile photo','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:15:06'),(27,'resident',2,'profile_update','Updated profile info','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:15:12'),(28,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:15:25'),(29,'admin',1,'create_announcement','Posted: General Assembly','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:16:08'),(30,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:16:17'),(31,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0','2026-09-10 10:17:00'),(32,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0','2026-09-16 14:56:22'),(33,'resident',2,'cert_request','Requested: certificate_of_residency','::1','Mozilla/5.0 (iPad; CPU OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1','2026-09-16 14:58:26'),(34,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0','2026-09-26 21:10:28'),(35,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0','2026-09-26 21:32:36'),(36,'admin',1,'cert_status_update','Request #4 → processing','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0','2026-09-26 21:34:08'),(37,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0','2026-09-26 21:34:22'),(38,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0','2026-09-28 07:25:00'),(39,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0','2026-09-28 08:30:48'),(46,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0','2026-09-28 10:06:07'),(47,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0','2026-09-28 10:06:22'),(48,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-11-23 06:35:08'),(49,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-11-23 06:37:22'),(50,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-11-23 06:40:26'),(51,'admin',1,'password_reset_issued','Issued reset link for resident ID 2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-11-23 06:41:08'),(52,'resident',8,'registration_submitted','Resident registration pending admin review','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-11-23 06:44:42'),(53,'admin',1,'login','Admin logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-11-23 06:44:56'),(54,'admin',1,'resident_application_rejected','Reviewed resident application #8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-11-23 06:46:47'),(55,'resident',2,'login','Resident logged in','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-11-26 05:44:33');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admin_users`
--

DROP TABLE IF EXISTS `admin_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_users` (
  `admin_id` int(11) NOT NULL AUTO_INCREMENT,
  `fullname` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','admin','staff') DEFAULT 'staff',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_users`
--

LOCK TABLES `admin_users` WRITE;
/*!40000 ALTER TABLE `admin_users` DISABLE KEYS */;
INSERT INTO `admin_users` VALUES (1,'Barangay Administrator','admin','$2y$12$.8CuDJi6dDflJoILvuLGwu0E7D5MwVjo2/Z68BXF2qSAPMELdkcq.','super_admin',1,'2026-11-23 06:44:56','2026-09-01 19:11:27','2026-11-23 06:44:56'),(2,'Juan dela Cruz','staff1','$2y$12$.8CuDJi6dDflJoILvuLGwu0E7D5MwVjo2/Z68BXF2qSAPMELdkcq.','staff',1,NULL,'2026-09-01 19:11:27','2026-09-01 19:11:27');
/*!40000 ALTER TABLE `admin_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `announcements`
--

DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `announcements` (
  `announcement_id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `category` enum('general','event','notice','emergency','health','safety') DEFAULT 'general',
  `posted_by` int(11) NOT NULL,
  `is_pinned` tinyint(1) DEFAULT 0,
  `is_published` tinyint(1) DEFAULT 1,
  `views` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`announcement_id`),
  KEY `posted_by` (`posted_by`),
  CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`posted_by`) REFERENCES `admin_users` (`admin_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `announcements`
--

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
INSERT INTO `announcements` VALUES (1,'General Assembly','adawdawdadawd','bc_42ef3a8f23a79f643ba2d8767316fe52.jpg','event',1,1,1,2,'2026-09-10 10:16:08','2026-11-23 07:11:52');
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `certificate_requests`
--

DROP TABLE IF EXISTS `certificate_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `certificate_requests` (
  `request_id` int(11) NOT NULL AUTO_INCREMENT,
  `resident_id` int(11) NOT NULL,
  `tracking_number` varchar(20) NOT NULL,
  `certificate_type` enum('barangay_clearance','certificate_of_residency','indigency_certificate','business_clearance','good_moral_certificate') NOT NULL,
  `purpose` text NOT NULL,
  `supporting_docs` varchar(255) DEFAULT NULL,
  `status` enum('pending','processing','approved','rejected','released') DEFAULT 'pending',
  `request_date` datetime DEFAULT current_timestamp(),
  `release_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`request_id`),
  UNIQUE KEY `tracking_number` (`tracking_number`),
  KEY `processed_by` (`processed_by`),
  KEY `idx_cert_resident` (`resident_id`),
  KEY `idx_cert_status` (`status`),
  KEY `idx_cert_tracking` (`tracking_number`),
  CONSTRAINT `certificate_requests_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `certificate_requests_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `admin_users` (`admin_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certificate_requests`
--

LOCK TABLES `certificate_requests` WRITE;
/*!40000 ALTER TABLE `certificate_requests` DISABLE KEYS */;
INSERT INTO `certificate_requests` VALUES (3,2,'CERT-2026-197651','barangay_clearance','adww',NULL,'released','2026-09-09 09:37:19','2026-09-09','',1,NULL),(4,2,'CERT-2026-605F66EABB','certificate_of_residency','For School purposes','bc_10915a8b0d18728f5c19119e2c87b6fb.pdf','processing','2026-09-16 14:58:26',NULL,'pagdala ug kwarta',1,NULL);
/*!40000 ALTER TABLE `certificate_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `issue_reports`
--

DROP TABLE IF EXISTS `issue_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `issue_reports` (
  `report_id` int(11) NOT NULL AUTO_INCREMENT,
  `resident_id` int(11) NOT NULL,
  `tracking_number` varchar(20) NOT NULL,
  `category` enum('road_damage','garbage','flooding','street_light','noise_complaint','public_safety','other') NOT NULL,
  `description` text NOT NULL,
  `location` varchar(255) NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `resolution_image` varchar(255) DEFAULT NULL,
  `status` enum('pending','acknowledged','in_progress','resolved','closed') DEFAULT 'pending',
  `priority` enum('low','medium','high','critical') DEFAULT 'medium',
  `remarks` text DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`report_id`),
  UNIQUE KEY `tracking_number` (`tracking_number`),
  KEY `assigned_to` (`assigned_to`),
  KEY `idx_report_resident` (`resident_id`),
  KEY `idx_report_status` (`status`),
  CONSTRAINT `issue_reports_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `issue_reports_ibfk_2` FOREIGN KEY (`assigned_to`) REFERENCES `admin_users` (`admin_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `issue_reports`
--

LOCK TABLES `issue_reports` WRITE;
/*!40000 ALTER TABLE `issue_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `issue_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `resident_id` int(11) DEFAULT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `type` enum('request_update','report_update','announcement','system') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `status` enum('unread','read') DEFAULT 'unread',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `admin_id` (`admin_id`),
  KEY `idx_notif_resident` (`resident_id`),
  KEY `idx_notif_status` (`status`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`admin_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (4,2,NULL,'request_update','Certificate Request Received','Your request for Barangay Clearance (Tracking: CERT-2026-197651) has been received. Processing time: 3 business days.',3,'certificate','read','2026-09-09 09:37:19'),(5,2,NULL,'request_update','Certificate Request Update','Your Barangay Clearance request (CERT-2026-197651) is now being processed.',3,'certificate','read','2026-09-09 16:59:44'),(6,2,NULL,'request_update','Certificate Ready for Pickup','Your Barangay Clearance request (CERT-2026-197651) is ready for pickup at the barangay hall. Please bring a valid ID and the PHP 50.00 processing fee when claiming your document.',3,'certificate','read','2026-09-09 17:00:09'),(7,2,NULL,'request_update','Certificate Ready for Pickup','Your Barangay Clearance request (CERT-2026-197651) is ready for pickup at the barangay hall. Please bring a valid ID and the PHP 50.00 processing fee when claiming your document.',3,'certificate','read','2026-09-09 17:00:15'),(8,2,NULL,'request_update','Certificate Request Received','Your request for Certificate of Residency (Tracking: CERT-2026-605F66EABB) has been received. Processing time: 3 business days.',4,'certificate','read','2026-09-16 14:58:26'),(9,2,NULL,'request_update','Certificate Request Update','Your Certificate of Residency request (CERT-2026-605F66EABB) is now being processed. Remarks: pagdala ug kwarta',4,'certificate','unread','2026-09-26 21:34:08');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `resident_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`resident_id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
INSERT INTO `password_resets` VALUES (2,'23ef5c658586336486f7dc5bfa128c6f13d14b66c8dcfa15ebdf3df8ebdf0897','$2y$10$Bqi/xOzjIaVlMp0tIiC2U.d70gtjCPN0hyIFGi.bEiozYma/RkmUq','2026-11-23 07:41:08');
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `resident_applications`
--

DROP TABLE IF EXISTS `resident_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `resident_applications` (
  `resident_id` int(11) NOT NULL,
  `details` longtext NOT NULL,
  `valid_id` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `review_notes` text DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`resident_id`),
  KEY `reviewed_by` (`reviewed_by`),
  KEY `idx_application_status` (`status`,`submitted_at`),
  CONSTRAINT `resident_applications_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `resident_applications_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `admin_users` (`admin_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resident_applications`
--

LOCK TABLES `resident_applications` WRITE;
/*!40000 ALTER TABLE `resident_applications` DISABLE KEYS */;
INSERT INTO `resident_applications` VALUES (8,'{\"first_name\":\"Vee\",\"middle_name\":\"Fontanilla\",\"last_name\":\"Endico\",\"birthdate\":\"1999-08-22\",\"place_of_birth\":\"Angeles City, Pampanga\",\"gender\":\"Female\",\"civil_status\":\"Single\",\"religion\":\"\",\"purok\":\"Purok 3\",\"phone\":\"09232234351\",\"email\":\"adawdawdawd@gmail.com\",\"voter_status\":\"Registered voter\",\"employment_status\":\"Unemployed\",\"occupation\":\"\",\"household_head\":\"No\",\"emergency_contact\":\"09102873571\",\"family_members\":\"4\",\"education\":\"College\",\"blood_type\":\"O+\",\"special_needs\":\"\"}','bc_9491fe23528b7d40f0935caf157ed40f.png','rejected','sus valid ID',1,'2026-11-23 06:46:47','2026-11-23 06:44:42');
/*!40000 ALTER TABLE `resident_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `residents`
--

DROP TABLE IF EXISTS `residents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `residents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `purok` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `verification_token` varchar(100) DEFAULT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `residents`
--

LOCK TABLES `residents` WRITE;
/*!40000 ALTER TABLE `residents` DISABLE KEYS */;
INSERT INTO `residents` VALUES (2,'Quevenn Endico','quevennendico28@gmail.com','09511915227','Tigbao,  Libagon Southern Leyte','Purok 3','$2y$10$Bqi/xOzjIaVlMp0tIiC2U.d70gtjCPN0hyIFGi.bEiozYma/RkmUq','bc_171e268dc8f89127afcc60c2da98a574.jpg',1,1,NULL,NULL,NULL,'2026-09-02 14:01:32','2026-09-26 21:32:52'),(8,'Vee Fontanilla Endico','adawdawdawd@gmail.com','09232234351','Barangay Tigbao','Purok 3','$2y$10$P5VnmyloaJwDC8QbSXEF6eFmvb3lgE2haslrP.kzw5lBLte69dtGG',NULL,0,0,NULL,NULL,NULL,'2026-11-23 06:44:42','2026-11-23 06:44:42');
/*!40000 ALTER TABLE `residents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `setting_id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'barangay_name','Barangay Tigbao','2026-09-01 19:18:27'),(2,'municipality','Libagon','2026-09-01 19:16:04'),(3,'province','Southern Leyte','2026-09-01 19:16:04'),(4,'region','8','2026-09-01 19:16:04'),(5,'captain_name','Hon. Celestina Rubio','2026-09-01 19:16:04'),(6,'contact_number','09123456789','2026-09-01 19:16:04'),(7,'email','barangaytigbao@gmail.com','2026-09-01 19:16:04'),(8,'address','Tigbao,  Libagon Southern Leyte','2026-09-01 19:16:04'),(9,'office_hours','Monday - Friday    -   8:00  AM - 5:00 PM','2026-09-01 19:16:04'),(10,'clearance_fee','50','2026-09-01 19:16:04'),(11,'residency_fee','50','2026-09-01 19:16:04'),(12,'indigency_fee','0','2026-09-01 19:16:04'),(13,'business_fee','200','2026-09-01 19:16:04'),(14,'good_moral_fee','50','2026-09-01 19:16:04'),(15,'processing_days','3','2026-09-01 19:16:04'),(16,'smtp_host','smtp.gmail.com','2026-09-01 19:16:04'),(17,'smtp_port','587','2026-09-01 19:16:04'),(18,'smtp_user','','2026-09-01 19:16:04'),(19,'sms_api_key','','2026-09-01 19:16:04');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'barangayconnect'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-26 10:43:43
