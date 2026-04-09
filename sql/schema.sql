-- spoo.me PHP — Database Schema
-- Run this SQL or use install.php to auto-create tables

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) UNIQUE NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `email_verified` TINYINT(1) DEFAULT 0,
    `verify_token` VARCHAR(64) NULL,
    `verify_expires` DATETIME NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `urls` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `alias` VARCHAR(16) UNIQUE NOT NULL,
    `long_url` TEXT NOT NULL,
    `owner_id` INT NULL,
    `password_hash` VARCHAR(255) NULL,
    `block_bots` TINYINT(1) DEFAULT 0,
    `max_clicks` INT NULL,
    `expire_after` DATETIME NULL,
    `status` ENUM('ACTIVE','INACTIVE','EXPIRED','BLOCKED') DEFAULT 'ACTIVE',
    `private_stats` TINYINT(1) DEFAULT 1,
    `total_clicks` INT DEFAULT 0,
    `last_click` DATETIME NULL,
    `creation_ip` VARCHAR(45),
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_alias` (`alias`),
    INDEX `idx_owner` (`owner_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clicks` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `url_id` INT NOT NULL,
    `clicked_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `ip_address` VARCHAR(45),
    `user_agent` TEXT,
    `referer` TEXT NULL,
    `country` VARCHAR(100) NULL,
    `browser` VARCHAR(100) NULL,
    `os` VARCHAR(100) NULL,
    `device_type` VARCHAR(50) NULL,
    FOREIGN KEY (`url_id`) REFERENCES `urls`(`id`) ON DELETE CASCADE,
    INDEX `idx_url` (`url_id`),
    INDEX `idx_clicked` (`clicked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
