-- TC Hub - Fixed Database Import for Plesk
-- This file is reordered to prevent Foreign Key errors
-- and removes "CREATE DATABASE" commands to work in shared hosting

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- --------------------------------------------------------

-- 1. Drop tables in reverse order (Child -> Parent)
DROP TABLE IF EXISTS `reactions`;
DROP TABLE IF EXISTS `saved_scripts`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `scripts`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- --------------------------------------------------------

-- 2. Create Users Table (Parent)
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `discord_id` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `discriminator` varchar(10) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `avatar_url` text DEFAULT NULL,
  `access_token` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `has_vip_role` tinyint(1) DEFAULT 0,
  `discord_roles` text DEFAULT NULL,
  `vip_checked_at` timestamp NULL DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `discord_id` (`discord_id`),
  KEY `idx_discord_id` (`discord_id`),
  KEY `idx_vip` (`has_vip_role`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table tc_hub.users
INSERT INTO `users` (`id`, `discord_id`, `username`, `discriminator`, `email`, `avatar_url`, `access_token`, `created_at`, `last_login`, `has_vip_role`, `discord_roles`, `vip_checked_at`, `is_admin`) VALUES
	(1, '1027721362174902296', 'sayed_131', '0', 'sayed.shakib1313@gmail.com', 'https://cdn.discordapp.com/avatars/1027721362174902296/bb2ee007f205fe0b3d0a4e91d92e1fea.png', 'MTQ0ODgwNzI2NzA3NDgzODYzMA.9733A95OQyBS9Lp0TO78MgedBioztC', '2026-01-09 12:25:43', '2026-01-09 16:03:37', 0, '["1034607063172661258","1031537222215806996","1045114733663096862"]', '2026-01-09 16:03:37', 0),
	(20, '827216359917617253', 'afg6943', '0', 'sayed.afg1515@gmail.com', 'https://cdn.discordapp.com/avatars/827216359917617253/0b574865ceb754dc4a6bb8abd0a9376f.png', 'MTQ0ODgwNzI2NzA3NDgzODYzMA.cBGjCzA4vOkr28OMmp84YoIaEFxP3H', '2026-01-09 15:07:41', '2026-01-09 15:08:26', 0, '[]', '2026-01-09 15:08:26', 0),
	(22, '1390104696936726671', 'fatema_313', '0', 'sayed.shakib.afganestan@gmail.com', 'https://cdn.discordapp.com/avatars/1390104696936726671/d1f84704b27a746b3f170218663ffea6.png', 'MTQ0ODgwNzI2NzA3NDgzODYzMA.zKmH6KYz4asIdyZVDnkceCa08a0L7H', '2026-01-09 15:09:17', '2026-01-09 15:09:36', 1, '["1031537213315485778","1031537231350992938","1112747772504981524"]', '2026-01-09 15:09:36', 0);

-- --------------------------------------------------------

-- 3. Create Categories Table (Parent)
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_vip` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_slug` (`slug`),
  KEY `idx_vip` (`is_vip`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table tc_hub.categories
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`, `created_at`, `is_vip`) VALUES
	(1, 'All Scripts', 'all-scripts', 'fa-home', '2026-01-09 11:55:06', 0),
	(2, 'User Leaks', 'user-leaks', 'fa-video', '2026-01-09 11:55:06', 0),
	(3, 'Dump', 'dump', 'fa-database', '2026-01-09 11:55:06', 0),
	(4, 'Scripts', 'scripts', 'fa-code', '2026-01-09 11:55:06', 0),
	(5, 'MLO', 'mlo', 'fa-building', '2026-01-09 11:55:06', 0),
	(6, 'Clothes', 'clothes', 'fa-tshirt', '2026-01-09 11:55:06', 0),
	(7, 'Weapons', 'weapons', 'fa-gun', '2026-01-09 11:55:06', 0),
	(8, 'Vehicles', 'vehicles', 'fa-car', '2026-01-09 11:55:06', 0),
	(9, 'AntiCheat', 'anticheat', 'fa-shield-alt', '2026-01-09 11:55:06', 0),
	(10, 'Tool', 'tool', 'fa-tools', '2026-01-09 11:55:06', 0),
	(11, 'HUD', 'hud', 'fa-desktop', '2026-01-09 11:55:06', 0),
	(12, 'Loading Screen', 'loading-screen', 'fa-spinner', '2026-01-09 11:55:06', 0),
	(13, 'VIP', 'vip', 'fa-crown', '2026-01-09 14:20:33', 1);

-- --------------------------------------------------------

-- 4. Create Scripts Table (Depends on Users, Categories)
CREATE TABLE IF NOT EXISTS `scripts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `thumbnail_url` text DEFAULT NULL,
  `download_url` text DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT NULL,
  `tebex_url` varchar(255) DEFAULT NULL,
  `file_size` bigint(20) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `downloads` int(11) DEFAULT 0,
  `is_new` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `scripts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scripts_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table tc_hub.scripts
INSERT INTO `scripts` (`id`, `user_id`, `category_id`, `title`, `description`, `thumbnail_url`, `download_url`, `youtube_url`, `tebex_url`, `file_size`, `views`, `downloads`, `is_new`, `created_at`, `updated_at`) VALUES
	(1, 1, 4, 'Qs banking', 'this is script for banking', 'uploads/images/thumb_6960f812494d5.png', 'uploads/files/file_6960f8124961c.zip', 'https://youtu.be/DC6xoRlDKRg', 'https://www.quasar-store.com/', 264774, 19, 1, 1, '2026-01-09 12:44:02', '2026-01-09 16:14:31'),
	(2, 1, 5, 'sss', 'sss', 'uploads/images/thumb_69610594812cc.png', 'uploads/files/file_696105948142a.zip', 'https://www.youtube.com/@0resmonstudio', 'https://www.youtube.com/@0resmonstudio', 23318, 3, 1, 1, '2026-01-09 13:41:40', '2026-01-09 16:14:26'),
	(3, 1, 13, 'hello i need totest this shit', 'ssssss', 'uploads/images/thumb_696117f9f2260.png', 'uploads/files/file_696117f9f237a.zip', 'https://youtu.be/DC6xoRlDKRg', 'https://www.quasar-store.com/', 1338397, 4, 3, 1, '2026-01-09 15:00:09', '2026-01-09 16:17:25');

-- --------------------------------------------------------

-- 5. Create Comments Table (Depends on Scripts, Users)
CREATE TABLE IF NOT EXISTS `comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `script_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_script` (`script_id`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`script_id`) REFERENCES `scripts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table tc_hub.comments
INSERT INTO `comments` (`id`, `script_id`, `user_id`, `comment`, `created_at`) VALUES
	(1, 1, 1, 'sss', '2026-01-09 12:44:26'),
	(2, 1, 1, 'sss', '2026-01-09 12:44:26'),
	(3, 1, 1, 'ss', '2026-01-09 12:44:29'),
	(4, 1, 1, 'ss', '2026-01-09 12:44:29'),
	(5, 1, 1, 's', '2026-01-09 13:17:14'),
	(6, 1, 1, 's', '2026-01-09 13:17:14'),
	(7, 1, 1, 'hello test', '2026-01-09 13:18:07'),
	(8, 1, 1, 'hello test', '2026-01-09 13:18:07'),
	(9, 3, 1, 's', '2026-01-09 15:00:54'),
	(10, 3, 1, 'hello', '2026-01-09 16:03:58');

-- --------------------------------------------------------

-- 6. Create Saved Scripts Table (Depends on Users, Scripts)
CREATE TABLE IF NOT EXISTS `saved_scripts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `script_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_save` (`user_id`,`script_id`),
  KEY `script_id` (`script_id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `saved_scripts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `saved_scripts_ibfk_2` FOREIGN KEY (`script_id`) REFERENCES `scripts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table tc_hub.saved_scripts
INSERT INTO `saved_scripts` (`id`, `user_id`, `script_id`, `created_at`) VALUES
	(2, 1, 3, '2026-01-09 15:53:56');

-- --------------------------------------------------------

-- 7. Create Reactions Table (Depends on Scripts, Users)
CREATE TABLE IF NOT EXISTS `reactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `script_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `emoji` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_reaction` (`script_id`,`user_id`),
  KEY `user_id` (`user_id`),
  KEY `idx_script` (`script_id`),
  CONSTRAINT `reactions_ibfk_1` FOREIGN KEY (`script_id`) REFERENCES `scripts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reactions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=94 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
