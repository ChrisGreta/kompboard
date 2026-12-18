-- 010 - Volume de formation par session
-- Le volume total et le mode de repartition vivent dans board_session_settings,
-- les heures par competence dans board_session_volumes.
-- Rien n est ecrit a l import : une proposition est calculee, le CFC l enregistre.

CREATE TABLE IF NOT EXISTS `board_session_settings` (
    `board_id`       INT UNSIGNED NOT NULL,
    `volume_heures`  DECIMAL(6,1) DEFAULT NULL,
    `volume_mode`    ENUM('reac','manuel') NOT NULL DEFAULT 'reac',
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`board_id`),
    CONSTRAINT `fk_svolume_board` FOREIGN KEY (`board_id`) REFERENCES `board_boards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `board_session_volumes` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `board_id`   INT UNSIGNED NOT NULL,
    `card_id`    INT UNSIGNED NOT NULL,
    `weight`     DECIMAL(10,3) NOT NULL DEFAULT 0,
    `hours`      DECIMAL(6,1)  NOT NULL DEFAULT 0,
    `manual`     TINYINT(1)    NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_svolume_card` (`board_id`, `card_id`),
    CONSTRAINT `fk_svolume` FOREIGN KEY (`board_id`) REFERENCES `board_boards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
