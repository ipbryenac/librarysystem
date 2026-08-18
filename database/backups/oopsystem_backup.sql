DROP DATABASE IF EXISTS `oopsystem`;
-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for oopsystem
CREATE DATABASE IF NOT EXISTS `oopsystem` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `oopsystem`;

-- Dumping structure for table oopsystem.books
CREATE TABLE IF NOT EXISTS `books` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `isbn` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `author` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` bigint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `date_added` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `books_isbn_unique` (`isbn`),
  KEY `books_category_foreign` (`category_id`),
  CONSTRAINT `books_category_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.books: ~6 rows (approximately)
INSERT INTO `books` (`id`, `name`, `isbn`, `author`, `category_id`, `is_active`, `date_added`, `created_at`, `updated_at`, `deleted_at`) VALUES
	(4, 'The Complete Novels of Jane Austen', 'ISBN-O8XZ0JNK6IUY', 'Jane Austen', 4, 1, '2025-12-09 19:01:01', NULL, '2025-12-09 19:01:01', NULL),
	(5, 'Dracula', 'ISBN-QB0I8MDOXECT', 'Bram Stoker', 4, 1, '2025-12-09 19:06:22', NULL, '2025-12-09 19:06:22', NULL),
	(6, 'The Pragmmatic Programmer', 'ISBN-IMVFTA70WNF1', 'Andrew Hunt and David Thomas', 6, 1, '2025-12-09 19:55:49', NULL, '2025-12-09 19:55:49', NULL),
	(7, 'The Eve of St. Agnes', 'ISBN-QFEX9LU01SPB', 'John Keats', 7, 1, '2025-12-09 20:11:47', NULL, '2025-12-09 20:12:01', '2025-12-09 20:12:01'),
	(8, 'The Eve of St. Agnes', 'ISBN-JUC7YXMYKUH0', 'John Keats', 7, 1, '2025-12-09 20:25:24', NULL, '2025-12-09 20:25:24', NULL),
	(9, 'lyca', 'ISBN-86YT5GONINVQ', 'lyca', 5, 1, '2025-12-16 22:35:00', NULL, '2025-12-16 22:35:00', NULL);

-- Dumping structure for table oopsystem.cache
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.cache: ~2 rows (approximately)
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
	('keats-library-collection-cache-s.pbndandin@usm.edu.ph|127.0.0.1', 'i:1;', 1765336480),
	('keats-library-collection-cache-s.pbndandin@usm.edu.ph|127.0.0.1:timer', 'i:1765336480;', 1765336480);

-- Dumping structure for table oopsystem.cache_locks
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.cache_locks: ~0 rows (approximately)

