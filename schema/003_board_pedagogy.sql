-- KompBoard : matiere pedagogique
-- Sous-taches, criteres, preuves, validations, cahier de texte.
-- Aucune cle etrangere vers buffer_ : le lien se fait par code de competence.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS board_card_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  card_id INT UNSIGNED NOT NULL,
  item_type ENUM('savoir_faire','savoir') NOT NULL,
  label VARCHAR(500) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  source_ref VARCHAR(60) NULL,
  done_at DATETIME NULL,
  done_by INT UNSIGNED NULL,
  KEY idx_item_card (card_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_card_criteria (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  card_id INT UNSIGNED NOT NULL,
  label VARCHAR(500) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  checked_at DATETIME NULL,
  checked_by INT UNSIGNED NULL,
  KEY idx_crit_card (card_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_validations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  card_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  trainer_member_id INT UNSIGNED NOT NULL,
  verdict ENUM('satisfait','non_satisfait') NOT NULL,
  comment VARCHAR(500) NULL,
  validated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_val_card (card_id, member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_sessions_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  board_id INT UNSIGNED NOT NULL,
  session_date DATE NOT NULL,
  duration_h DECIMAL(4,1) NOT NULL DEFAULT 3.5,
  trainer VARCHAR(120) NULL,
  trainer_member_id INT UNSIGNED NULL,
  objectives TEXT NULL,
  notes TEXT NULL,
  KEY idx_slog_board (board_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_session_log_competences (
  session_id INT UNSIGNED NOT NULL,
  card_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (session_id, card_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
