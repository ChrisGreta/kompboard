-- KompBoard 0.17.0 : journal des validations
-- Une ligne par changement d etat, avec l etat precedent, l auteur et l horodatage.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS board_check_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  board_id INT UNSIGNED NOT NULL,
  card_id INT UNSIGNED NULL,
  target_kind ENUM('criterion','item') NOT NULL,
  target_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  old_state VARCHAR(20) NULL,
  new_state VARCHAR(20) NULL,
  checked_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_history_board (board_id),
  KEY idx_history_member (member_id),
  KEY idx_history_card (card_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
