-- 012 - Rattachement d un charge de formation a plusieurs sessions

CREATE TABLE IF NOT EXISTS `board_session_trainers` (
    `board_id`   INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `role`       ENUM('responsable','intervenant') NOT NULL DEFAULT 'intervenant',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`board_id`, `user_id`),
    KEY `idx_str_user` (`user_id`),
    CONSTRAINT `fk_str_board` FOREIGN KEY (`board_id`) REFERENCES `board_boards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_str_user` FOREIGN KEY (`user_id`) REFERENCES `board_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
