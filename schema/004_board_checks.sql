-- kompBoard : etats coches par apprenant
-- Une ligne par controle et par apprenant : aucun etat collectif n est stocke.
-- source = groupe pour un lot applique a tous, individuel des qu une ligne diverge.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS board_card_item_checks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  card_item_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  state ENUM('fait','non_fait','non_applicable') NOT NULL DEFAULT 'non_fait',
  comment VARCHAR(400) NULL,
  source ENUM('groupe','individuel') NOT NULL DEFAULT 'individuel',
  batch_id CHAR(36) NULL,
  checked_by INT UNSIGNED NULL,
  checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_item_member (card_item_id, member_id),
  KEY idx_item_batch (batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_card_criterion_checks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  criterion_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  state ENUM('satisfait','partiel','non_satisfait','non_applicable') NOT NULL DEFAULT 'non_satisfait',
  comment VARCHAR(400) NULL,
  source ENUM('groupe','individuel') NOT NULL DEFAULT 'individuel',
  batch_id CHAR(36) NULL,
  checked_by INT UNSIGNED NULL,
  checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_crit_member (criterion_id, member_id),
  KEY idx_crit_batch (batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
