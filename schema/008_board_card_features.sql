-- KompBoard 0.13.0 : carte enrichie (echeance, commentaires, activites, cahier de texte)
-- et quatre etats cochables : acquis, en_cours, non_acquis, absent = a venir.

SET NAMES utf8mb4;

ALTER TABLE board_cards ADD COLUMN IF NOT EXISTS due_date DATE NULL;
ALTER TABLE board_cards ADD COLUMN IF NOT EXISTS priority VARCHAR(10) NULL;
ALTER TABLE board_cards ADD COLUMN IF NOT EXISTS emoji VARCHAR(16) NULL;
ALTER TABLE board_cards ADD COLUMN IF NOT EXISTS completed_at DATETIME NULL;

ALTER TABLE board_card_criterion_checks
  MODIFY state ENUM('satisfait','partiel','non_satisfait','non_applicable','acquis','en_cours','non_acquis')
  NOT NULL DEFAULT 'non_satisfait';

ALTER TABLE board_card_item_checks
  MODIFY state ENUM('fait','non_fait','non_applicable','acquis','en_cours','non_acquis')
  NOT NULL DEFAULT 'non_fait';

CREATE TABLE IF NOT EXISTS board_card_comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  card_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  audience ENUM('equipe','apprenant') NOT NULL DEFAULT 'equipe',
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_comment_card (card_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE board_card_comments ADD COLUMN IF NOT EXISTS student_id INT UNSIGNED NULL;

CREATE TABLE IF NOT EXISTS board_card_activities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  card_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  kind VARCHAR(40) NULL,
  activity_date DATE NULL,
  notes TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_activity_card (card_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_notebook (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  board_id INT UNSIGNED NOT NULL,
  card_id INT UNSIGNED NULL,
  trainer_id INT UNSIGNED NULL,
  session_date DATE NULL,
  title VARCHAR(180) NOT NULL,
  body TEXT NULL,
  file_name VARCHAR(180) NULL,
  file_path VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notebook_board (board_id),
  KEY idx_notebook_card (card_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
