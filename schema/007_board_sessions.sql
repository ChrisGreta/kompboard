-- 007 - Sessions de formation
-- Un titre RNCP peut porter plusieurs sessions ; chaque session est un tableau.

CREATE TABLE IF NOT EXISTS `board_sessions` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `board_id`   INT UNSIGNED NOT NULL,
    `code_rncp`  VARCHAR(16)  NOT NULL,
    `label`      VARCHAR(80)  NOT NULL,
    `start_date` DATE         DEFAULT NULL,
    `end_date`   DATE         DEFAULT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_session_board` (`board_id`),
    KEY `idx_session_code` (`code_rncp`),
    CONSTRAINT `fk_session_board` FOREIGN KEY (`board_id`) REFERENCES `board_boards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
