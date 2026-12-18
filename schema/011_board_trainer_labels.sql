-- 011 - Rattachement des formateurs a une etiquette generique
-- Sert a proposer les intervenants d une competence lors de la creation de session.

CREATE TABLE IF NOT EXISTS `board_trainer_labels` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `label`      VARCHAR(128) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_trainer_label` (`user_id`, `label`),
    CONSTRAINT `fk_tlabel_user` FOREIGN KEY (`user_id`) REFERENCES `board_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
