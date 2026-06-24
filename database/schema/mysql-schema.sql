/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `achievements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `achievements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `priority_factor` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1',
  `sort_num` int DEFAULT NULL,
  `start_day` int NOT NULL DEFAULT '6',
  `seventh_enabled` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `league_matches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `league_matches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `league_round_id` bigint unsigned NOT NULL,
  `first_id` bigint unsigned NOT NULL,
  `first_hifz_goal` double NOT NULL,
  `first_hifz_result` double DEFAULT NULL,
  `first_repeat_goal` double NOT NULL,
  `first_repeat_result` double DEFAULT NULL,
  `first_result_percentage` double DEFAULT NULL,
  `first_points` int DEFAULT NULL,
  `second_id` bigint unsigned DEFAULT NULL,
  `second_hifz_goal` double DEFAULT NULL,
  `second_hifz_result` double DEFAULT NULL,
  `second_repeat_goal` double DEFAULT NULL,
  `second_repeat_result` double DEFAULT NULL,
  `second_result_percentage` double DEFAULT NULL,
  `second_points` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `league_matches_league_round_id_foreign` (`league_round_id`),
  KEY `league_matches_first_id_foreign` (`first_id`),
  KEY `league_matches_second_id_foreign` (`second_id`),
  CONSTRAINT `league_matches_first_id_foreign` FOREIGN KEY (`first_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `league_matches_league_round_id_foreign` FOREIGN KEY (`league_round_id`) REFERENCES `league_rounds` (`id`) ON DELETE CASCADE,
  CONSTRAINT `league_matches_second_id_foreign` FOREIGN KEY (`second_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `league_rounds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `league_rounds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `group` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('scheduled','active','ended') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `normal_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `normal_programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `faraed` int NOT NULL,
  `sunan` int NOT NULL,
  `tahajud` double NOT NULL,
  `duha` tinyint(1) NOT NULL,
  `awabeen` tinyint(1) NOT NULL,
  `witr` tinyint(1) NOT NULL,
  `qiam` double NOT NULL,
  `mokoth` double NOT NULL,
  `bakarah` tinyint(1) NOT NULL,
  `anaam` tinyint(1) NOT NULL,
  `siam` tinyint(1) NOT NULL,
  `awrad` double NOT NULL,
  `hifz` double NOT NULL,
  `zikr` tinyint(1) NOT NULL,
  `mokoth_duha` tinyint(1) NOT NULL,
  `lost_time` double NOT NULL DEFAULT '0',
  `points` double NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `duty` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `normal_programs_student_id_foreign` (`student_id`),
  CONSTRAINT `normal_programs_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `online_availability_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `online_availability_slots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `day_of_week` int NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `online_availability_slots_student_id_foreign` (`student_id`),
  CONSTRAINT `online_availability_slots_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `product_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_category_id` bigint unsigned NOT NULL,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `junior_price` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `products_product_category_id_foreign` (`product_category_id`),
  CONSTRAINT `products_product_category_id_foreign` FOREIGN KEY (`product_category_id`) REFERENCES `product_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `record_id` bigint unsigned NOT NULL,
  `date` date NOT NULL DEFAULT '2024-11-17',
  `e_siam` enum('100%','-30','-60','-120','0%') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `hifz` double(8,2) NOT NULL DEFAULT '0.00',
  `tilawe` int NOT NULL DEFAULT '0',
  `tilawe_m` int NOT NULL DEFAULT '0',
  `zikr` tinyint(1) NOT NULL,
  `traweh` int NOT NULL DEFAULT '0',
  `traweh_full` tinyint(1) NOT NULL,
  `tahjd_hours` double(8,2) NOT NULL DEFAULT '0.00',
  `mkoth` tinyint(1) NOT NULL,
  `doha` tinyint(1) NOT NULL,
  `awabeen` tinyint(1) NOT NULL,
  `wetr` tinyint(1) NOT NULL,
  `fraed` int NOT NULL DEFAULT '0',
  `sinan` int NOT NULL DEFAULT '0',
  `tahlil` int NOT NULL DEFAULT '0',
  `mark` double(8,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `mkoth_doha` tinyint(1) NOT NULL,
  `fraed_on_time` int NOT NULL DEFAULT '0',
  `fjr_on_mosq` tinyint(1) NOT NULL,
  `new_pages` double(8,2) DEFAULT NULL,
  `tikrar_pages` double(8,2) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `programs_student_id_foreign` (`student_id`),
  KEY `programs_record_id_foreign` (`record_id`),
  CONSTRAINT `programs_record_id_foreign` FOREIGN KEY (`record_id`) REFERENCES `records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `programs_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `promise_dones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promise_dones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `promise_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `promise_dones_promise_id_foreign` (`promise_id`),
  CONSTRAINT `promise_dones_promise_id_foreign` FOREIGN KEY (`promise_id`) REFERENCES `promises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `promises`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promises` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `promises_student_id_foreign` (`student_id`),
  CONSTRAINT `promises_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quran_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quran_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `record_id` bigint unsigned NOT NULL,
  `date` date NOT NULL DEFAULT '2024-11-17',
  `new_pages` double NOT NULL DEFAULT '0',
  `old_pages` double NOT NULL DEFAULT '0',
  `rabt_pages` double NOT NULL DEFAULT '0',
  `points` double(8,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `details` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `onlines` int NOT NULL DEFAULT '0',
  `finish_hw` tinyint(1) NOT NULL DEFAULT '0',
  `finish_repeats_hw` tinyint(1) NOT NULL DEFAULT '0',
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reciter_id` bigint unsigned DEFAULT NULL,
  `type` enum('normal','home') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `status` enum('draft','accepted','declined') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'accepted',
  PRIMARY KEY (`id`),
  KEY `quran_records_student_id_foreign` (`student_id`),
  KEY `quran_records_record_id_foreign` (`record_id`),
  KEY `quran_records_reciter_id_foreign` (`reciter_id`),
  CONSTRAINT `quran_records_reciter_id_foreign` FOREIGN KEY (`reciter_id`) REFERENCES `students` (`id`) ON DELETE SET NULL,
  CONSTRAINT `quran_records_record_id_foreign` FOREIGN KEY (`record_id`) REFERENCES `records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quran_records_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quran_surahs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quran_surahs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pages` double(8,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ramadan_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ramadan_programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `mark` double(8,2) DEFAULT NULL,
  `tilaweh` int NOT NULL,
  `tilaweh_m` int NOT NULL,
  `hifz` double(8,2) NOT NULL,
  `suhbah_hours` double(8,2) DEFAULT NULL,
  `suhbah_color` enum('green','yellow','red') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_pages` double(8,2) NOT NULL,
  `new_color` enum('green','yellow','red') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahajud` double(8,2) NOT NULL,
  `mkoth` double NOT NULL,
  `taraweh` int NOT NULL,
  `taraweh_full` tinyint(1) NOT NULL,
  `tahlil` int NOT NULL,
  `faraed` int NOT NULL,
  `sunan` int NOT NULL,
  `duha` tinyint(1) NOT NULL,
  `awabeen` tinyint(1) NOT NULL,
  `wetr` tinyint(1) NOT NULL,
  `faraed_on_time` int NOT NULL,
  `zikr` tinyint(1) NOT NULL,
  `fajr_on_mosque` tinyint(1) NOT NULL,
  `mokoth_duha` tinyint(1) NOT NULL,
  `suhur_on_time` tinyint(1) NOT NULL,
  `program_color` enum('green','yellow','red') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `e_siam` double(8,2) NOT NULL,
  `e_siam_color` enum('green','yellow','red') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bir_points` int DEFAULT NULL,
  `bir_color` enum('green','yellow','red') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mujahada_points` int NOT NULL DEFAULT '0',
  `mujahada_color` enum('green','yellow','red') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `study` double(8,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `zikr_hours` double(8,2) DEFAULT NULL,
  `tikrar_pages` double DEFAULT NULL,
  `tikrar_on_faraed` int DEFAULT NULL,
  `zikr_tahajud` tinyint(1) NOT NULL DEFAULT '0',
  `tikrar_color` enum('green','yellow','red') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ramadan_programs_student_id_foreign` (`student_id`),
  CONSTRAINT `ramadan_programs_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ramadan_situations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ramadan_situations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ramadan_program_id` bigint unsigned NOT NULL,
  `title` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('bir','mujahada') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `positive` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ramadan_bir_situations_ramadan_program_id_foreign` (`ramadan_program_id`),
  CONSTRAINT `ramadan_bir_situations_ramadan_program_id_foreign` FOREIGN KEY (`ramadan_program_id`) REFERENCES `ramadan_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ramadan_student_properties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ramadan_student_properties` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `new_pages_goal` double(8,2) DEFAULT NULL,
  `tilaweh_avg` double(8,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `tikrar_pages_goal` double DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ramadan_student_properties_student_id_unique` (`student_id`),
  CONSTRAINT `ramadan_student_properties_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `record_archives`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `record_archives` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `points` int NOT NULL,
  `details` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL DEFAULT '2024-11-17',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `record_archives_student_id_foreign` (`student_id`),
  CONSTRAINT `record_archives_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `points` int NOT NULL,
  `details` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `category` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL DEFAULT '2024-11-17',
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `records_student_id_foreign` (`student_id`),
  CONSTRAINT `records_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reda_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reda_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reda_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reda_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `points` int NOT NULL,
  `reda_category_id` bigint unsigned NOT NULL,
  `reda_sub_category_id` bigint unsigned DEFAULT NULL,
  `is_negative` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_countable` tinyint(1) NOT NULL DEFAULT '0',
  `icon` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reda_items_reda_category_id_foreign` (`reda_category_id`),
  KEY `reda_items_reda_sub_category_id_foreign` (`reda_sub_category_id`),
  CONSTRAINT `reda_items_reda_category_id_foreign` FOREIGN KEY (`reda_category_id`) REFERENCES `reda_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reda_items_reda_sub_category_id_foreign` FOREIGN KEY (`reda_sub_category_id`) REFERENCES `reda_sub_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reda_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reda_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `reda_item_id` bigint unsigned NOT NULL,
  `points` int NOT NULL,
  `count` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `date` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `reda_records_reda_item_id_foreign` (`reda_item_id`),
  KEY `reda_records_student_id_foreign` (`student_id`),
  CONSTRAINT `reda_records_reda_item_id_foreign` FOREIGN KEY (`reda_item_id`) REFERENCES `reda_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reda_records_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reda_sub_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reda_sub_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reda_category_id` bigint unsigned NOT NULL,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reda_sub_categories_reda_category_id_foreign` (`reda_category_id`),
  CONSTRAINT `reda_sub_categories_reda_category_id_foreign` FOREIGN KEY (`reda_category_id`) REFERENCES `reda_categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `repeat_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `repeat_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `repeat_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `repeats` int NOT NULL,
  `date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `mark` double(8,2) DEFAULT NULL,
  `notes` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total` int NOT NULL DEFAULT '0',
  `reciter_id` bigint unsigned DEFAULT NULL,
  `method` enum('l','o','p','s','h','m') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` enum('normal','home') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `status` enum('draft','accepted','declined') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'accepted',
  PRIMARY KEY (`id`),
  KEY `repeat_records_repeat_id_foreign` (`repeat_id`),
  KEY `repeat_records_reciter_id_foreign` (`reciter_id`),
  KEY `repeat_records_student_id_foreign` (`student_id`),
  CONSTRAINT `repeat_records_reciter_id_foreign` FOREIGN KEY (`reciter_id`) REFERENCES `students` (`id`) ON DELETE SET NULL,
  CONSTRAINT `repeat_records_repeat_id_foreign` FOREIGN KEY (`repeat_id`) REFERENCES `repeats` (`id`) ON DELETE CASCADE,
  CONSTRAINT `repeat_records_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `repeats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `repeats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `repeats` int NOT NULL,
  `points` int unsigned NOT NULL DEFAULT '0',
  `last_repeat` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `repeats_student_id_foreign` (`student_id`),
  CONSTRAINT `repeats_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `salah_nabis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `salah_nabis` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `quantity` int NOT NULL,
  `form` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `salah_nabis_student_id_foreign` (`student_id`),
  CONSTRAINT `salah_nabis_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `start_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `duration` int NOT NULL,
  `group` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `students` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','paused','ended') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `result` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sila_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sila_programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `tawasul_parents` tinyint(1) NOT NULL,
  `siwak` tinyint(1) NOT NULL,
  `iqam_salah` int NOT NULL,
  `doaa_abi_dardaa` tinyint(1) NOT NULL,
  `athkar_salah` int NOT NULL,
  `aafat_lisan` tinyint(1) NOT NULL,
  `salah_in_mubah` int NOT NULL,
  `salah_in_time` int NOT NULL,
  `qadaa_hajat_alakh` tinyint(1) NOT NULL,
  `ibtisama` tinyint(1) NOT NULL,
  `drink_sitting` tinyint(1) NOT NULL,
  `mukuth` tinyint(1) NOT NULL,
  `ayat_kursi` int NOT NULL,
  `thanks` tinyint(1) NOT NULL,
  `doaa_tawajoh` int NOT NULL,
  `salam` tinyint(1) NOT NULL,
  `istishfaa` tinyint(1) NOT NULL,
  `aadab_tarik` tinyint(1) NOT NULL,
  `isbagh_wodoo` tinyint(1) NOT NULL,
  `basmalah` tinyint(1) NOT NULL,
  `keep_in_wodoo` tinyint(1) NOT NULL,
  `bir_parents` tinyint(1) NOT NULL,
  `tahleel` tinyint(1) NOT NULL,
  `sleep_sunan` tinyint(1) NOT NULL,
  `taridat` tinyint(1) NOT NULL,
  `points` double NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `jumaa_tabkeer` tinyint(1) NOT NULL DEFAULT '0',
  `jumaa_kahef` tinyint(1) NOT NULL DEFAULT '0',
  `jumaa_ightisal` tinyint(1) NOT NULL DEFAULT '0',
  `jumaa_salah_nabi` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `sila_programs_student_id_foreign` (`student_id`),
  CONSTRAINT `sila_programs_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_achievement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_achievement` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `achievement_id` bigint unsigned NOT NULL,
  `student_name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `group_name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `dirty` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_achievement_date_index` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_permission`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_permission` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_permission_student_id_foreign` (`student_id`),
  KEY `student_permission_permission_id_foreign` (`permission_id`),
  CONSTRAINT `student_permission_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_permission_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `students` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `landline` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `home_address_area` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `home_address_latitude` decimal(9,7) DEFAULT NULL,
  `home_address_longitude` decimal(10,7) DEFAULT NULL,
  `year_of_birth` smallint unsigned DEFAULT NULL,
  `attendance_count` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `group` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '/default_student_image.png',
  `sort_num` int DEFAULT NULL,
  `secret_code` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `coins` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '0',
  `idle` tinyint(1) NOT NULL DEFAULT '0',
  `seventh_rule_flag` tinyint(1) NOT NULL DEFAULT '1',
  `on_ijaza` tinyint(1) NOT NULL DEFAULT '0',
  `phone` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_entries` (
  `sequence` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch_id` char(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `family_hash` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `should_display_on_index` tinyint(1) NOT NULL DEFAULT '1',
  `type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`sequence`),
  UNIQUE KEY `telescope_entries_uuid_unique` (`uuid`),
  KEY `telescope_entries_batch_id_index` (`batch_id`),
  KEY `telescope_entries_family_hash_index` (`family_hash`),
  KEY `telescope_entries_created_at_index` (`created_at`),
  KEY `telescope_entries_type_should_display_on_index_index` (`type`,`should_display_on_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_entries_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_entries_tags` (
  `entry_uuid` char(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tag` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  KEY `telescope_entries_tags_entry_uuid_tag_index` (`entry_uuid`,`tag`),
  KEY `telescope_entries_tags_tag_index` (`tag`),
  CONSTRAINT `telescope_entries_tags_entry_uuid_foreign` FOREIGN KEY (`entry_uuid`) REFERENCES `telescope_entries` (`uuid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_monitoring`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_monitoring` (
  `tag` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `truth_lost_times`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `truth_lost_times` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `truth_program_id` bigint unsigned NOT NULL,
  `hours` double NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `truth_lost_times_truth_program_id_foreign` (`truth_program_id`),
  CONSTRAINT `truth_lost_times_truth_program_id_foreign` FOREIGN KEY (`truth_program_id`) REFERENCES `truth_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `truth_normal_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `truth_normal_programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `truth_program_id` bigint unsigned NOT NULL,
  `faraed` int NOT NULL,
  `sunan` int NOT NULL,
  `mokoth` double NOT NULL,
  `bakarah` tinyint(1) NOT NULL,
  `anaam` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `truth_normal_programs_truth_program_id_foreign` (`truth_program_id`),
  CONSTRAINT `truth_normal_programs_truth_program_id_foreign` FOREIGN KEY (`truth_program_id`) REFERENCES `truth_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `truth_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `truth_programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `tarteel_pages` double NOT NULL,
  `online_ini` tinyint(1) NOT NULL,
  `prep_repeat_records_ids` json NOT NULL,
  `prep_hifz_records_ids` json NOT NULL,
  `quranic_prayer_repeat_records_ids` json NOT NULL,
  `prep_time` double(8,2) NOT NULL,
  `quranic_prayer_r_number` int NOT NULL,
  `quranic_prayer_pages` double DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `truth_programs_student_id_foreign` (`student_id`),
  CONSTRAINT `truth_programs_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `truth_situations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `truth_situations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `truth_program_id` bigint unsigned NOT NULL,
  `type` enum('parents','siblings','chores') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_positive` tinyint(1) NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_corrected` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `truth_situations_truth_program_id_foreign` (`truth_program_id`),
  CONSTRAINT `truth_situations_truth_program_id_foreign` FOREIGN KEY (`truth_program_id`) REFERENCES `truth_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `truth_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `truth_tickets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `truth_program_id` bigint unsigned DEFAULT NULL,
  `student_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `category` enum('tarteel','quranic_prayer','online','situation','lost_time','program','spend','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `tickets` double NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `truth_tickets_student_id_foreign` (`student_id`),
  KEY `truth_tickets_truth_program_id_foreign` (`truth_program_id`),
  CONSTRAINT `truth_tickets_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  CONSTRAINT `truth_tickets_truth_program_id_foreign` FOREIGN KEY (`truth_program_id`) REFERENCES `truth_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_sessions` (
  `id` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_sessions_user_id_index` (`user_id`),
  KEY `user_sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'2018_08_08_100000_create_telescope_entries_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'2019_12_14_000001_create_personal_access_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'2020_03_25_142703_create_students_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'2020_03_25_143218_create_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2020_03_27_130932_add_group_column_to_students_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2020_03_27_140117_add_image_column_to_students_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2020_03_29_163447_add_category_column_to_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2020_04_01_153457_add_date_column_to_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2020_04_03_184738_add_sort_num_column_to_students_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2020_04_07_172743_create_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'2020_04_21_225003_create_rules_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'2020_04_22_211842_add_orders_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'2020_04_24_122532_add_secret_code_column_to_students_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'2020_04_24_135436_create_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (15,'2020_04_25_092108_add_orders_tilawe_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (16,'2020_04_25_092544_add_orders_tilawe_m_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (17,'2020_04_25_092601_add_orders_tahlil_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (18,'2020_04_25_092609_add_orders_hifz_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (19,'2020_04_25_092618_add_orders_traweh_full_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (20,'2020_04_25_092627_add_orders_tahjd_hours_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (21,'2020_04_30_134828_add_orders_daily_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (22,'2020_04_30_144917_add_orders_e_siam_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (23,'2020_04_30_145007_add_orders_zikr_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (24,'2020_04_30_145030_add_orders_mkoth_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (25,'2020_04_30_145055_add_orders_doha_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (26,'2020_04_30_145114_add_orders_traweh_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (27,'2020_05_01_134030_create_product_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (28,'2020_05_01_135242_create_products_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (29,'2020_05_04_131905_create_orders_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (30,'2020_05_10_120154_add_coins_to_students_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (31,'2020_05_25_021024_create_ramadan_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (32,'2020_05_25_022639_drop_orders_columns_from_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (33,'2020_06_07_082308_drop_ramadan_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (34,'2020_06_07_082906_create_daily_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (35,'2020_06_07_155936_create_quran_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (36,'2020_07_06_150055_create_quran_surahs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (37,'2020_08_22_150042_add_priority_factor_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (38,'2020_08_22_153231_add_junior_price_to_products_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (39,'2021_04_11_200158_remove_slah_mhd_from_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (40,'2021_04_11_200335_add_mkoth_doha_column_to_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (41,'2021_04_11_205221_add_fraed_on_time_column_to_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (42,'2021_04_12_161934_create_ramadan_archives_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (43,'2021_04_12_214740_create_record_archives_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (44,'2021_04_12_220559_add_fjr_on_mosq_column_to_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (45,'2021_04_14_144345_add_pages_columns_to_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (46,'2021_05_30_172702_create_repeats_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (47,'2021_06_02_194509_remove_repeat_pages_from_quran_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (48,'2021_06_05_150208_remove_makhzon_page_column_from_quran_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (49,'2021_06_12_110802_create_repeats_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (50,'2021_06_12_161549_add_finish_repeats_hw_column_to_quran_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (51,'2021_06_16_151906_add_new_first_half_column_to_quran_record',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (52,'2021_11_06_181956_create_salh_mhds_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (53,'2022_02_24_180631_add_columns_to_repeat_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (54,'2022_04_01_202336_enable_soft_delete_for_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (55,'2022_04_01_204756_enable_soft_delete_for_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (56,'2022_06_06_200242_create_achievements_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (57,'2022_06_06_201443_create_student_achievement_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (58,'2022_06_10_084052_index_date_column_in_student_achievement_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (59,'2022_07_12_155117_drop_daily_program_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (60,'2022_07_12_155729_drop_orders_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (61,'2022_07_13_081021_update_default_values_of_quran_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (62,'2022_07_13_121651_drop_secret_code_column_from_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (63,'2022_07_14_173632_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (64,'2022_09_17_141412_add_surah_name_column_to_quran_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (65,'2022_09_17_142924_drop_new_first_half_from_quran_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (66,'2022_09_29_162900_create_salah_nabis_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (67,'2022_09_29_202457_create_sila_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (68,'2022_10_06_155536_add_total_column_to_repeat_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (69,'2022_10_06_180013_add_jumaa_columns_to_sila_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (70,'2022_10_14_180852_create_permissions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (71,'2022_10_14_181211_create_student_permission_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (72,'2022_10_15_193434_drop_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (73,'2022_10_15_194200_add_reciter_id_column_to_quran_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (74,'2022_10_15_194220_add_reciter_id_column_to_repeat_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (75,'2022_10_28_180217_add_sort_num_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (76,'2022_10_29_065102_add_slug_column_to_permissions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (77,'2022_11_05_201041_add_idle_column_to_students_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (78,'2022_11_10_205626_create_normal_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (79,'2022_11_17_205435_add_method_column_to_repeat_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (80,'2022_11_18_135857_add_slug_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (81,'2022_11_21_205140_change_method_type_in_repeat_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (82,'2022_12_02_120707_create_sessions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (83,'2023_03_21_184030_recreate_ramadan_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (84,'2023_03_22_082745_create_ramadan_student_properties_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (85,'2023_03_22_125735_create_ramadan_bir_situations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (86,'2023_03_25_130937_change_mkoth_in_ramadan_programs',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (87,'2023_03_25_140925_drop_legacy_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (88,'2023_04_08_094653_add_study_column_to_ramadan_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (89,'2023_04_08_095547_add_mujahada_to_ramadan_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (90,'2023_05_07_185235_add_start_day_column_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (91,'2023_06_03_185807_add_type_and_status_to_quran_and_repeat_records',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (92,'2023_06_03_192256_create_truth_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (93,'2023_06_05_155048_create_truth_situations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (94,'2023_06_05_155536_create_truth_lost_times_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (95,'2023_06_05_155630_create_truth_normal_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (96,'2023_06_05_182052_create_truth_tickets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (97,'2023_06_09_195815_add_quranic_prayer_pages_to_truth_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (98,'2023_06_10_120422_add_truth_program_id_to_truth_tickets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (99,'2023_06_21_193719_add_details_column_to_truth_tickets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (100,'2023_07_18_181504_add_seventh_rule_flag_in_students_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (101,'2023_09_07_180832_create_league_rounds_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (102,'2023_09_07_181926_create_league_matches_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (103,'2023_09_19_191605_add_lost_time_to_normal_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (104,'2023_09_19_193603_add_form_to_salah_nabis_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (105,'2023_10_24_205844_add_duty_column_to_normal_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (106,'2023_12_01_175248_add_seventh_enabled_to_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (107,'2024_03_05_203814_create_reda_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (108,'2024_03_05_203850_create_reda_sub_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (109,'2024_03_05_203948_create_reda_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (110,'2024_03_05_205058_create_reda_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (111,'2024_03_11_084953_add_is_countable_and_icon_to_reda_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (112,'2024_03_12_100420_add_date_to_reda_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (113,'2024_03_14_113204_add_zikr_hours_to_ramadan_programs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (114,'2024_05_22_190017_add_on_ijaza_to_students_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (115,'2024_06_08_103401_update_type_in_repeat_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (116,'2025_02_19_144502_add_phone_to_students_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (117,'2025_02_19_151050_create_online_availability_slots_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (118,'2025_03_01_113649_add_tikrar_pages_goal_to_ramadan_student_properties_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (119,'2025_03_01_113749_add_columns_to_ramadan_programs_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (120,'2025_03_01_123514_add_tikrar_color_to_ramadan_programs_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (121,'2025_04_28_181750_create_promises_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (122,'2025_04_28_182356_create_promise_dones_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (123,'2025_08_25_044829_restore_users_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (124,'2025_08_25_050604_extend_students_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (125,'2025_09_21_130256_add_student_id_to_repeat_records_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (126,'2025_09_21_142936_add_points_to_repeats_table',4);
