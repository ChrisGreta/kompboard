-- ---------------------------------------------------------------------
-- 006 - Affectation des formateurs aux competences (cartes)
-- Une carte porte un responsable pedagogique et des intervenants.
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `board_card_trainers` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `card_id`    INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `role`       ENUM('responsable','intervenant') NOT NULL DEFAULT 'intervenant',
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_card_trainer` (`card_id`, `user_id`),
    KEY `idx_card_trainer_user` (`user_id`),
    CONSTRAINT `fk_card_trainer_card` FOREIGN KEY (`card_id`) REFERENCES `board_cards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_card_trainer_user` FOREIGN KEY (`user_id`) REFERENCES `board_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
