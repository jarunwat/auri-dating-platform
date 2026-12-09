-- AURI Dating Platform — MySQL Database Schema
-- Engine: InnoDB | Charset: utf8mb4
--
-- Note on Report vs. Implementation Alignment:
-- The original Systems Analysis & Design report documents a 7-entity conceptual ERD
-- (Users, Messages, Matching, Users_Photos, Users_Likes, Users_Blocks, Users_Interests).
-- During full-stack implementation, table names were normalized to lowercase snake_case
-- and an 8th table (`reports`) was added to support the Trust & Safety Admin Dashboard.

CREATE DATABASE IF NOT EXISTS `auri_dating`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `auri_dating`;

-- --------------------------------------------------------
-- 1. users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `phone` VARCHAR(20) NOT NULL,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `display_name` VARCHAR(100) NOT NULL,
    `dob` DATE DEFAULT NULL,
    `gender` VARCHAR(30) DEFAULT NULL,
    `bio` TEXT DEFAULT NULL,
    `job_title` VARCHAR(100) DEFAULT NULL,
    `education` VARCHAR(150) DEFAULT NULL,
    `pref_show_me` VARCHAR(30) NOT NULL DEFAULT 'Everyone',
    `pref_age_max` TINYINT UNSIGNED NOT NULL DEFAULT 35,
    `pref_distance` SMALLINT UNSIGNED NOT NULL DEFAULT 50,
    `looking_for` VARCHAR(100) DEFAULT NULL,
    `latitude` DECIMAL(10, 8) DEFAULT NULL,
    `longitude` DECIMAL(11, 8) DEFAULT NULL,
    `is_premium` TINYINT(1) NOT NULL DEFAULT 0,
    `is_banned` TINYINT(1) NOT NULL DEFAULT 0,
    `last_active` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_phone` (`phone`),
    KEY `idx_users_discovery` (`is_banned`, `gender`, `latitude`, `longitude`),
    KEY `idx_users_last_active` (`last_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. user_photos
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_photos` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `photo_url` LONGTEXT NOT NULL,
    `is_main` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_photos_user_main` (`user_id`, `is_main`),
    CONSTRAINT `fk_user_photos_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. user_interests
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_interests` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `interest_name` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_interests_pair` (`user_id`, `interest_name`),
    KEY `idx_user_interests_name` (`interest_name`),
    CONSTRAINT `fk_user_interests_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. user_likes (Swipe actions: like / nope)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_likes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `target_user_id` INT UNSIGNED NOT NULL,
    `action` ENUM('like', 'nope') NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_likes_pair` (`user_id`, `target_user_id`),
    KEY `idx_user_likes_target_action` (`target_user_id`, `action`),
    CONSTRAINT `fk_user_likes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_user_likes_target`
        FOREIGN KEY (`target_user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. user_blocks
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_blocks` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `blocked_user_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_blocks_pair` (`user_id`, `blocked_user_id`),
    KEY `idx_user_blocks_blocked` (`blocked_user_id`),
    CONSTRAINT `fk_user_blocks_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_user_blocks_blocked`
        FOREIGN KEY (`blocked_user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. matches (Mutual likes)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `matches` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user1_id` INT UNSIGNED NOT NULL,
    `user2_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_matches_pair` (`user1_id`, `user2_id`),
    KEY `idx_matches_user2` (`user2_id`),
    CONSTRAINT `fk_matches_user1`
        FOREIGN KEY (`user1_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_matches_user2`
        FOREIGN KEY (`user2_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. messages (Chat text & image messages)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `messages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `match_id` INT UNSIGNED NOT NULL,
    `sender_id` INT UNSIGNED NOT NULL,
    `message` TEXT NOT NULL,
    `msg_type` ENUM('text', 'image') NOT NULL DEFAULT 'text',
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_messages_match_created` (`match_id`, `created_at`),
    KEY `idx_messages_sender` (`sender_id`),
    CONSTRAINT `fk_messages_match`
        FOREIGN KEY (`match_id`) REFERENCES `matches` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_messages_sender`
        FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. reports (Trust & Safety moderation queue)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reports` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `reporter_id` INT UNSIGNED NOT NULL,
    `reported_user_id` INT UNSIGNED NOT NULL,
    `reason` VARCHAR(100) NOT NULL DEFAULT 'Not specified',
    `details` TEXT DEFAULT NULL,
    `is_resolved` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reports_pending` (`is_resolved`, `created_at`),
    KEY `idx_reports_reported` (`reported_user_id`),
    CONSTRAINT `fk_reports_reporter`
        FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_reports_reported`
        FOREIGN KEY (`reported_user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
