-- KompBoard 013 : livret d'évaluations passées en cours de formation (ECF)
CREATE TABLE IF NOT EXISTS board_ecf_activities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  board_id INT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL DEFAULT '',
  title VARCHAR(255) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ecf_board (board_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_ecf_activity_cards (
  activity_id INT UNSIGNED NOT NULL,
  card_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (activity_id, card_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_ecf_livrets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  activity_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  verdict ENUM('','satisfait','non_satisfait') NOT NULL DEFAULT '',
  attention TEXT NULL,
  reevaluer TEXT NULL,
  observations TEXT NULL,
  jury_verdict ENUM('','valide','refuse') NOT NULL DEFAULT '',
  jury_user_id INT UNSIGNED NULL,
  jury_at DATETIME NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_ecf (activity_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_ecf_visas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  livret_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  card_id INT UNSIGNED NOT NULL DEFAULT 0,
  signed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_visa (livret_id, user_id, card_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