-- Dumping structure for table oopsystem.categories
CREATE TABLE IF NOT EXISTS `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `date_added` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.categories: ~4 rows (approximately)
INSERT INTO `categories` (`id`, `name`, `is_active`, `date_added`, `updated_at`) VALUES
	(4, 'Anthology', 1, '2025-12-09 19:00:29', '2025-12-09 19:00:29'),
	(5, 'Epistolary/Novel', 1, '2025-12-09 19:05:55', '2025-12-09 19:05:55'),
	(6, 'Programming', 1, '2025-12-09 19:55:25', '2025-12-09 19:55:25'),
	(7, 'Poetryy', 1, '2025-12-09 20:11:26', '2025-12-09 20:13:01');

-- Dumping structure for table oopsystem.failed_jobs
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.failed_jobs: ~0 rows (approximately)

-- Dumping structure for table oopsystem.jobs
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.jobs: ~0 rows (approximately)

-- Dumping structure for table oopsystem.job_batches
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.job_batches: ~0 rows (approximately)

-- Dumping structure for table oopsystem.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.migrations: ~19 rows (approximately)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_users_table', 1),
	(2, '0001_01_01_000001_create_cache_table', 1),
	(3, '0001_01_01_000002_create_jobs_table', 1),
	(4, '2025_11_01_000000_create_categories_table.', 1),
	(5, '2025_11_25_173520_create_books_table', 1),
	(6, '2025_11_25_173608_create_students_table', 1),
	(7, '2025_11_25_173629_create_transaction_table', 1),
	(8, '2025_12_07_182543_rename_category_to_category_id_in_books_table', 2),
	(9, '2025_12_07_183723_rename_category_to_category_id_in_books_table', 3),
	(10, '2025_12_08_043405_add_multiple_columns_to_users', 4),
	(11, '2025_12_08_051341_add_firstname_middlename_lastname_to_users_table', 5),
	(12, '2025_12_08_052632_drop_name_column_from_users_table', 6),
	(13, '2025_12_08_081313_modify_student_id_column_in_users_table', 7),
	(14, '2025_12_08_150652_add_date_added_on_transaction_table', 8),
	(15, '2025_12_08_152703_add_date_added_on_transaction_table', 9),
	(17, '2025_12_08_163554_update_student_user_foreign_key_action', 10),
	(20, '2025_12_09_235250_make_course_and_year_level_nullable_in_users_table', 11),
	(21, '2025_12_10_99999_enforce_book_student_delete_restriction', 11),
	(22, '2025_12_10_022326_add_soft_deletes_to_books_table', 12),
	(23, '2025_12_10_024914_add_return_date_to_transaction_table', 13);

-- Dumping structure for table oopsystem.password_reset_tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.password_reset_tokens: ~0 rows (approximately)

-- Dumping structure for table oopsystem.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.sessions: ~2 rows (approximately)
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
	('geHBqRPnLKKI1WB8BwAQNpzzdbyuFfiVujAf5M0k', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiYUlkSUhIT0lER1VxRWhWVm9Vb0M2Q3JrNG9lMllnUVNPdWVidEJoViI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9kYXNoYm9hcmQiO3M6NToicm91dGUiO3M6OToiZGFzaGJvYXJkIjt9czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTt9', 1765341227),
	('JzSMk8PgnFRbQpWZoWPfws3A0JpHD0Bm9pca4fVm', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:146.0) Gecko/20100101 Firefox/146.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoienFUZnR2OTdENUlENml3RzRmWGVKRWx3TkZsbng1R2M3RW5WQlllZCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9fQ==', 1765953463);

-- Dumping structure for table oopsystem.students
CREATE TABLE IF NOT EXISTS `students` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `student_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `lastname` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `firstname` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `middlename` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `course` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `year_level` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `students_student_id_unique` (`student_id`),
  UNIQUE KEY `students_email_unique` (`email`),
  KEY `students_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.students: ~5 rows (approximately)
INSERT INTO `students` (`id`, `user_id`, `student_id`, `lastname`, `firstname`, `middlename`, `email`, `course`, `year_level`, `created_at`, `updated_at`) VALUES
	(4, 5, '432', 'Durden', 'Tyler', 'Club', '11@usm.edu.ph', 'BSCS', 2, '2025-12-09 18:11:05', '2025-12-09 19:04:57'),
	(5, 6, '24-57917', 'Espartero', 'Fretchelyn', 'Salinas', 's.fcnespartero@usm.edu.ph', 'BPAD', 2, '2025-12-09 19:02:25', '2025-12-09 19:02:25'),
	(6, 8, '24-94677', 'Dandin', 'Prince Bryan', 'Casquite', 's.pbndandin@usm.edu.ph', 'BSCS', 2, '2025-12-09 19:09:28', '2025-12-09 19:09:28'),
	(7, 10, '1252', 'Dumasig', 'Danilo', 'Bongoc', 's.dbdumasig@usm.edu.ph', 'BSIT', 3, '2025-12-09 19:52:59', '2025-12-09 20:23:45'),
	(8, 11, '98765', 'Peralta', 'Lyca', 'Tuma-ob', 'lycaperalta@usm.edu.ph', 'Medtech', 2, '2025-12-16 22:35:59', '2025-12-16 22:35:59');

-- Dumping structure for table oopsystem.transaction
CREATE TABLE IF NOT EXISTS `transaction` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `txn_no` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `book_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `by` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_added` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_borrowed` datetime NOT NULL,
  `due_date` date NOT NULL,
  `return_date` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transaction_book_id_foreign` (`book_id`),
  KEY `transaction_student_id_foreign` (`student_id`),
  CONSTRAINT `transaction_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `transaction_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.transaction: ~7 rows (approximately)
INSERT INTO `transaction` (`id`, `txn_no`, `book_id`, `student_id`, `by`, `date_added`, `date_borrowed`, `due_date`, `return_date`, `created_at`, `updated_at`) VALUES
	(7, 'TXN-6DRROSQO', 5, 4, 'admin: Prince Bryan Dandin', '2025-12-09 19:02:58', '2025-12-10 03:02:58', '2025-12-24', NULL, '2025-12-09 19:02:58', '2025-12-09 19:07:14'),
	(8, 'TXN-V8OFTBGU', 4, 4, 'admin: Prince Bryan Dandin', '2025-12-09 19:06:45', '2025-12-10 03:06:45', '2025-12-24', NULL, '2025-12-09 19:06:45', '2025-12-09 19:06:45'),
	(9, 'TXN-06A8XJVF', 4, 5, 'admin: Prince Bryan Dandin', '2025-12-09 19:07:34', '2025-12-10 03:07:34', '2025-12-24', NULL, '2025-12-09 19:07:34', '2025-12-09 19:07:34'),
	(10, 'TXN-ZUTEEOKH', 5, 6, 'admin: Prince Bryan Dandin', '2025-12-09 19:09:56', '2025-12-10 03:09:56', '2025-12-24', NULL, '2025-12-09 19:09:56', '2025-12-09 19:09:56'),
	(11, 'TXN-ENRETE0Q', 6, 6, 'admin: Prince Bryan Dandin', '2025-12-09 19:56:17', '2025-12-10 03:56:17', '2025-12-24', NULL, '2025-12-09 19:56:17', '2025-12-09 19:56:17'),
	(13, 'TXN-LLHNIRJ3', 6, 7, 'admin: Prince Bryan Dandin', '2025-12-09 20:24:13', '2025-12-10 04:24:13', '2025-12-24', NULL, '2025-12-09 20:24:13', '2025-12-09 20:24:13'),
	(14, 'TXN-CIPRNSMF', 8, 7, 'admin: Prince Bryan Dandin', '2025-12-09 20:33:23', '2025-12-10 04:33:23', '2025-12-24', NULL, '2025-12-09 20:33:23', '2025-12-09 20:33:23');

-- Dumping structure for table oopsystem.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `lastname` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `firstname` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `middlename` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `course` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year_level` int DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'student',
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table oopsystem.users: ~4 rows (approximately)
INSERT INTO `users` (`id`, `student_id`, `lastname`, `firstname`, `middlename`, `email`, `course`, `year_level`, `email_verified_at`, `password`, `role`, `remember_token`, `created_at`, `updated_at`) VALUES
	(1, '24-94677', 'Dandin', 'Prince Bryan', 'Casquite', 'princebryandandin@icloud.com', 'BSCS', 2, NULL, '$2y$12$a/qvRx3/aAt4VOJGbI7Kv.SVXiS9eDRZi1twXg7eRQt2bRuB4bmq2', 'admin', NULL, '2025-12-09 17:27:33', '2025-12-09 17:27:33'),
	(7, '24-94677-s', 'Dandin', 'Prince Bryan', 'Casquite', 's.pbbndandin@usm.edu.ph', 'BSCS', 2, NULL, '$2y$12$1vfCNO.8B35c1ZSJi7tyL.9fQ1lYBymHk2pLD1JD9mkJZh5wUHYo2', 'student', NULL, '2025-12-09 19:08:41', '2025-12-09 19:08:41'),
	(10, '1252', 'Dumasig', 'Danilo', 'Bongoc', 's.dbdumasig@usm.edu.ph', 'BSCS', 2, NULL, '$2y$12$K9jnfNnZ5RbNg10.RL5YsulCidedMVKERdi38j2Ep57OgJUWte296', 'student', NULL, '2025-12-09 19:52:59', '2025-12-09 19:52:59'),
	(11, '98765', 'Peralta', 'Lyca', 'Tuma-ob', 'lycaperalta@usm.edu.ph', 'Medtech', 2, NULL, '$2y$12$L.yu2/d1rsjwMUeeGa2dFOBwzZ8nbR0regpBb4dxy2sI2L.sLiRtC', 'student', NULL, '2025-12-16 22:35:59', '2025-12-16 22:35:59');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
