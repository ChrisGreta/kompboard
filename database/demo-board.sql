-- KompBoard : jeu de demonstration

-- Titre professionnel Assistant de direction (RNCP38667, TP-01293, millesime 04 du 14/02/2024)

-- Referentiel extrait du REAC officiel : 2 activites types, 8 competences professionnelles.

-- Tables prefixees board_ ; aucune ecriture sur buffer_.

-- Import : phpMyAdmin, base partagee, apres la migration 001_board_prefix.

-- Jeu de demonstration : aucune donnee reelle.



SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;



CREATE TABLE IF NOT EXISTS board_folders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  position INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_boards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  folder_id INT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  code_rncp VARCHAR(20) NULL,
  code_titre VARCHAR(20) NULL,
  millesime VARCHAR(4) NULL,
  objectif_couverture TINYINT UNSIGNED NOT NULL DEFAULT 85,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_board_folder (folder_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_columns (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  board_id INT UNSIGNED NOT NULL,
  title VARCHAR(80) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  is_done TINYINT(1) NOT NULL DEFAULT 0,
  KEY idx_col_board (board_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_cards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  board_id INT UNSIGNED NOT NULL,
  column_id INT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT NULL,
  position INT NOT NULL DEFAULT 0,
  card_type ENUM('competence','activite','libre') NOT NULL DEFAULT 'competence',
  competence_code VARCHAR(20) NULL,
  bloc_code VARCHAR(20) NULL,
  domain_code VARCHAR(40) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_card_board (board_id),
  KEY idx_card_col (column_id),
  KEY idx_card_comp (competence_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS board_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  role ENUM('admin','professeur') NOT NULL DEFAULT 'professeur',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at DATETIME NULL,
  UNIQUE KEY uq_user_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_apprenants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  board_id INT UNSIGNED NOT NULL,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  email VARCHAR(190) NULL,
  access_token CHAR(64) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_member_token (access_token),
  UNIQUE KEY uq_member_board_email (board_id, email),
  KEY idx_member_board (board_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_card_members (
  card_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  status ENUM('non_evalue','en_cours','a_revoir','acquis') NOT NULL DEFAULT 'non_evalue',
  comment VARCHAR(500) NULL,
  remediation_date DATE NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  updated_by INT UNSIGNED NULL,
  PRIMARY KEY (card_id, member_id),
  KEY idx_cm_member (member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_labels (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  board_id INT UNSIGNED NOT NULL,
  family ENUM('bloc','domaine','vigilance') NOT NULL,
  name VARCHAR(60) NOT NULL,
  color CHAR(7) NOT NULL DEFAULT '#1B3A4B',
  KEY idx_label_board (board_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS board_card_labels (
  card_id INT UNSIGNED NOT NULL,
  label_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (card_id, label_id)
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


INSERT INTO board_folders (id, name, position) VALUES (1, 'Titres professionnels - Tertiaire', 0);

INSERT INTO board_boards (id, folder_id, title, description, code_rncp, code_titre, millesime, objectif_couverture)
VALUES (1, 1, 'TP Assistant de direction - session 2027-1',
 'Tableau de demonstration genere depuis le REAC RNCP38667. Deux activites types, huit competences professionnelles.',
 'RNCP38667', 'TP-01293', '04', 85);

INSERT INTO board_columns (id, board_id, title, position, is_done) VALUES
(1, 1, 'A decouvrir', 0, 0),
(2, 1, 'En cours', 1, 0),
(3, 1, 'A revoir', 2, 0),
(4, 1, 'Acquis', 3, 1);


INSERT INTO board_cards (id, board_id, column_id, title, description, position, card_type, competence_code, bloc_code, domain_code) VALUES
(1, 1, 1, 'CP01 - Organiser et suivre sur le plan opérationnel les activités de l’équipe de direction en français et en anglais', 'Competence 1 du referentiel : 4 criteres de performance, 28 savoir-faire, 13 savoirs.', 0, 'competence', 'CP01', 'BC01', 'Organisation'),
(2, 1, 2, 'CP02 - Concevoir des outils de pilotage et présenter des informations chiffrées de gestion', 'Competence 2 du referentiel : 4 criteres de performance, 15 savoir-faire, 6 savoirs.', 1, 'competence', 'CP02', 'BC01', 'Pilotage'),
(3, 1, 4, 'CP03 - Optimiser les processus administratifs', 'Competence 3 du referentiel : 4 criteres de performance, 16 savoir-faire, 4 savoirs.', 2, 'competence', 'CP03', 'BC01', 'Processus'),
(4, 1, 2, 'CP04 - Assurer l’interface orale entre l’équipe de direction et les interlocuteurs internes et externes en français et en anglais', 'Competence 4 du referentiel : 6 criteres de performance, 22 savoir-faire, 8 savoirs.', 3, 'competence', 'CP04', 'BC01', 'Communication'),
(5, 1, 3, 'CP05 - Conduire une veille informationnelle et en diffuser le contenu', 'Competence 5 du referentiel : 4 criteres de performance, 25 savoir-faire, 11 savoirs.', 4, 'competence', 'CP05', 'BC02', 'Veille'),
(6, 1, 1, 'CP06 - Préparer, coordonner et suivre un projet', 'Competence 6 du referentiel : 4 criteres de performance, 22 savoir-faire, 5 savoirs.', 5, 'competence', 'CP06', 'BC02', 'Projet'),
(7, 1, 1, 'CP07 - Organiser un événement', 'Competence 7 du referentiel : 3 criteres de performance, 27 savoir-faire, 10 savoirs.', 6, 'competence', 'CP07', 'BC02', 'Evenementiel'),
(8, 1, 1, 'CP08 - Mettre en œuvre une action de communication en français et en anglais', 'Competence 8 du referentiel : 4 criteres de performance, 17 savoir-faire, 8 savoirs.', 7, 'competence', 'CP08', 'BC02', 'Communication');

INSERT INTO board_card_items (id, card_id, item_type, label, position, source_ref, done_at, done_by) VALUES
(1, 1, 'savoir_faire', 'Utiliser les outils bureautiques et numériques collaboratifs de façon courante', 0, 'reac:RNCP38667:CP1:SF1', NULL, NULL),
(2, 1, 'savoir_faire', 'Utiliser les outils collaboratifs de planification', 1, 'reac:RNCP38667:CP1:SF2', NULL, NULL),
(3, 1, 'savoir_faire', 'Planifier et organiser un déplacement, une réunion ou une activité en français et en anglais', 2, 'reac:RNCP38667:CP1:SF3', NULL, NULL),
(4, 1, 'savoir_faire', 'Analyser une situation, établir un diagnostic et proposer des solutions ou des actions à accomplir', 3, 'reac:RNCP38667:CP1:SF4', NULL, NULL),
(5, 1, 'savoir_faire', 'Concevoir une liste de tâches', 4, 'reac:RNCP38667:CP1:SF5', NULL, NULL),
(6, 1, 'savoir_faire', 'Utiliser les outils de planification et de suivi de réalisation des tâches', 5, 'reac:RNCP38667:CP1:SF6', NULL, NULL),
(7, 1, 'savoir_faire', 'Établir une feuille de route', 6, 'reac:RNCP38667:CP1:SF7', NULL, NULL),
(8, 1, 'savoir_faire', 'Respecter un budget', 7, 'reac:RNCP38667:CP1:SF8', NULL, NULL),
(9, 1, 'savoir_faire', 'Tenir compte de l’empreinte carbone dans l’organisation des déplacements', 8, 'reac:RNCP38667:CP1:SF9', NULL, NULL),
(10, 1, 'savoir_faire', 'Rédiger et diffuser des comptes rendus de réunion en français et en anglais', 9, 'reac:RNCP38667:CP1:SF10', NULL, NULL),
(11, 1, 'savoir_faire', 'Rédiger des écrits professionnels en français et en anglais', 10, 'reac:RNCP38667:CP1:SF11', NULL, NULL),
(12, 1, 'savoir_faire', 'Respecter les règles de confidentialité dans la communication avec les personnes et dans les échanges professionnels en interne et en externe', 11, 'reac:RNCP38667:CP1:SF12', NULL, NULL),
(13, 1, 'savoir_faire', 'Prescrire des achats responsables de fournitures de bureau et de consommables', 12, 'reac:RNCP38667:CP1:SF13', NULL, NULL),
(14, 1, 'savoir_faire', 'Utiliser les techniques de gestion du temps', 13, 'reac:RNCP38667:CP1:SF14', NULL, NULL),
(15, 1, 'savoir_faire', 'Anticiper et faire preuve d’initiative et de réactivité en cas d’imprévu', 14, 'reac:RNCP38667:CP1:SF15', NULL, NULL),
(16, 1, 'savoir_faire', 'Repérer les urgences et les priorités et organiser son travail en conséquence', 15, 'reac:RNCP38667:CP1:SF16', NULL, NULL),
(17, 1, 'savoir_faire', 'Respecter les délais imposés par la demande et/ou le besoin', 16, 'reac:RNCP38667:CP1:SF17', NULL, NULL),
(18, 1, 'savoir_faire', 'Assurer la préparation logistique des réunions', 17, 'reac:RNCP38667:CP1:SF18', NULL, NULL),
(19, 1, 'savoir_faire', 'Prendre en compte les situations de handicap dans les déplacements et l’organisation des réunions', 18, 'reac:RNCP38667:CP1:SF19', NULL, NULL),
(20, 1, 'savoir_faire', 'S’assurer de l’accessibilité pour des personnes en situation de handicap', 19, 'reac:RNCP38667:CP1:SF20', NULL, NULL),
(21, 1, 'savoir_faire', 'Négocier avec les prestataires pour optimiser les coûts', 20, 'reac:RNCP38667:CP1:SF21', NULL, NULL),
(22, 1, 'savoir_faire', 'Instaurer une relation professionnelle positive avec les différents interlocuteurs', 21, 'reac:RNCP38667:CP1:SF22', NULL, NULL),
(23, 1, 'savoir_faire', 'Communiquer à l’écrit ou à l’oral, dans un style adapté à l’objectif et à l’interlocuteur', 22, 'reac:RNCP38667:CP1:SF23', NULL, NULL),
(24, 1, 'savoir_faire', 'Communiquer en anglais à l’écrit et à l’oral, au niveau B2 du CECRL', 23, 'reac:RNCP38667:CP1:SF24', NULL, NULL),
(25, 1, 'savoir_faire', 'Mobiliser ses réseaux interne et externe', 24, 'reac:RNCP38667:CP1:SF25', NULL, NULL),
(26, 1, 'savoir_faire', 'Travailler en équipe et faciliter les interactions entre les services et les prestataires', 25, 'reac:RNCP38667:CP1:SF26', NULL, NULL),
(27, 1, 'savoir_faire', 'Présenter et argumenter différentes propositions', 26, 'reac:RNCP38667:CP1:SF27', NULL, NULL),
(28, 1, 'savoir_faire', 'Collaborer avec les référents handicap de l’entreprise', 27, 'reac:RNCP38667:CP1:SF28', NULL, NULL),
(29, 1, 'savoir', 'Connaissance des techniques de gestion du temps et des outils d''organisation et de planification des tâches', 0, 'reac:RNCP38667:CP1:S1', NULL, NULL),
(30, 1, 'savoir', 'Connaissance de la typologie des réunions', 1, 'reac:RNCP38667:CP1:S2', NULL, NULL),
(31, 1, 'savoir', 'Connaissance des méthodes et techniques d’animation de réunion', 2, 'reac:RNCP38667:CP1:S3', NULL, NULL),
(32, 1, 'savoir', 'Connaissance des formalités administratives liées aux déplacements', 3, 'reac:RNCP38667:CP1:S4', NULL, NULL),
(33, 1, 'savoir', 'Connaissance des organismes logistiques opérant à l''international', 4, 'reac:RNCP38667:CP1:S5', NULL, NULL),
(34, 1, 'savoir', 'Connaissance des partenariats existants de la structure', 5, 'reac:RNCP38667:CP1:S6', NULL, NULL),
(35, 1, 'savoir', 'Connaissance des postes d’un budget', 6, 'reac:RNCP38667:CP1:S7', NULL, NULL),
(36, 1, 'savoir', 'Connaissance des règles d’expression écrite et orale en français et en anglais', 7, 'reac:RNCP38667:CP1:S8', NULL, NULL),
(37, 1, 'savoir', 'Connaissance des règles pour structurer et hiérarchiser l’information', 8, 'reac:RNCP38667:CP1:S9', NULL, NULL),
(38, 1, 'savoir', 'Connaissance des règles typographiques et orthographiques', 9, 'reac:RNCP38667:CP1:S10', NULL, NULL),
(39, 1, 'savoir', 'Connaissance de la politique RSE de l’entreprise', 10, 'reac:RNCP38667:CP1:S11', NULL, NULL),
(40, 1, 'savoir', 'Connaissance de la législation et de la règlementation en vigueur relative au handicap', 11, 'reac:RNCP38667:CP1:S12', NULL, NULL),
(41, 1, 'savoir', 'Premier niveau de connaissance des différents types de handicap', 12, 'reac:RNCP38667:CP1:S13', NULL, NULL),
(42, 2, 'savoir_faire', 'Utiliser les fonctions avancées d’un tableur', 0, 'reac:RNCP38667:CP2:SF1', NULL, NULL),
(43, 2, 'savoir_faire', 'Utiliser un ERP et un CRM', 1, 'reac:RNCP38667:CP2:SF2', NULL, NULL),
(44, 2, 'savoir_faire', 'Collecter les données nécessaires au calcul des indicateurs de performance', 2, 'reac:RNCP38667:CP2:SF3', NULL, NULL),
(45, 2, 'savoir_faire', 'Contrôler l’adéquation des informations collectées par rapport au besoin', 3, 'reac:RNCP38667:CP2:SF4', NULL, NULL),
(46, 2, 'savoir_faire', 'Choisir un graphique adapté', 4, 'reac:RNCP38667:CP2:SF5', NULL, NULL),
(47, 2, 'savoir_faire', 'Choisir des indicateurs de performances adaptés', 5, 'reac:RNCP38667:CP2:SF6', NULL, NULL),
(48, 2, 'savoir_faire', 'Analyser l’évolution des indicateurs de performance', 6, 'reac:RNCP38667:CP2:SF7', NULL, NULL),
(49, 2, 'savoir_faire', 'Contrôler ses résultats', 7, 'reac:RNCP38667:CP2:SF8', NULL, NULL),
(50, 2, 'savoir_faire', 'Analyser les données et rédiger un commentaire argumenté', 8, 'reac:RNCP38667:CP2:SF9', NULL, NULL),
(51, 2, 'savoir_faire', 'Anticiper et faire preuve d’initiative', 9, 'reac:RNCP38667:CP2:SF10', NULL, NULL),
(52, 2, 'savoir_faire', 'Agir avec méthode et logique', 10, 'reac:RNCP38667:CP2:SF11', NULL, NULL),
(53, 2, 'savoir_faire', 'Prendre en compte et respecter les délais', 11, 'reac:RNCP38667:CP2:SF12', NULL, NULL),
(54, 2, 'savoir_faire', 'Organiser son travail en fonction des urgences, des priorités et de la complexité de la production demandée', 12, 'reac:RNCP38667:CP2:SF13', NULL, NULL),
(55, 2, 'savoir_faire', 'Recueillir des informations auprès d’autres collaborateurs de la structure', 13, 'reac:RNCP38667:CP2:SF14', NULL, NULL),
(56, 2, 'savoir_faire', 'Faire preuve de fermeté avec courtoisie en cas de relances', 14, 'reac:RNCP38667:CP2:SF15', NULL, NULL),
(57, 2, 'savoir', 'Connaissance du vocabulaire lié aux statistiques (évolution, répartition, comparaison, écart, ratios, marge)', 0, 'reac:RNCP38667:CP2:S1', NULL, NULL),
(58, 2, 'savoir', 'Connaissance des calculs statistiques courants (écarts, pourcentages, moyennes, tendances)', 1, 'reac:RNCP38667:CP2:S2', NULL, NULL),
(59, 2, 'savoir', 'Connaissance des définitions, caractéristiques et méthodes de calcul des indicateurs de performance', 2, 'reac:RNCP38667:CP2:S3', NULL, NULL),
(60, 2, 'savoir', 'Connaissance des différentes typologies et des éléments constitutifs d’un tableau de bord', 3, 'reac:RNCP38667:CP2:S4', NULL, NULL),
(61, 2, 'savoir', 'Connaissance des principaux indicateurs de gestion', 4, 'reac:RNCP38667:CP2:S5', NULL, NULL),
(62, 2, 'savoir', 'Connaissance de l’organisation de l’entreprise', 5, 'reac:RNCP38667:CP2:S6', NULL, NULL),
(63, 3, 'savoir_faire', 'Analyser une situation et en extraire les éléments clés', 0, 'reac:RNCP38667:CP3:SF1', NULL, NULL),
(64, 3, 'savoir_faire', 'Utiliser des outils d’aide au diagnostic (diagramme d’Ishikawa…)', 1, 'reac:RNCP38667:CP3:SF2', NULL, NULL),
(65, 3, 'savoir_faire', 'Structurer, ordonner et représenter un ensemble d''opérations selon un enchaînement logique sous forme de schéma (logigramme)', 2, 'reac:RNCP38667:CP3:SF3', NULL, NULL),
(66, 3, 'savoir_faire', 'Rédiger une procédure ou un mode opératoire', 3, 'reac:RNCP38667:CP3:SF4', NULL, NULL),
(67, 3, 'savoir_faire', 'Proposer des ajustements', 4, 'reac:RNCP38667:CP3:SF5', NULL, NULL),
(68, 3, 'savoir_faire', 'Présenter et argumenter des propositions', 5, 'reac:RNCP38667:CP3:SF6', NULL, NULL),
(69, 3, 'savoir_faire', 'Assurer la traçabilité des documents administratifs', 6, 'reac:RNCP38667:CP3:SF7', NULL, NULL),
(70, 3, 'savoir_faire', 'Assurer un classement dématérialisé ou non des informations', 7, 'reac:RNCP38667:CP3:SF8', NULL, NULL),
(71, 3, 'savoir_faire', 'Agir avec méthode et logique', 8, 'reac:RNCP38667:CP3:SF9', NULL, NULL),
(72, 3, 'savoir_faire', 'Appliquer et faire respecter une procédure', 9, 'reac:RNCP38667:CP3:SF10', NULL, NULL),
(73, 3, 'savoir_faire', 'Communiquer à l''oral ou à l''écrit dans un style adapté à l''objectif et à l''interlocuteur', 10, 'reac:RNCP38667:CP3:SF11', NULL, NULL),
(74, 3, 'savoir_faire', 'Communiquer les données pertinentes aux interlocuteurs adéquats', 11, 'reac:RNCP38667:CP3:SF12', NULL, NULL),
(75, 3, 'savoir_faire', 'Expliquer une procédure', 12, 'reac:RNCP38667:CP3:SF13', NULL, NULL),
(76, 3, 'savoir_faire', 'Partager l’information', 13, 'reac:RNCP38667:CP3:SF14', NULL, NULL),
(77, 3, 'savoir_faire', 'Communiquer avec sa hiérarchie, rendre compte et faire des propositions d’actions correctives', 14, 'reac:RNCP38667:CP3:SF15', NULL, NULL),
(78, 3, 'savoir_faire', 'Collaborer avec les référents handicap de l’entreprise', 15, 'reac:RNCP38667:CP3:SF16', NULL, NULL),
(79, 3, 'savoir', 'Connaissance de la structure et de son fonctionnement', 0, 'reac:RNCP38667:CP3:S1', NULL, NULL),
(80, 3, 'savoir', 'Connaissance du vocabulaire et des organismes relatifs à la démarche qualité (ISO, AFNOR…)', 1, 'reac:RNCP38667:CP3:S2', NULL, NULL),
(81, 3, 'savoir', 'Connaissance des méthodes d''analyse et de résolution de problèmes', 2, 'reac:RNCP38667:CP3:S3', NULL, NULL),
(82, 3, 'savoir', 'Connaissance de la politique RSE de l’entreprise', 3, 'reac:RNCP38667:CP3:S4', NULL, NULL),
(83, 4, 'savoir_faire', 'Assurer l’accueil physique d’un visiteur de la direction en veillant à la qualité du cadre et au respect des procédures', 0, 'reac:RNCP38667:CP4:SF1', NULL, NULL),
(84, 4, 'savoir_faire', 'Utiliser différents outils de communication', 1, 'reac:RNCP38667:CP4:SF2', NULL, NULL),
(85, 4, 'savoir_faire', 'Filtrer les demandes', 2, 'reac:RNCP38667:CP4:SF3', NULL, NULL),
(86, 4, 'savoir_faire', 'S’exprimer distinctement et avec un vocabulaire adapté', 3, 'reac:RNCP38667:CP4:SF4', NULL, NULL),
(87, 4, 'savoir_faire', 'Utiliser les techniques de communication adaptées (en veillant à reformuler, questionner et synthétiser)', 4, 'reac:RNCP38667:CP4:SF5', NULL, NULL),
(88, 4, 'savoir_faire', 'Prendre des notes', 5, 'reac:RNCP38667:CP4:SF6', NULL, NULL),
(89, 4, 'savoir_faire', 'Appliquer les procédures relatives au Règlement général sur la protection des données', 6, 'reac:RNCP38667:CP4:SF7', NULL, NULL),
(90, 4, 'savoir_faire', 'Comprendre un interlocuteur s''exprimant en anglais et s''exprimer dans un anglais professionnel (*)', 7, 'reac:RNCP38667:CP4:SF8', NULL, NULL),
(91, 4, 'savoir_faire', 'Désamorcer une situation conflictuelle', 8, 'reac:RNCP38667:CP4:SF9', NULL, NULL),
(92, 4, 'savoir_faire', 'Respecter les règles de confidentialité dans la communication avec les personnes et dans les échanges professionnels en interne et en externe', 9, 'reac:RNCP38667:CP4:SF10', NULL, NULL),
(93, 4, 'savoir_faire', 'Adapter son expression orale aux interlocuteurs en situation de handicap', 10, 'reac:RNCP38667:CP4:SF11', NULL, NULL),
(94, 4, 'savoir_faire', 'Se renseigner sur les besoins spécifiques d’un visiteur en situation de handicap', 11, 'reac:RNCP38667:CP4:SF12', NULL, NULL),
(95, 4, 'savoir_faire', 'Assurer l’accueil d’un visiteur en situation de handicap', 12, 'reac:RNCP38667:CP4:SF13', NULL, NULL),
(96, 4, 'savoir_faire', 'Organiser ses activités pour assurer un accueil professionnel malgré la multiplicité des tâches et les interruptions fréquentes', 13, 'reac:RNCP38667:CP4:SF14', NULL, NULL),
(97, 4, 'savoir_faire', 'Prendre en compte les situations de handicap lors de l’accueil des visiteurs', 14, 'reac:RNCP38667:CP4:SF15', NULL, NULL),
(98, 4, 'savoir_faire', 'Représenter et valoriser l''image de la structure', 15, 'reac:RNCP38667:CP4:SF16', NULL, NULL),
(99, 4, 'savoir_faire', 'Adapter son attitude et son comportement aux diverses situations', 16, 'reac:RNCP38667:CP4:SF17', NULL, NULL),
(100, 4, 'savoir_faire', 'Pratiquer l’écoute active et les techniques de questionnement', 17, 'reac:RNCP38667:CP4:SF18', NULL, NULL),
(101, 4, 'savoir_faire', 'Analyser une situation professionnelle et identifier les interlocuteurs et les tensions éventuelles', 18, 'reac:RNCP38667:CP4:SF19', NULL, NULL),
(102, 4, 'savoir_faire', 'Garder le contrôle de soi et une attitude courtoise face à une situation délicate', 19, 'reac:RNCP38667:CP4:SF20', NULL, NULL),
(103, 4, 'savoir_faire', 'Appliquer les principes de la communication et les fondamentaux de l''accueil adaptés aux personnes en situation de handicap', 20, 'reac:RNCP38667:CP4:SF21', NULL, NULL),
(104, 4, 'savoir_faire', 'Collaborer avec les référents handicap de l’entreprise', 21, 'reac:RNCP38667:CP4:SF22', NULL, NULL),
(105, 4, 'savoir', 'Connaissance de la structure et de son organisation', 0, 'reac:RNCP38667:CP4:S1', NULL, NULL),
(106, 4, 'savoir', 'Connaissance de la grammaire, de la phonétique et du vocabulaire courant en anglais (*)', 1, 'reac:RNCP38667:CP4:S2', NULL, NULL),
(107, 4, 'savoir', 'Connaissance des techniques de communication', 2, 'reac:RNCP38667:CP4:S3', NULL, NULL),
(108, 4, 'savoir', 'Connaissance du vocabulaire technique du secteur d’activité en français et en anglais (*)', 3, 'reac:RNCP38667:CP4:S4', NULL, NULL),
(109, 4, 'savoir', 'Connaissance des principes de base du Règlement général sur la protection des données', 4, 'reac:RNCP38667:CP4:S5', NULL, NULL),
(110, 4, 'savoir', 'Connaissance de la politique RSE de l’entreprise', 5, 'reac:RNCP38667:CP4:S6', NULL, NULL),
(111, 4, 'savoir', 'Connaissance de la législation et de la règlementation en vigueur relative au handicap', 6, 'reac:RNCP38667:CP4:S7', NULL, NULL),
(112, 4, 'savoir', 'Premier niveau de connaissance des différents types de handicap (*) Anglais : Niveau B2 du Cadre Européen Commun de Référence pour les Langues (CECRL)', 7, 'reac:RNCP38667:CP4:S8', NULL, NULL),
(113, 5, 'savoir_faire', 'Optimiser ses recherches sur le web', 0, 'reac:RNCP38667:CP5:SF1', NULL, NULL),
(114, 5, 'savoir_faire', 'Identifier et exploiter des sources d’information judicieuses et fiables', 1, 'reac:RNCP38667:CP5:SF2', NULL, NULL),
(115, 5, 'savoir_faire', 'Utiliser des outils spécifiques pour la veille', 2, 'reac:RNCP38667:CP5:SF3', NULL, NULL),
(116, 5, 'savoir_faire', 'Assurer une veille informationnelle', 3, 'reac:RNCP38667:CP5:SF4', NULL, NULL),
(117, 5, 'savoir_faire', 'Organiser et capitaliser les informations issues de la veille', 4, 'reac:RNCP38667:CP5:SF5', NULL, NULL),
(118, 5, 'savoir_faire', 'Analyser et synthétiser les informations issues de la veille', 5, 'reac:RNCP38667:CP5:SF6', NULL, NULL),
(119, 5, 'savoir_faire', 'S’informer sur les partenaires, les fournisseurs, les prestataires de service', 6, 'reac:RNCP38667:CP5:SF7', NULL, NULL),
(120, 5, 'savoir_faire', 'Analyser la concurrence', 7, 'reac:RNCP38667:CP5:SF8', NULL, NULL),
(121, 5, 'savoir_faire', 'Veiller à la réputation de la structure en suivant son image véhiculée sur les réseaux sociaux', 8, 'reac:RNCP38667:CP5:SF9', NULL, NULL),
(122, 5, 'savoir_faire', 'Analyser une demande ou une information pour en extraire les éléments clés', 9, 'reac:RNCP38667:CP5:SF10', NULL, NULL),
(123, 5, 'savoir_faire', 'Concevoir et exploiter des questionnaires', 10, 'reac:RNCP38667:CP5:SF11', NULL, NULL),
(124, 5, 'savoir_faire', 'Respecter les modes opératoires et procédures en vigueur dans la structure', 11, 'reac:RNCP38667:CP5:SF12', NULL, NULL),
(125, 5, 'savoir_faire', 'Utiliser le vocabulaire technique du secteur d’activité', 12, 'reac:RNCP38667:CP5:SF13', NULL, NULL),
(126, 5, 'savoir_faire', 'Appliquer les règles élémentaires de sécurité informatique et de protection des données numériques', 13, 'reac:RNCP38667:CP5:SF14', NULL, NULL),
(127, 5, 'savoir_faire', 'Appliquer les procédures relatives au Règlement général sur la protection des données', 14, 'reac:RNCP38667:CP5:SF15', NULL, NULL),
(128, 5, 'savoir_faire', 'Anticiper les besoins', 15, 'reac:RNCP38667:CP5:SF16', NULL, NULL),
(129, 5, 'savoir_faire', 'Contrôler sa production avant transmission', 16, 'reac:RNCP38667:CP5:SF17', NULL, NULL),
(130, 5, 'savoir_faire', 'Prendre en compte et respecter les délais', 17, 'reac:RNCP38667:CP5:SF18', NULL, NULL),
(131, 5, 'savoir_faire', 'Organiser son travail en fonction des priorités et de la complexité de la production demandée', 18, 'reac:RNCP38667:CP5:SF19', NULL, NULL),
(132, 5, 'savoir_faire', 'Planifier et organiser son temps de veille', 19, 'reac:RNCP38667:CP5:SF20', NULL, NULL),
(133, 5, 'savoir_faire', 'Automatiser ses recherches avec des outils dédiés à la veille', 20, 'reac:RNCP38667:CP5:SF21', NULL, NULL),
(134, 5, 'savoir_faire', 'Classer les documents selon les procédures de la structure', 21, 'reac:RNCP38667:CP5:SF22', NULL, NULL),
(135, 5, 'savoir_faire', 'Faire de la veille sur l’e-réputation de la structure sur les réseaux sociaux et professionnels, la blogosphère et les forums', 22, 'reac:RNCP38667:CP5:SF23', NULL, NULL),
(136, 5, 'savoir_faire', 'Choisir un mode de transmission adapté à la situation en respectant la confidentialité', 23, 'reac:RNCP38667:CP5:SF24', NULL, NULL),
(137, 5, 'savoir_faire', 'Rédiger dans un style professionnel adapté à l''objectif et à l’interlocuteur', 24, 'reac:RNCP38667:CP5:SF25', NULL, NULL),
(138, 5, 'savoir', 'Connaissance de la structure et de son environnement', 0, 'reac:RNCP38667:CP5:S1', NULL, NULL),
(139, 5, 'savoir', 'Connaissance du vocabulaire technique du secteur d’activité', 1, 'reac:RNCP38667:CP5:S2', NULL, NULL),
(140, 5, 'savoir', 'Connaissance des sources officielles d’informations et de documentation', 2, 'reac:RNCP38667:CP5:S3', NULL, NULL),
(141, 5, 'savoir', 'Connaissance des spécificités des outils de recherche', 3, 'reac:RNCP38667:CP5:S4', NULL, NULL),
(142, 5, 'savoir', 'Connaissance des outils de curation de contenu et de souscription de l’information', 4, 'reac:RNCP38667:CP5:S5', NULL, NULL),
(143, 5, 'savoir', 'Connaissance de la culture du web collaboratif', 5, 'reac:RNCP38667:CP5:S6', NULL, NULL),
(144, 5, 'savoir', 'Connaissance des règles orthographiques et grammaticales en français', 6, 'reac:RNCP38667:CP5:S7', NULL, NULL),
(145, 5, 'savoir', 'Connaissance des règles typographiques, des normes de présentation et de communication professionnelle', 7, 'reac:RNCP38667:CP5:S8', NULL, NULL),
(146, 5, 'savoir', 'Connaissance des procédures et usages de l’entreprise en matière d’utilisation du web', 8, 'reac:RNCP38667:CP5:S9', NULL, NULL),
(147, 5, 'savoir', 'Connaissance des règles élémentaires de sécurité informatique et de protection des données numériques (mot de passe, sauvegarde, téléchargement…)', 9, 'reac:RNCP38667:CP5:S10', NULL, NULL),
(148, 5, 'savoir', 'Connaissance des principes de base du Règlement général sur la protection des données', 10, 'reac:RNCP38667:CP5:S11', NULL, NULL),
(149, 6, 'savoir_faire', 'Utiliser une méthodologie de projet', 0, 'reac:RNCP38667:CP6:SF1', NULL, NULL),
(150, 6, 'savoir_faire', 'Utiliser des outils d’aide à la planification et à la répartition des tâches', 1, 'reac:RNCP38667:CP6:SF2', NULL, NULL),
(151, 6, 'savoir_faire', 'Utiliser les outils de planification (Gantt, rétro-planning)', 2, 'reac:RNCP38667:CP6:SF3', NULL, NULL),
(152, 6, 'savoir_faire', 'Élaborer une liste de contrôle et planifier les interventions des acteurs', 3, 'reac:RNCP38667:CP6:SF4', NULL, NULL),
(153, 6, 'savoir_faire', 'Organiser des réunions en présentiel et à distance en français et en anglais', 4, 'reac:RNCP38667:CP6:SF5', NULL, NULL),
(154, 6, 'savoir_faire', 'Conduire ou participer à des réunions collectives de travail', 5, 'reac:RNCP38667:CP6:SF6', NULL, NULL),
(155, 6, 'savoir_faire', 'Prendre la parole en public', 6, 'reac:RNCP38667:CP6:SF7', NULL, NULL),
(156, 6, 'savoir_faire', 'Rédiger un compte rendu en français et en anglais', 7, 'reac:RNCP38667:CP6:SF8', NULL, NULL),
(157, 6, 'savoir_faire', 'Mettre en œuvre les techniques de communication professionnelle écrite et orale en français et en anglais', 8, 'reac:RNCP38667:CP6:SF9', NULL, NULL),
(158, 6, 'savoir_faire', 'Analyser une situation, synthétiser les informations et rendre compte', 9, 'reac:RNCP38667:CP6:SF10', NULL, NULL),
(159, 6, 'savoir_faire', 'Appliquer les méthodes de gestion du temps', 10, 'reac:RNCP38667:CP6:SF11', NULL, NULL),
(160, 6, 'savoir_faire', 'Utiliser des outils de planification', 11, 'reac:RNCP38667:CP6:SF12', NULL, NULL),
(161, 6, 'savoir_faire', 'Prendre en compte les délais, respecter les échéances, les contraintes et les procédures', 12, 'reac:RNCP38667:CP6:SF13', NULL, NULL),
(162, 6, 'savoir_faire', 'Organiser son travail en fonction des priorités', 13, 'reac:RNCP38667:CP6:SF14', NULL, NULL),
(163, 6, 'savoir_faire', 'Classer les documents selon les procédures de la structure', 14, 'reac:RNCP38667:CP6:SF15', NULL, NULL),
(164, 6, 'savoir_faire', 'Prendre en compte les situations de handicap dans les déplacements et l’organisation des réunions', 15, 'reac:RNCP38667:CP6:SF16', NULL, NULL),
(165, 6, 'savoir_faire', 'Travailler en équipe et faciliter les interactions au sein du groupe-projet', 16, 'reac:RNCP38667:CP6:SF17', NULL, NULL),
(166, 6, 'savoir_faire', 'Mobiliser sa capacité d’adaptation à des interlocuteurs variés', 17, 'reac:RNCP38667:CP6:SF18', NULL, NULL),
(167, 6, 'savoir_faire', 'Informer les membres de l’équipe des dysfonctionnements constatés', 18, 'reac:RNCP38667:CP6:SF19', NULL, NULL),
(168, 6, 'savoir_faire', 'Présenter et argumenter différentes propositions', 19, 'reac:RNCP38667:CP6:SF20', NULL, NULL),
(169, 6, 'savoir_faire', 'Respecter les règles de confidentialité', 20, 'reac:RNCP38667:CP6:SF21', NULL, NULL),
(170, 6, 'savoir_faire', 'Situer son champ d’intervention', 21, 'reac:RNCP38667:CP6:SF22', NULL, NULL),
(171, 6, 'savoir', 'Connaissance de la structure, de son fonctionnement et de sa stratégie', 0, 'reac:RNCP38667:CP6:S1', NULL, NULL),
(172, 6, 'savoir', 'Connaissance du vocabulaire relatif à la gestion de projet', 1, 'reac:RNCP38667:CP6:S2', NULL, NULL),
(173, 6, 'savoir', 'Connaissance des méthodes et techniques d’animation de réunion', 2, 'reac:RNCP38667:CP6:S3', NULL, NULL),
(174, 6, 'savoir', 'Connaissance des différents types de méthodes de gestion de projet (outils de planification, méthode de gestion du temps…)', 3, 'reac:RNCP38667:CP6:S4', NULL, NULL),
(175, 6, 'savoir', 'Connaissance de la politique RSE de l’entreprise', 4, 'reac:RNCP38667:CP6:S5', NULL, NULL),
(176, 7, 'savoir_faire', 'Utiliser les techniques de communication professionnelle adaptées', 0, 'reac:RNCP38667:CP7:SF1', NULL, NULL),
(177, 7, 'savoir_faire', 'Utiliser les outils collaboratifs de planification', 1, 'reac:RNCP38667:CP7:SF2', NULL, NULL),
(178, 7, 'savoir_faire', 'Concevoir une liste de tâches', 2, 'reac:RNCP38667:CP7:SF3', NULL, NULL),
(179, 7, 'savoir_faire', 'Ordonnancer les différentes étapes de l’événement', 3, 'reac:RNCP38667:CP7:SF4', NULL, NULL),
(180, 7, 'savoir_faire', 'Établir et suivre le budget de l’événement', 4, 'reac:RNCP38667:CP7:SF5', NULL, NULL),
(181, 7, 'savoir_faire', 'Rédiger des écrits professionnels en français et en anglais', 5, 'reac:RNCP38667:CP7:SF6', NULL, NULL),
(182, 7, 'savoir_faire', 'Partager des contenus sur les réseaux', 6, 'reac:RNCP38667:CP7:SF7', NULL, NULL),
(183, 7, 'savoir_faire', 'Réaliser un questionnaire de satisfaction en français et en anglais', 7, 'reac:RNCP38667:CP7:SF8', NULL, NULL),
(184, 7, 'savoir_faire', 'Effectuer le bilan quantitatif et qualitatif et rendre compte', 8, 'reac:RNCP38667:CP7:SF9', NULL, NULL),
(185, 7, 'savoir_faire', 'Faciliter l’accueil des personnes en situation de handicap en prenant en compte l’accessibilité des lieux', 9, 'reac:RNCP38667:CP7:SF10', NULL, NULL),
(186, 7, 'savoir_faire', 'Renseigner les personnes en situation de handicap sur l’accessibilité des lieux', 10, 'reac:RNCP38667:CP7:SF11', NULL, NULL),
(187, 7, 'savoir_faire', 'Organiser son travail en fonction des priorités', 11, 'reac:RNCP38667:CP7:SF12', NULL, NULL),
(188, 7, 'savoir_faire', 'Respecter les délais imposés par la demande et/ou le besoin', 12, 'reac:RNCP38667:CP7:SF13', NULL, NULL),
(189, 7, 'savoir_faire', 'Coordonner les actions et contrôler l’avancement', 13, 'reac:RNCP38667:CP7:SF14', NULL, NULL),
(190, 7, 'savoir_faire', 'Anticiper l’organisation logistique', 14, 'reac:RNCP38667:CP7:SF15', NULL, NULL),
(191, 7, 'savoir_faire', 'Anticiper les besoins et être force de proposition', 15, 'reac:RNCP38667:CP7:SF16', NULL, NULL),
(192, 7, 'savoir_faire', 'Prendre en compte les situations de handicap lors de l’accueil des visiteurs', 16, 'reac:RNCP38667:CP7:SF17', NULL, NULL),
(193, 7, 'savoir_faire', 'Identifier les enjeux de la communication événementielle dans la stratégie de l''entreprise', 17, 'reac:RNCP38667:CP7:SF18', NULL, NULL),
(194, 7, 'savoir_faire', 'Négocier avec les prestataires ou les partenaires', 18, 'reac:RNCP38667:CP7:SF19', NULL, NULL),
(195, 7, 'savoir_faire', 'Consulter, partager et échanger des contenus professionnels sur les réseaux sociaux', 19, 'reac:RNCP38667:CP7:SF20', NULL, NULL),
(196, 7, 'savoir_faire', 'Travailler en équipe et faciliter les interactions entre les services et les prestataires', 20, 'reac:RNCP38667:CP7:SF21', NULL, NULL),
(197, 7, 'savoir_faire', 'Partager l’information', 21, 'reac:RNCP38667:CP7:SF22', NULL, NULL),
(198, 7, 'savoir_faire', 'Mobiliser ses réseaux interne et externe', 22, 'reac:RNCP38667:CP7:SF23', NULL, NULL),
(199, 7, 'savoir_faire', 'Mobiliser sa capacité d’adaptation à des interlocuteurs variés', 23, 'reac:RNCP38667:CP7:SF24', NULL, NULL),
(200, 7, 'savoir_faire', 'Communiquer en anglais à l’écrit et à l’oral, au niveau B2 du CECRL', 24, 'reac:RNCP38667:CP7:SF25', NULL, NULL),
(201, 7, 'savoir_faire', 'Assurer l''accueil des personnes en situation de handicap avec professionnalisme', 25, 'reac:RNCP38667:CP7:SF26', NULL, NULL),
(202, 7, 'savoir_faire', 'Collaborer avec les référents handicap de l’entreprise', 26, 'reac:RNCP38667:CP7:SF27', NULL, NULL),
(203, 7, 'savoir', 'Connaissance de la structure, de son fonctionnement et de ses usages', 0, 'reac:RNCP38667:CP7:S1', NULL, NULL),
(204, 7, 'savoir', 'Connaissance des postes budgétaires', 1, 'reac:RNCP38667:CP7:S2', NULL, NULL),
(205, 7, 'savoir', 'Connaissance des partenariats existants de la structure', 2, 'reac:RNCP38667:CP7:S3', NULL, NULL),
(206, 7, 'savoir', 'Connaissance des techniques et des outils d''organisation et de planification des tâches', 3, 'reac:RNCP38667:CP7:S4', NULL, NULL),
(207, 7, 'savoir', 'Connaissance des méthodes et techniques d’animation de réunion', 4, 'reac:RNCP38667:CP7:S5', NULL, NULL),
(208, 7, 'savoir', 'Connaissance de la culture du web collaboratif', 5, 'reac:RNCP38667:CP7:S6', NULL, NULL),
(209, 7, 'savoir', 'Connaissance des règles de rédaction d’écrits professionnels', 6, 'reac:RNCP38667:CP7:S7', NULL, NULL),
(210, 7, 'savoir', 'Connaissance de la législation et de la règlementation en vigueur relative au handicap', 7, 'reac:RNCP38667:CP7:S8', NULL, NULL),
(211, 7, 'savoir', 'Premier niveau de connaissance des différents types de handicap', 8, 'reac:RNCP38667:CP7:S9', NULL, NULL),
(212, 7, 'savoir', 'Connaissance de la politique RSE de l’entreprise', 9, 'reac:RNCP38667:CP7:S10', NULL, NULL),
(213, 8, 'savoir_faire', 'Utiliser un logiciel de Pré-AO et PAO ou une application en ligne', 0, 'reac:RNCP38667:CP8:SF1', NULL, NULL),
(214, 8, 'savoir_faire', 'Utiliser les outils de communication omnicanal', 1, 'reac:RNCP38667:CP8:SF2', NULL, NULL),
(215, 8, 'savoir_faire', 'Rechercher, sélectionner et synthétiser les informations pertinentes', 2, 'reac:RNCP38667:CP8:SF3', NULL, NULL),
(216, 8, 'savoir_faire', 'Rédiger en adaptant le style à la cible et à l’objectif en français et en anglais', 3, 'reac:RNCP38667:CP8:SF4', NULL, NULL),
(217, 8, 'savoir_faire', 'Utiliser les techniques de communication écrite', 4, 'reac:RNCP38667:CP8:SF5', NULL, NULL),
(218, 8, 'savoir_faire', 'Organiser et présenter les informations de façon claire, attractive et valorisante en français et en anglais', 5, 'reac:RNCP38667:CP8:SF6', NULL, NULL),
(219, 8, 'savoir_faire', 'Respecter, décliner une charte graphique', 6, 'reac:RNCP38667:CP8:SF7', NULL, NULL),
(220, 8, 'savoir_faire', 'Partager du contenu sur les réseaux sociaux', 7, 'reac:RNCP38667:CP8:SF8', NULL, NULL),
(221, 8, 'savoir_faire', 'Respecter les délais imposés par la demande et/ou le besoin', 8, 'reac:RNCP38667:CP8:SF9', NULL, NULL),
(222, 8, 'savoir_faire', 'Organiser son travail en fonction des priorités', 9, 'reac:RNCP38667:CP8:SF10', NULL, NULL),
(223, 8, 'savoir_faire', 'Planifier et organiser ses actions de communication', 10, 'reac:RNCP38667:CP8:SF11', NULL, NULL),
(224, 8, 'savoir_faire', 'Structurer des informations de façon synthétique', 11, 'reac:RNCP38667:CP8:SF12', NULL, NULL),
(225, 8, 'savoir_faire', 'Collaborer avec d’autres services, travailler en équipe', 12, 'reac:RNCP38667:CP8:SF13', NULL, NULL),
(226, 8, 'savoir_faire', 'Identifier les enjeux de la communication dans la stratégie de la structure', 13, 'reac:RNCP38667:CP8:SF14', NULL, NULL),
(227, 8, 'savoir_faire', 'Consulter, partager et échanger des contenus professionnels sur les réseaux sociaux', 14, 'reac:RNCP38667:CP8:SF15', NULL, NULL),
(228, 8, 'savoir_faire', 'Faire de la veille sur l’e-réputation de la structure sur les réseaux sociaux et professionnels, la blogosphère et les forums', 15, 'reac:RNCP38667:CP8:SF16', NULL, NULL),
(229, 8, 'savoir_faire', 'Respecter les règles de discrétion professionnelle', 16, 'reac:RNCP38667:CP8:SF17', NULL, NULL),
(230, 8, 'savoir', 'Connaissance de la structure, de son fonctionnement et de ses usages', 0, 'reac:RNCP38667:CP8:S1', NULL, NULL),
(231, 8, 'savoir', 'Connaissance de la culture du web collaboratif', 1, 'reac:RNCP38667:CP8:S2', NULL, NULL),
(232, 8, 'savoir', 'Connaissance des techniques de communication numérique', 2, 'reac:RNCP38667:CP8:S3', NULL, NULL),
(233, 8, 'savoir', 'Connaissance des formats existants sur les médias sociaux', 3, 'reac:RNCP38667:CP8:S4', NULL, NULL),
(234, 8, 'savoir', 'Connaissance des règles typographiques et orthographiques', 4, 'reac:RNCP38667:CP8:S5', NULL, NULL),
(235, 8, 'savoir', 'Connaissance des règles pour structurer et hiérarchiser l’information', 5, 'reac:RNCP38667:CP8:S6', NULL, NULL),
(236, 8, 'savoir', 'Connaissance des procédures internes à la structure en matière de protection des données personnelles', 6, 'reac:RNCP38667:CP8:S7', NULL, NULL),
(237, 8, 'savoir', 'Connaissance des bases de la législation des droits d’utilisation, d’auteurs, droits à l’image', 7, 'reac:RNCP38667:CP8:S8', NULL, NULL);

INSERT INTO board_card_criteria (id, card_id, label, position, checked_at, checked_by) VALUES
(1, 1, 'Les priorités et les délais sont respectés, les imprévus sont pris en compte', 0, NULL, NULL),
(2, 1, 'Les personnes concernées sont alertées', 1, NULL, NULL),
(3, 1, 'Les procédures et les contraintes budgétaires sont respectées', 2, NULL, NULL),
(4, 1, 'L''expression écrite en anglais correspond au niveau B2 du CECRL', 3, NULL, NULL),
(5, 2, 'L''organisation et la présentation des données facilitent l''analyse', 0, NULL, NULL),
(6, 2, 'Les graphiques et les indicateurs de performance mettent en valeur les éléments clés', 1, NULL, NULL),
(7, 2, 'Les commentaires issus de l''analyse sont pertinents', 2, NULL, NULL),
(8, 2, 'Les interlocuteurs concernés sont alertés', 3, NULL, NULL),
(9, 3, 'L’analyse de la performance des processus existants est judicieuse', 0, NULL, NULL),
(10, 3, 'La procédure ou le mode opératoire est modélisé de manière claire et précise', 1, NULL, NULL),
(11, 3, 'L''objectif de la procédure ou du mode opératoire est expliqué clairement', 2, NULL, NULL),
(12, 3, 'Le stockage des procédures ou modes opératoires est organisé et leur accessibilité est facilitée aux utilisateurs', 3, NULL, NULL),
(13, 4, 'Les consignes et les règles de confidentialité sont respectées', 0, NULL, NULL),
(14, 4, 'La posture adoptée face à des sollicitations simultanées et/ou insistantes est neutre et courtoise', 1, NULL, NULL),
(15, 4, 'Les techniques d''écoute active sont mises en œuvre (questionnement, reformulation, synthèse)', 2, NULL, NULL),
(16, 4, 'L’information transmise oralement par un interlocuteur anglophone est comprise sans ambiguïté (*)', 3, NULL, NULL),
(17, 4, 'L’expression orale en anglais est compréhensible par un interlocuteur anglophone (*)', 4, NULL, NULL),
(18, 4, '(*) Anglais : Niveau B2 du Cadre Européen Commun de Référence pour les Langues (CECRL)', 5, NULL, NULL),
(19, 5, 'Les sources d’information sont adéquates', 0, NULL, NULL),
(20, 5, 'Les données collectées sont appropriées à l’objectif de la veille', 1, NULL, NULL),
(21, 5, 'Les éléments-clés sont mis en valeur', 2, NULL, NULL),
(22, 5, 'Le stockage des documents facilite l’accessibilité des résultats de la veille aux collaborateurs', 3, NULL, NULL),
(23, 6, 'Les contraintes sont recensées (procédures, échéances, budget)', 0, NULL, NULL),
(24, 6, 'La planification et l’ordonnancement des différentes opérations tiennent compte des délais', 1, NULL, NULL),
(25, 6, 'Les retards du réalisé par rapport à l’objectif sont identifiés', 2, NULL, NULL),
(26, 6, 'Les acteurs concernés sont alertés, les mesures correctives proposées (ajustement de délais ou modification de points d’étapes du projet) sont adaptées', 3, NULL, NULL),
(27, 7, 'La liste des tâches nécessaires à l’organisation de l’événement est exhaustive', 0, NULL, NULL),
(28, 7, 'L’ordonnancement des étapes est cohérent', 1, NULL, NULL),
(29, 7, 'Le budget prévisionnel est convenablement établi en termes de postes et de dépenses', 2, NULL, NULL),
(30, 8, 'L’information communiquée correspond à l’objectif', 0, NULL, NULL),
(31, 8, 'L’information est diffusée aux cibles destinataires', 1, NULL, NULL),
(32, 8, 'Le style rédactionnel est adapté à la cible et à l’objectif', 2, NULL, NULL),
(33, 8, 'L''expression écrite en anglais correspond au niveau B2 du CECRL', 3, NULL, NULL);

INSERT INTO board_labels (id, board_id, family, name, color) VALUES
(1, 1, 'bloc', 'BC01', '#C3E9B8'),
(2, 1, 'bloc', 'BC02', '#C3E9B8'),
(3, 1, 'domaine', 'Informatique', '#4904FD'),
(4, 1, 'domaine', 'Communication écrite', '#4904FD'),
(5, 1, 'domaine', 'Communication orale', '#4904FD'),
(6, 1, 'domaine', 'Organisation et procédures', '#4904FD'),
(7, 1, 'domaine', 'Gestion de projet', '#4904FD'),
(8, 1, 'domaine', 'Veille et information', '#4904FD'),
(9, 1, 'domaine', 'Événementiel', '#4904FD'),
(10, 1, 'langue', 'Anglais', '#F2EA72'),
(11, 1, 'vigilance', 'Handicap', '#CFC75B'),
(12, 1, 'vigilance', 'Confidentialité', '#CFC75B');

INSERT INTO board_card_labels (card_id, label_id) VALUES
(1,1),(1,6),(1,4),(1,10),(1,11),(1,12),
(2,1),(2,3),
(3,1),(3,6),
(4,1),(4,5),(4,10),
(5,2),(5,8),
(6,2),(6,7),
(7,2),(7,9),(7,6),
(8,2),(8,4),(8,3),(8,10);

INSERT IGNORE INTO board_users (id, email, password_hash, first_name, last_name, role, active) VALUES
(1, 'direction@example.org', 'demo-hash-admin', 'Paul', 'Vasseur', 'admin', 1),
(2, 'moussa.diallo@example.org', 'demo-hash-prof', 'Moussa', 'Diallo', 'professeur', 1),
(3, 'helene.roche@example.org', 'demo-hash-prof', 'Hélène', 'Roche', 'professeur', 1);

INSERT INTO board_apprenants (id, board_id, first_name, last_name, email, access_token, active) VALUES
(1, 1, 'Camille', 'Perrin', 'camille.perrin@example.org', REPEAT('c3', 32), 1),
(2, 1, 'Yanis', 'Bouchard', 'yanis.bouchard@example.org', REPEAT('d4', 32), 1),
(3, 1, 'Sofia', 'Nguyen', 'sofia.nguyen@example.org', REPEAT('e5', 32), 1);


INSERT INTO board_card_members (card_id, member_id, status, comment, remediation_date, updated_at, updated_by) VALUES
(1, 3, 'acquis', NULL, NULL, '2026-12-14 10:00:00', 1),
(1, 4, 'en_cours', NULL, NULL, '2026-12-14 10:00:00', 2),
(1, 5, 'a_revoir', 'Critères non atteints, remédiation programmée.', '2027-02-05', '2026-12-14 10:00:00', 2),
(2, 3, 'acquis', NULL, NULL, '2026-12-14 10:00:00', 1),
(2, 4, 'en_cours', NULL, NULL, '2026-12-14 10:00:00', 2),
(2, 5, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(3, 3, 'en_cours', NULL, NULL, '2026-12-14 10:00:00', 2),
(3, 4, 'a_revoir', 'Critères non atteints, remédiation programmée.', '2027-02-05', '2026-12-14 10:00:00', 2),
(3, 5, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(4, 3, 'en_cours', NULL, NULL, '2026-12-14 10:00:00', 2),
(4, 4, 'en_cours', NULL, NULL, '2026-12-14 10:00:00', 2),
(4, 5, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(5, 3, 'a_revoir', 'Critères non atteints, remédiation programmée.', '2027-02-05', '2026-12-14 10:00:00', 2),
(5, 4, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(5, 5, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(6, 3, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(6, 4, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(6, 5, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(7, 3, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(7, 4, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(7, 5, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(8, 3, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(8, 4, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2),
(8, 5, 'non_evalue', NULL, NULL, '2026-12-14 10:00:00', 2);

INSERT INTO board_sessions_log (id, board_id, session_date, duration_h, trainer, trainer_member_id, objectives, notes) VALUES
(1, 1, '2026-11-09', 3.5, 'M. Diallo', 2, 'Poser le cadre de la fonction, cartographier les agendas et les priorites de l equipe de direction.', 'Seance d ouverture, presentation du referentiel et du tableau de competences.'),
(2, 1, '2026-11-16', 3.5, 'M. Diallo', 1, 'Construire un tableau de bord avec indicateurs et commentaire ecrit.', 'Travail sur tableur, donnees de demonstration.'),
(3, 1, '2026-11-23', 3.5, 'Mme Roche', 3, 'Analyser un processus administratif et proposer une amelioration.', 'Cartographie de processus, reperage des points de blocage.'),
(4, 1, '2026-11-30', 3.5, 'Mme Roche', 2, 'Conduire une reunion en anglais, niveau B2.', 'Jeux de role, comptes rendus bilingues.');

INSERT INTO board_session_log_competences (session_id, card_id) VALUES
(1,1),(2,2),(2,3),(3,3),(4,1),(4,4);

INSERT INTO board_validations (card_id, member_id, trainer_member_id, verdict, comment, validated_at) VALUES
(1, 1, 2, 'satisfait', 'Critères tous atteints, preuve déposée le 12/12.', '2026-12-14 10:00:00'),
(2, 1, 2, 'satisfait', 'Tableau de bord conforme, commentaire pertinent.', '2026-12-14 10:05:00'),
(1, 3, 2, 'non_satisfait', 'Expression écrite en anglais insuffisante, à repasser.', '2026-12-14 10:10:00'),
(3, 2, 3, 'non_satisfait', 'Processus décrit mais amélioration non chiffrée.', '2026-12-14 10:15:00'),
(2, 1, 3, 'satisfait', 'Seconde lecture du tableau de bord, avis confirmé.', '2026-12-14 11:30:00');

SET FOREIGN_KEY_CHECKS = 1;

-- Etats de controle pour la demonstration : un jeu deterministe par formateur,
-- pour que les compteurs et la matrice controles x formateurs ne soient pas vides.
INSERT IGNORE INTO board_card_criterion_checks (criterion_id, member_id, state, source, checked_at)
SELECT c.id, a.id,
       CASE
           WHEN MOD(c.id * 7 + a.id * 3, 11) = 0 THEN 'non_satisfait'
           WHEN MOD(c.id * 5 + a.id * 2, 7) = 0 THEN 'partiel'
           WHEN MOD(c.id + a.id, 13) = 0 THEN 'non_applicable'
           ELSE 'satisfait'
       END,
       'individuel', NOW()
FROM board_card_criteria c
JOIN board_cards bd ON bd.id = c.card_id
JOIN board_apprenants a ON a.board_id = bd.board_id;

INSERT IGNORE INTO board_card_item_checks (card_item_id, member_id, state, source, checked_at)
SELECT i.id, a.id,
       CASE
           WHEN MOD(i.id * 7 + a.id * 3, 11) = 0 THEN 'non_fait'
           WHEN MOD(i.id + a.id, 13) = 0 THEN 'non_applicable'
           ELSE 'fait'
       END,
       'individuel', NOW()
FROM board_card_items i
JOIN board_cards bd ON bd.id = i.card_id
JOIN board_apprenants a ON a.board_id = bd.board_id;

-- ---------------------------------------------------------------------
-- Affectation des formateurs aux competences (schema 006)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO board_card_trainers (card_id, user_id, role) VALUES
(1, 2, 'responsable'), (1, 3, 'intervenant'),
(2, 3, 'responsable'), (2, 2, 'intervenant'),
(3, 2, 'responsable'),
(4, 3, 'responsable'), (4, 1, 'intervenant'),
(5, 2, 'responsable'), (5, 3, 'intervenant'),
(6, 3, 'responsable'),
(7, 2, 'responsable'), (7, 1, 'intervenant'),
(8, 1, 'responsable'), (8, 2, 'intervenant');
