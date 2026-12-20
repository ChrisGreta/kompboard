-- kompBoard : quiz de savoirs
-- Un quiz se rattache a un savoir (board_card_items), pas a la carte.
-- Le score ne vaut jamais validation : il alimente un indicateur de maitrise.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS board_quiz (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  card_item_id INT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  pass_score TINYINT UNSIGNED NOT NULL DEFAULT 70,
  max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3,
  required TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_quiz_item (card_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_quiz_question (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT UNSIGNED NOT NULL,
  prompt VARCHAR(500) NOT NULL,
  qtype ENUM('qcm','vrai_faux') NOT NULL DEFAULT 'qcm',
  position INT NOT NULL DEFAULT 0,
  KEY idx_question_quiz (quiz_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_quiz_option (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question_id INT UNSIGNED NOT NULL,
  label VARCHAR(300) NOT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  position INT NOT NULL DEFAULT 0,
  KEY idx_option_question (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_quiz_attempt (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL,
  score TINYINT UNSIGNED NULL,
  passed TINYINT(1) NULL,
  KEY idx_attempt_quiz (quiz_id, member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_quiz_answer (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  attempt_id INT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  KEY idx_answer_attempt (attempt_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
