<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Lecture du tableau pedagogique : cartes, criteres, sous-taches, etats.
 * Toutes les requetes restent dans les tables board_.
 */
final class Pedagogie
{
    public static function board(int $boardId): ?array
    {
        $rows = Database::fetchAll(
            'SELECT b.id, b.folder_id, b.title, b.description, b.code_rncp, b.code_titre, b.millesime,
                    b.objectif_couverture, f.name AS folder_name
             FROM board_boards b
             LEFT JOIN board_folders f ON f.id = b.folder_id
             WHERE b.id = :id', ['id' => $boardId]
        );
        return $rows[0] ?? null;
    }

    /** Detail d une carte : criteres, savoir-faire, savoirs et etats par formateur. */
    public static function cardDetail(int $boardId, int $cardId): ?array
    {
        $rows = Database::fetchAll(
            'SELECT c.id, c.title, c.description, c.due_date, c.competence_code, c.bloc_code, c.domain_code,
                    c.column_id, col.title AS column_title
             FROM board_cards c
             LEFT JOIN board_columns col ON col.id = c.column_id
             WHERE c.board_id = :b AND c.id = :c LIMIT 1',
            ['b' => $boardId, 'c' => $cardId]
        );
        if ($rows === []) {
            return null;
        }
        $card = $rows[0];

        $card['labels'] = Database::fetchAll(
            'SELECT l.id, l.name, l.color, l.family FROM board_card_labels cl
             JOIN board_labels l ON l.id = cl.label_id
             WHERE cl.card_id = :c ORDER BY l.family, l.name', ['c' => $cardId]
        );

        $states = self::criterionStates($boardId);
        $criteria = Database::fetchAll(
            'SELECT id, label, position FROM board_card_criteria WHERE card_id = :c ORDER BY position, id',
            ['c' => $cardId]
        );
        foreach ($criteria as &$criterion) {
            $criterion['states'] = $states[(int) $criterion['id']] ?? [];
        }
        unset($criterion);

        $itemStates = self::itemStates($boardId);
        $items = static function (string $type) use ($cardId, $itemStates): array {
            $rows = Database::fetchAll(
                'SELECT id, label, position FROM board_card_items WHERE card_id = :c AND item_type = :t ORDER BY position, id',
                ['c' => $cardId, 't' => $type]
            );
            foreach ($rows as &$item) {
                $item['states'] = $itemStates[(int) $item['id']] ?? [];
            }
            unset($item);
            return $rows;
        };

        return [
            'card'         => $card,
            'criteria'     => $criteria,
            'savoir_faire' => $items('savoir_faire'),
            'savoirs'      => $items('savoir'),
            'learners'     => self::learners($boardId),
            'trainers'     => array_values(array_filter(self::trainers($boardId), static fn (array $t): bool => (int) $t['card_id'] === $cardId)),
        ];
    }

    /** Competences d un titre du buffer, avec leur poids et leurs etiquettes generiques. */
    public static function certificationPlan(string $code): array
    {
        $cert = Database::fetch('SELECT source FROM rncp_certification WHERE numero_fiche = :c LIMIT 1', ['c' => $code]);
        if ($cert !== null && (string) ($cert['source'] ?? 'rncp') === 'education_nationale') {
            return self::certificationPlanProgramme($code);
        }

        $doc = Database::fetch(
            "SELECT id FROM reac_document WHERE numero_fiche = :c AND statut = 'parse' ORDER BY id DESC LIMIT 1",
            ['c' => $code]
        );
        if ($doc === null) {
            return [];
        }
        $docId = (int) $doc['id'];

        $rows = Database::fetchAll(
            "SELECT rc.id, rc.numero, rc.libelle,
                    (SELECT COUNT(*) FROM reac_critere cr WHERE cr.reac_competence_id = rc.id) AS criteria,
                    (SELECT COUNT(*) FROM reac_savoir_faire sf WHERE sf.reac_competence_id = rc.id) AS sf,
                    (SELECT COUNT(*) FROM reac_savoir sv WHERE sv.reac_competence_id = rc.id) AS savoirs
             FROM reac_competence rc WHERE rc.reac_document_id = :d ORDER BY rc.numero",
            ['d' => $docId]
        );

        $labels = [];
        try {
            foreach (Database::fetchAll(
                'SELECT rc.numero, et.libelle
                 FROM reac_competence rc
                 JOIN rncp_competence nc ON nc.numero_fiche = :c AND nc.ordre = rc.numero
                 JOIN ref_competence_etiquette ce ON ce.competence_id = nc.id
                 JOIN ref_etiquette et ON et.id = ce.etiquette_id AND et.actif = 1
                 WHERE rc.reac_document_id = :d
                 ORDER BY rc.numero, ce.role, et.libelle',
                ['c' => $code, 'd' => $docId]
            ) as $link) {
                $labels[(int) $link['numero']][] = (string) $link['libelle'];
            }
        } catch (\Throwable $ignored) {
            $labels = [];
        }

        $total = 0.0;
        foreach ($rows as $row) {
            $w = (float) ((int) $row['criteria'] + (int) $row['sf'] + (int) $row['savoirs']);
            $total += $w > 0 ? $w : 1.0;
        }

        $plan = [];
        foreach ($rows as $row) {
            $w = (float) ((int) $row['criteria'] + (int) $row['sf'] + (int) $row['savoirs']);
            if ($w <= 0) {
                $w = 1.0;
            }
            $numero = (int) $row['numero'];
            $plan[] = [
                'numero'   => $numero,
                'source_id' => (int) $row['id'],
                'code'     => 'CP' . str_pad((string) $numero, 2, '0', STR_PAD_LEFT),
                'label'    => (string) $row['libelle'],
                'criteria' => (int) $row['criteria'],
                'sf'       => (int) $row['sf'],
                'savoirs'  => (int) $row['savoirs'],
                'weight'   => $w,
                'part'     => $total > 0 ? $w / $total : 0.0,
                'labels'   => $labels[$numero] ?? [],
            ];
        }

        return $plan;
    }

    /** Plan d un programme de l education nationale : themes et check-lists du buffer. */
    private static function certificationPlanProgramme(string $code): array
    {
        $rows = Database::fetchAll(
            "SELECT nc.id, nc.ordre, nc.libelle,
                    (SELECT COUNT(*) FROM ref_checklist cl
                     WHERE cl.competence_id = nc.id AND cl.niveau_code = :n AND cl.type = 'critere') AS criteria,
                    (SELECT COUNT(*) FROM ref_checklist cl
                     WHERE cl.competence_id = nc.id AND cl.niveau_code = :n AND cl.type = 'savoir_faire') AS sf,
                    (SELECT COUNT(*) FROM ref_checklist cl
                     WHERE cl.competence_id = nc.id AND cl.niveau_code = :n AND cl.type = 'savoir') AS savoirs
             FROM rncp_competence nc
             JOIN rncp_bloc nb ON nb.id = nc.bloc_id
             WHERE nc.numero_fiche = :c AND nc.disparue = 0
             ORDER BY nb.ordre, nb.code, nc.ordre, nc.id",
            ['c' => $code, 'n' => $code]
        );
        if ($rows === []) {
            return [];
        }

        $labels = [];
        try {
            foreach (Database::fetchAll(
                'SELECT nc.id, et.libelle
                 FROM rncp_competence nc
                 JOIN ref_competence_etiquette ce ON ce.competence_id = nc.id
                 JOIN ref_etiquette et ON et.id = ce.etiquette_id AND et.actif = 1
                 WHERE nc.numero_fiche = :c AND nc.disparue = 0
                 ORDER BY et.libelle',
                ['c' => $code]
            ) as $link) {
                $labels[(int) $link['id']][] = (string) $link['libelle'];
            }
        } catch (\Throwable $ignored) {
            $labels = [];
        }

        $total = 0.0;
        foreach ($rows as $row) {
            $w = (float) ((int) $row['criteria'] + (int) $row['sf'] + (int) $row['savoirs']);
            $total += $w > 0 ? $w : 1.0;
        }

        $plan = [];
        $numero = 0;
        foreach ($rows as $row) {
            $numero++;
            $w = (float) ((int) $row['criteria'] + (int) $row['sf'] + (int) $row['savoirs']);
            if ($w <= 0) {
                $w = 1.0;
            }
            $plan[] = [
                'numero'   => $numero,
                'source_id' => (int) $row['id'],
                'code'     => 'CP' . str_pad((string) $numero, 2, '0', STR_PAD_LEFT),
                'label'    => (string) $row['libelle'],
                'criteria' => (int) $row['criteria'],
                'sf'       => (int) $row['sf'],
                'savoirs'  => (int) $row['savoirs'],
                'weight'   => $w,
                'part'     => $total > 0 ? $w / $total : 0.0,
                'labels'   => $labels[(int) $row['id']] ?? [],
            ];
        }

        return $plan;
    }

    /** Formateurs actifs et etiquettes qu ils portent. */
    public static function trainersWithLabels(): array
    {
        $trainers = Database::fetchAll(
            'SELECT id, first_name, last_name, role FROM board_users WHERE active = 1 ORDER BY last_name, first_name'
        );
        $labels = [];
        try {
            foreach (Database::fetchAll('SELECT user_id, label FROM board_trainer_labels') as $row) {
                $labels[(int) $row['user_id']][] = (string) $row['label'];
            }
        } catch (\Throwable $ignored) {
            $labels = [];
        }
        foreach ($trainers as &$trainer) {
            $trainer['labels'] = $labels[(int) $trainer['id']] ?? [];
        }
        unset($trainer);
        return $trainers;
    }

    /** Identifiants des charges de formation rattaches a la session. */
    public static function sessionTrainerIds(int $boardId): array
    {
        try {
            $rows = Database::fetchAll(
                'SELECT user_id FROM board_session_trainers WHERE board_id = :b',
                ['b' => $boardId]
            );
        } catch (\Throwable $ignored) {
            return [];
        }

        return array_map('intval', array_column($rows, 'user_id'));
    }

    /** Charges de formation rattaches a la session, avec leur role. */
    public static function sessionTrainers(int $boardId): array
    {
        try {
            return Database::fetchAll(
                'SELECT u.id, u.first_name, u.last_name, u.email, st.role
                 FROM board_session_trainers st
                 JOIN board_users u ON u.id = st.user_id
                 WHERE st.board_id = :b AND u.active = 1
                 ORDER BY u.last_name, u.first_name',
                ['b' => $boardId]
            );
        } catch (\Throwable $ignored) {
            return [];
        }
    }

    /** Vrai si ce formateur est autorise a intervenir sur cette session. */
    public static function isSessionTrainer(int $boardId, int $userId): bool
    {
        if ($boardId <= 0 || $userId <= 0) {
            return false;
        }
        try {
            return (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM board_session_trainers WHERE board_id = :b AND user_id = :u',
                ['b' => $boardId, 'u' => $userId]
            ) > 0;
        } catch (\Throwable $ignored) {
            return false;
        }
    }

    /** Volume horaire d une session : reglages, poids et heures par competence. */
    public static function volumes(int $boardId, float $proposal = 600.0): array
    {
        $settings = null;
        try {
            $settings = Database::fetch(
                'SELECT volume_heures, volume_mode FROM board_session_settings WHERE board_id = :b',
                ['b' => $boardId]
            );
        } catch (\Throwable $ignored) {
            $settings = null;
        }

        $total = ($settings !== null && $settings['volume_heures'] !== null) ? (float) $settings['volume_heures'] : null;
        $mode = (string) ($settings['volume_mode'] ?? 'reac');

        $cards = Database::fetchAll(
            "SELECT c.id, c.title, c.competence_code,
                    (SELECT COUNT(*) FROM board_card_criteria cr WHERE cr.card_id = c.id) AS criteria,
                    (SELECT COUNT(*) FROM board_card_items i WHERE i.card_id = c.id AND i.item_type = 'savoir_faire') AS sf,
                    (SELECT COUNT(*) FROM board_card_items i WHERE i.card_id = c.id AND i.item_type <> 'savoir_faire') AS savoirs
             FROM board_cards c WHERE c.board_id = :b ORDER BY c.position, c.id",
            ['b' => $boardId]
        );

        $saved = [];
        try {
            foreach (Database::fetchAll('SELECT card_id, hours, manual FROM board_session_volumes WHERE board_id = :b', ['b' => $boardId]) as $row) {
                $saved[(int) $row['card_id']] = $row;
            }
        } catch (\Throwable $ignored) {
            $saved = [];
        }

        $weights = [];
        $totalWeight = 0.0;
        foreach ($cards as $card) {
            $w = (float) ((int) $card['criteria'] + (int) $card['sf'] + (int) $card['savoirs']);
            if ($w <= 0) {
                $w = 1.0;
            }
            $weights[(int) $card['id']] = $w;
            $totalWeight += $w;
        }

        $base = $total !== null ? $total : $proposal;
        $rows = [];
        $sum = 0.0;
        foreach ($cards as $card) {
            $cardId = (int) $card['id'];
            $savedRow = $saved[$cardId] ?? null;
            $manual = $savedRow !== null && (int) $savedRow['manual'] === 1;
            $weight = $weights[$cardId];
            $part = $totalWeight > 0 ? $weight / $totalWeight : 0.0;
            $hours = $savedRow !== null ? (float) $savedRow['hours'] : round($base * $part, 1);
            $sum += $hours;
            $rows[] = [
                'card_id'   => $cardId,
                'title'     => (string) $card['title'],
                'code'      => (string) ($card['competence_code'] ?? ''),
                'weight'    => $weight,
                'part'      => $part,
                'hours'     => $hours,
                'manual'    => $manual,
            ];
        }

        return [
            'total'    => $total,
            'mode'     => $mode,
            'proposal' => $proposal,
            'base'     => $base,
            'rows'     => $rows,
            'sum'      => round($sum, 1),
        ];
    }

    /** Enregistre le volume total et redistribue les heures par competence. */
    public static function saveVolumes(int $boardId, ?float $total, string $mode, bool $resetManual = false): void
    {
        $mode = $mode === 'manuel' ? 'manuel' : 'reac';

        Database::run(
            'INSERT INTO board_session_settings (board_id, volume_heures, volume_mode) VALUES (:b, :v, :m)
             ON DUPLICATE KEY UPDATE volume_heures = VALUES(volume_heures), volume_mode = VALUES(volume_mode)',
            ['b' => $boardId, 'v' => $total, 'm' => $mode]
        );

        if ($total === null) {
            Database::run('DELETE FROM board_session_volumes WHERE board_id = :b', ['b' => $boardId]);
            return;
        }

        $weights = [];
        $totalWeight = 0.0;
        foreach (Database::fetchAll('SELECT id FROM board_cards WHERE board_id = :b ORDER BY position, id', ['b' => $boardId]) as $card) {
            $cardId = (int) $card['id'];
            $w = (float) ((int) Database::fetchColumn('SELECT COUNT(*) FROM board_card_criteria WHERE card_id = :c', ['c' => $cardId])
                + (int) Database::fetchColumn('SELECT COUNT(*) FROM board_card_items WHERE card_id = :c', ['c' => $cardId]));
            if ($w <= 0) {
                $w = 1.0;
            }
            $weights[$cardId] = $w;
            $totalWeight += $w;
        }
        if ($weights === [] || $totalWeight <= 0) {
            return;
        }

        $kept = [];
        $keptSum = 0.0;
        if (!$resetManual) {
            foreach (Database::fetchAll('SELECT card_id, hours FROM board_session_volumes WHERE board_id = :b AND manual = 1', ['b' => $boardId]) as $row) {
                $kept[(int) $row['card_id']] = (float) $row['hours'];
                $keptSum += (float) $row['hours'];
            }
        }

        $free = max(0.0, $total - $keptSum);
        $freeWeight = 0.0;
        foreach ($weights as $cardId => $w) {
            if (!isset($kept[$cardId])) {
                $freeWeight += $w;
            }
        }

        Database::run('DELETE FROM board_session_volumes WHERE board_id = :b', ['b' => $boardId]);

        $largest = 0;
        $largestWeight = -1.0;
        $assigned = $keptSum;
        foreach ($weights as $cardId => $w) {
            if (isset($kept[$cardId])) {
                $hours = $kept[$cardId];
            } else {
                $hours = $freeWeight > 0 ? round($free * ($w / $freeWeight), 1) : 0.0;
                $assigned += $hours;
            }
            if ($w > $largestWeight) {
                $largestWeight = $w;
                $largest = $cardId;
            }
            Database::run(
                'INSERT INTO board_session_volumes (board_id, card_id, weight, hours, manual) VALUES (:b, :c, :w, :h, :m)
                 ON DUPLICATE KEY UPDATE weight = VALUES(weight), hours = VALUES(hours), manual = VALUES(manual)',
                ['b' => $boardId, 'c' => $cardId, 'w' => $w, 'h' => $hours, 'm' => isset($kept[$cardId]) ? 1 : 0]
            );
        }

        $gap = round($total - $assigned, 1);
        if (abs($gap) >= 0.1 && $largest > 0) {
            Database::run(
                'UPDATE board_session_volumes SET hours = ROUND(hours + :g, 1) WHERE board_id = :b AND card_id = :c',
                ['g' => $gap, 'b' => $boardId, 'c' => $largest]
            );
        }
    }

    /** Fixe a la main les heures d une competence. */
    public static function setCardVolume(int $boardId, int $cardId, float $hours): void
    {
        $hours = max(0.0, min(9999.0, $hours));
        Database::run(
            'INSERT INTO board_session_volumes (board_id, card_id, weight, hours, manual) VALUES (:b, :c, 0, :h, 1)
             ON DUPLICATE KEY UPDATE hours = VALUES(hours), manual = 1',
            ['b' => $boardId, 'c' => $cardId, 'h' => $hours]
        );
    }

    /** Journal des validations d un tableau, filtrable par eleve et par carte. */
    public static function history(int $boardId, int $memberId = 0, int $cardId = 0, int $limit = 300): array
    {
        $sql = 'SELECT h.id, h.created_at, h.old_state, h.new_state, h.target_kind, h.member_id,
                       c.competence_code, c.title AS card_title,
                       COALESCE(cr.label, it.label) AS label,
                       s.first_name AS student_first, s.last_name AS student_last,
                       u.first_name AS trainer_first, u.last_name AS trainer_last
                FROM board_check_history h
                LEFT JOIN board_cards c ON c.id = h.card_id
                LEFT JOIN board_card_criteria cr ON h.target_kind = \'criterion\' AND cr.id = h.target_id
                LEFT JOIN board_card_items it ON h.target_kind = \'item\' AND it.id = h.target_id
                LEFT JOIN board_students s ON s.id = h.member_id
                LEFT JOIN board_users u ON u.id = h.checked_by
                WHERE h.board_id = :b';
        $params = ['b' => $boardId];
        if ($memberId > 0) {
            $sql .= ' AND h.member_id = :m';
            $params['m'] = $memberId;
        }
        if ($cardId > 0) {
            $sql .= ' AND h.card_id = :c';
            $params['c'] = $cardId;
        }
        $sql .= ' ORDER BY h.created_at DESC, h.id DESC LIMIT ' . max(1, min(1000, $limit));

        try {
            return Database::fetchAll($sql, $params);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Cartes d un tableau avec l avancement d un etudiant donne. */
    public static function studentCards(int $boardId, int $memberId): array
    {
        $cards = Database::fetchAll(
            'SELECT c.id, c.title, c.competence_code, c.bloc_code, c.domain_code
             FROM board_cards c WHERE c.board_id = :b ORDER BY c.position, c.id',
            ['b' => $boardId]
        );
        $critStates = self::criterionStates($boardId);
        $itemStates = self::itemStates($boardId);

        foreach ($cards as &$card) {
            $cardId = (int) $card['id'];
            $criteria = Database::fetchAll(
                'SELECT id, label, position FROM board_card_criteria WHERE card_id = :c ORDER BY position, id',
                ['c' => $cardId]
            );
            $items = Database::fetchAll(
                'SELECT id, label, item_type FROM board_card_items WHERE card_id = :c ORDER BY item_type, position, id',
                ['c' => $cardId]
            );

            $critTotal = count($criteria);
            $critAcquis = 0;
            $started = false;
            foreach ($criteria as &$criterion) {
                $state = (string) ($critStates[(int) $criterion['id']][$memberId] ?? '');
                $criterion['state'] = $state;
                if ($state !== '') {
                    $started = true;
                }
                if ($state === 'acquis' || $state === 'satisfait') {
                    $critAcquis++;
                }
            }
            unset($criterion);

            $itemAcquis = 0;
            foreach ($items as &$item) {
                $state = (string) ($itemStates[(int) $item['id']][$memberId] ?? '');
                $item['state'] = $state;
                if ($state !== '') {
                    $started = true;
                }
                if ($state === 'acquis' || $state === 'fait') {
                    $itemAcquis++;
                }
            }
            unset($item);

            $toConsolidate = false;
            foreach ($criteria as $criterion) {
                if (in_array((string) ($criterion['state'] ?? ''), ['non_acquis', 'non_satisfait'], true)) {
                    $toConsolidate = true;
                }
            }
            foreach ($items as $item) {
                if (in_array((string) ($item['state'] ?? ''), ['non_acquis', 'non_fait'], true)) {
                    $toConsolidate = true;
                }
            }

            $status = 'a_venir';
            if ($toConsolidate) {
                $status = 'a_consolider';
            } elseif ($critTotal > 0 && $critAcquis >= $critTotal) {
                $status = 'acquis';
            } elseif ($started) {
                $status = 'en_cours';
            }

            $card['criteria'] = $criteria;
            $card['items'] = $items;
            $card['crit_total'] = $critTotal;
            $card['crit_acquis'] = $critAcquis;
            $card['items_total'] = count($items);
            $card['items_acquis'] = $itemAcquis;
            $card['status'] = $status;
            $card['to_consolidate'] = $toConsolidate;
            $card['percent'] = $critTotal > 0 ? (int) round(100 * $critAcquis / $critTotal) : 0;
        }
        unset($card);

        return $cards;
    }

    /** Plateau kanban : colonnes, cartes, compteurs et etiquettes. */
    public static function kanban(int $boardId): array
    {
        $columns = Database::fetchAll(
            'SELECT id, title, position, is_done FROM board_columns WHERE board_id = :id ORDER BY position, id',
            ['id' => $boardId]
        );
        $cards = Database::fetchAll(
            'SELECT c.id, c.column_id, c.title, c.description, c.competence_code, c.bloc_code
             FROM board_cards c WHERE c.board_id = :id ORDER BY c.position, c.id',
            ['id' => $boardId]
        );

        $criteria = [];
        foreach (Database::fetchAll(
            'SELECT cr.card_id, COUNT(*) AS total,
                    SUM(CASE WHEN ck.nb > 0 AND ck.ok = ck.nb THEN 1 ELSE 0 END) AS verts,
                    SUM(CASE WHEN ck.bad > 0 THEN 1 ELSE 0 END) AS rouges,
                    SUM(CASE WHEN ck.nb IS NULL OR ck.nb = 0 THEN 1 ELSE 0 END) AS vides
             FROM board_card_criteria cr
             JOIN board_cards c ON c.id = cr.card_id
             LEFT JOIN (SELECT criterion_id, COUNT(*) AS nb,
                               SUM(state = \'satisfait\') AS ok,
                               SUM(state IN (\'non_satisfait\', \'non_acquis\')) AS bad
                        FROM board_card_criterion_checks GROUP BY criterion_id) ck ON ck.criterion_id = cr.id
             WHERE c.board_id = :id GROUP BY cr.card_id', ['id' => $boardId]
        ) as $row) {
            $criteria[(int) $row['card_id']] = [(int) $row['total'], (int) $row['verts'], (int) $row['rouges'], (int) $row['vides']];
        }

        $items = [];
        foreach (Database::fetchAll(
            'SELECT it.card_id, it.item_type, COUNT(*) AS total,
                    SUM(CASE WHEN ck.nb > 0 AND ck.ok = ck.nb THEN 1 ELSE 0 END) AS verts,
                    SUM(CASE WHEN ck.bad > 0 THEN 1 ELSE 0 END) AS rouges,
                    SUM(CASE WHEN ck.nb IS NULL OR ck.nb = 0 THEN 1 ELSE 0 END) AS vides
             FROM board_card_items it
             JOIN board_cards c ON c.id = it.card_id
             LEFT JOIN (SELECT card_item_id, COUNT(*) AS nb,
                               SUM(state = \'fait\') AS ok,
                               SUM(state IN (\'non_fait\', \'non_acquis\')) AS bad
                        FROM board_card_item_checks GROUP BY card_item_id) ck ON ck.card_item_id = it.id
             WHERE c.board_id = :id GROUP BY it.card_id, it.item_type', ['id' => $boardId]
        ) as $row) {
            $items[(int) $row['card_id']][(string) $row['item_type']] = [(int) $row['total'], (int) $row['verts'], (int) $row['rouges'], (int) $row['vides']];
        }

        $labels = [];
        foreach (Database::fetchAll(
            'SELECT cl.card_id, l.name, l.color, l.family
             FROM board_card_labels cl
             JOIN board_labels l ON l.id = cl.label_id
             JOIN board_cards c ON c.id = cl.card_id
             WHERE c.board_id = :id ORDER BY l.family, l.name', ['id' => $boardId]
        ) as $row) {
            $labels[(int) $row['card_id']][] = $row;
        }

        $onCard = [];
        $trainerCount = [];
        foreach (self::trainers($boardId) as $trainer) {
            $cardKey = (int) $trainer['card_id'];
            $onCard[$cardKey][] = $trainer;
            $trainerCount[$cardKey] = ($trainerCount[$cardKey] ?? 0) + 1;
        }

        $byColumn = [];
        $totals = ['cards' => 0, 'criteria' => 0, 'green' => 0, 'savoir_faire' => 0, 'savoir_faire_green' => 0, 'savoirs' => 0, 'savoirs_green' => 0, 'red' => 0, 'amber' => 0, 'empty' => 0];
        foreach ($cards as $card) {
            $id = (int) $card['id'];
            [$critTotal, $critGreen, $critRed, $critVide] = $criteria[$id] ?? [0, 0, 0, 0];
            [$sfTotal, $sfGreen, $sfRed, $sfVide] = $items[$id]['savoir_faire'] ?? [0, 0, 0, 0];
            [$svTotal, $svGreen, $svRed, $svVide] = $items[$id]['savoir'] ?? [0, 0, 0, 0];
            $card['criteria_total'] = $critTotal;
            $card['criteria_green'] = $critGreen;
            $card['savoir_faire_total'] = $sfTotal;
            $card['savoir_faire_green'] = $sfGreen;
            $card['savoirs_total'] = $svTotal;
            $card['savoirs_green'] = $svGreen;
            $card['labels'] = $labels[$id] ?? [];
            $card['trainers'] = $onCard[$id] ?? [];
            $card['initials'] = array_map(static fn (array $t): string => (string) $t['initials'], $card['trainers']);
            $byColumn[(int) $card['column_id']][] = $card;

            $totals['cards']++;
            $totals['criteria'] += $critTotal;
            $totals['green'] += $critGreen;
            $totals['savoir_faire'] += $sfTotal;
            $totals['savoir_faire_green'] += $sfGreen;
            $totals['savoirs'] += $svTotal;
            $totals['savoirs_green'] += $svGreen;
            $totals['red'] += $critRed + $sfRed + $svRed;
            $totals['empty'] += $critVide + $sfVide + $svVide;
            $totals['amber'] += ($critTotal - $critGreen - $critRed - $critVide)
                + ($sfTotal - $sfGreen - $sfRed - $sfVide)
                + ($svTotal - $svGreen - $svRed - $svVide);
        }

        $palette = ['#2563eb', '#16a34a', '#7c3aed', '#ea580c', '#0891b2', '#db2777'];
        foreach ($columns as $index => &$column) {
            $column['color'] = $palette[$index % count($palette)];
            $column['cards'] = $byColumn[(int) $column['id']] ?? [];
        }
        unset($column);

        return ['columns' => $columns, 'totals' => $totals];
    }

    /** Toutes les formations, avec leur dossier. */
    public static function boards(): array
    {
        return Database::fetchAll(
            'SELECT b.id, b.title, b.description, b.code_rncp, b.code_titre, b.millesime, b.folder_id,
                    b.objectif_couverture, f.name AS folder_name,
                    CASE WHEN b.code_rncp IS NULL OR b.code_rncp = \'\' THEN \'\'
                         ELSE COALESCE((SELECT c.source FROM rncp_certification c
                                        WHERE c.numero_fiche = b.code_rncp LIMIT 1), \'rncp\')
                    END AS source
             FROM board_boards b
             LEFT JOIN board_folders f ON f.id = b.folder_id
             ORDER BY f.position, f.name, b.title'
        );
    }

    /** Titres du buffer, avec leur avancement REAC et leurs liens valides. */
    public static function certifications(): array
    {
        $sql = static function (string $drapeau, bool $avecChecklist = true): string {
            $estProgramme = "c.source = 'education_nationale'";
            $crit = $avecChecklist
                ? "(SELECT COUNT(*) FROM ref_checklist cl
"
                    . "JOIN rncp_competence rc ON rc.id = cl.competence_id
"
                    . "WHERE rc.numero_fiche = c.numero_fiche AND rc.disparue = 0 AND cl.niveau_code = c.numero_fiche AND cl.type = 'critere')"
                : '0';
            $sf = $avecChecklist
                ? "(SELECT COUNT(*) FROM ref_checklist cl
"
                    . "JOIN rncp_competence rc ON rc.id = cl.competence_id
"
                    . "WHERE rc.numero_fiche = c.numero_fiche AND rc.disparue = 0 AND cl.niveau_code = c.numero_fiche AND cl.type = 'savoir_faire')"
                : '0';
            $sav = $avecChecklist
                ? "(SELECT COUNT(*) FROM ref_checklist cl
"
                    . "JOIN rncp_competence rc ON rc.id = cl.competence_id
"
                    . "WHERE rc.numero_fiche = c.numero_fiche AND rc.disparue = 0 AND cl.niveau_code = c.numero_fiche AND cl.type = 'savoir')"
                : '0';
            return "SELECT c.numero_fiche, c.intitule, c.actif, c.source, c.famille, c.niveau_code,
                        c.volume_heures, c.volume_mode, {$drapeau} AS volume_valide,
                        CASE WHEN {$estProgramme} THEN
                            (SELECT COUNT(*) FROM rncp_bloc b WHERE b.numero_fiche = c.numero_fiche)
                        ELSE 0 END AS blocs,
                        CASE WHEN {$estProgramme} THEN NULL ELSE
                            (SELECT d.millesime FROM reac_document d WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse' ORDER BY d.id DESC LIMIT 1)
                        END AS millesime,
                        CASE WHEN {$estProgramme} THEN 0 ELSE
                            (SELECT COUNT(*) FROM reac_document d WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse')
                        END AS docs,
                        CASE WHEN {$estProgramme} THEN
                            (SELECT COUNT(*) FROM rncp_competence rc WHERE rc.numero_fiche = c.numero_fiche AND rc.disparue = 0)
                        ELSE
                            (SELECT COUNT(*) FROM reac_competence rc
                             JOIN reac_document d ON d.id = rc.reac_document_id
                             WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse')
                        END AS competences,
                        CASE WHEN {$estProgramme} THEN {$crit} ELSE
                            (SELECT COUNT(*) FROM reac_critere cr
                             JOIN reac_competence rc ON rc.id = cr.reac_competence_id
                             JOIN reac_document d ON d.id = rc.reac_document_id
                             WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse')
                        END AS criteres,
                        CASE WHEN {$estProgramme} THEN {$sf} ELSE
                            (SELECT COUNT(*) FROM reac_savoir_faire sf
                             JOIN reac_competence rc ON rc.id = sf.reac_competence_id
                             JOIN reac_document d ON d.id = rc.reac_document_id
                             WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse')
                        END AS savoir_faire,
                        CASE WHEN {$estProgramme} THEN {$sav} ELSE
                            (SELECT COUNT(*) FROM reac_savoir s
                             JOIN reac_competence rc ON rc.id = s.reac_competence_id
                             JOIN reac_document d ON d.id = rc.reac_document_id
                             WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse')
                        END AS savoirs,
                        CASE WHEN {$estProgramme} THEN 0 ELSE
                            (SELECT COUNT(*) FROM reac_lien l
                             JOIN reac_competence rc ON rc.id = l.reac_competence_id
                             JOIN reac_document d ON d.id = rc.reac_document_id
                             WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse' AND l.statut = 'valide')
                        END AS liens
                 FROM rncp_certification c
                 WHERE c.actif = 'ACTIVE'
                   AND {$drapeau} = 1
                   AND (
                        ({$estProgramme}
                         AND EXISTS (SELECT 1 FROM rncp_bloc b WHERE b.numero_fiche = c.numero_fiche)
                         AND EXISTS (SELECT 1 FROM rncp_competence rc WHERE rc.numero_fiche = c.numero_fiche AND rc.disparue = 0))
                        OR
                        (COALESCE(c.source, 'rncp') <> 'education_nationale'
                         AND EXISTS (SELECT 1 FROM reac_document d WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse')
                         AND EXISTS (SELECT 1 FROM reac_competence rc
                                     JOIN reac_document d ON d.id = rc.reac_document_id
                                     WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse')
                         AND EXISTS (SELECT 1 FROM reac_critere cr
                                     JOIN reac_competence rc ON rc.id = cr.reac_competence_id
                                     JOIN reac_document d ON d.id = rc.reac_document_id
                                     WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse')
                         AND NOT EXISTS (SELECT 1 FROM reac_lien l
                                         JOIN reac_competence rc ON rc.id = l.reac_competence_id
                                         JOIN reac_document d ON d.id = rc.reac_document_id
                                         WHERE d.numero_fiche = c.numero_fiche AND d.statut = 'parse' AND l.statut <> 'valide'))
                   )
                 ORDER BY (c.source = 'education_nationale'), c.numero_fiche";
        };
        try {
            return Database::fetchAll($sql('c.volume_valide'));
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'volume_valide')) {
                try {
                    return Database::fetchAll($sql('0'));
                } catch (\Throwable $e2) {
                    error_log('KompBoard certifications : ' . $e2->getMessage());
                    return [];
                }
            }
            if (str_contains($e->getMessage(), 'ref_checklist')) {
                try {
                    return Database::fetchAll($sql('c.volume_valide', false));
                } catch (\Throwable $e3) {
                    error_log('KompBoard certifications : ' . $e3->getMessage());
                    return [];
                }
            }
            error_log('KompBoard certifications : ' . $e->getMessage());
            return [];
        }
    }

    /** Volume horaire du buffer : retourne aussi l etat de validation s il est disponible. */
    public static function certificationVolume(string $code): ?array
    {
        try {
            $row = Database::fetch(
                'SELECT volume_heures, volume_mode, volume_valide FROM rncp_certification WHERE numero_fiche = :c LIMIT 1',
                ['c' => $code]
            );
        } catch (\Throwable $e) {
            try {
                $row = Database::fetch(
                    'SELECT volume_heures, volume_mode, 0 AS volume_valide FROM rncp_certification WHERE numero_fiche = :c LIMIT 1',
                    ['c' => $code]
                );
            } catch (\Throwable $e2) {
                return null;
            }
        }
        return $row === null ? null : $row;
    }

    /** Sessions enregistrees, par tableau. */
    public static function session(int $boardId): ?array
    {
        try {
            $rows = Database::fetchAll('SELECT label, start_date, end_date, code_rncp FROM board_sessions WHERE board_id = :b LIMIT 1', ['b' => $boardId]);
        } catch (\Throwable $e) {
            return null;
        }
        return $rows === [] ? null : $rows[0];
    }

    /** Dossiers avec le nombre de formations. */
    public static function folders(): array
    {
        return Database::fetchAll(
            'SELECT f.id, f.name, COUNT(b.id) AS boards
             FROM board_folders f
             LEFT JOIN board_boards b ON b.folder_id = f.id
             GROUP BY f.id, f.name, f.position
             ORDER BY f.position, f.name'
        );
    }

    public static function firstBoardId(): ?int
    {
        $id = Database::fetchColumn('SELECT id FROM board_boards ORDER BY id LIMIT 1');
        return $id === false || $id === null ? null : (int) $id;
    }

    /** Apprenants de la formation (destinataires de l evaluation). */
    public static function learners(int $boardId): array
    {
        try {
            return Database::fetchAll(
                'SELECT id, first_name, last_name, email FROM board_students
                 WHERE board_id = :id AND active = 1 ORDER BY last_name, first_name',
                ['id' => $boardId]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Etudiants d une session. */
    public static function students(int $boardId): array
    {
        try {
            return Database::fetchAll(
                'SELECT id, first_name, last_name, email, active, access_token
                 FROM board_students WHERE board_id = :b ORDER BY last_name, first_name',
                ['b' => $boardId]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Ancien nom, conserve pour les vues existantes. */
    public static function members(int $boardId): array
    {
        return self::learners($boardId);
    }

    /** Formateurs affectes aux cartes, avec leur role sur la competence. */
    public static function trainers(int $boardId): array
    {
        try {
            $rows = Database::fetchAll(
                'SELECT ct.card_id, ct.role, u.id, u.first_name, u.last_name
                 FROM board_card_trainers ct
                 JOIN board_users u ON u.id = ct.user_id
                 JOIN board_cards c ON c.id = ct.card_id
                 WHERE c.board_id = :id
                 ORDER BY FIELD(ct.role, \'responsable\', \'intervenant\'), u.last_name, u.first_name',
                ['id' => $boardId]
            );
        } catch (\Throwable $e) {
            return [];
        }
        foreach ($rows as &$row) {
            $row['initials'] = mb_strtoupper(mb_substr((string) $row['first_name'], 0, 1) . mb_substr((string) $row['last_name'], 0, 1));
        }
        unset($row);
        return $rows;
    }

    public static function cards(int $boardId): array
    {
        return Database::fetchAll(
            'SELECT id, title, competence_code, bloc_code, domain_code, position
             FROM board_cards WHERE board_id = :id ORDER BY position, id',
            ['id' => $boardId]
        );
    }

    /** Criteres d evaluation, dans l ordre des cartes. */
    public static function criteria(int $boardId): array
    {
        return Database::fetchAll(
            'SELECT cr.id, cr.card_id, cr.label, cr.position, c.competence_code, c.title AS card_title
             FROM board_card_criteria cr
             JOIN board_cards c ON c.id = cr.card_id
             WHERE c.board_id = :id
             ORDER BY c.position, c.id, cr.position, cr.id',
            ['id' => $boardId]
        );
    }

    /** Sous-taches : savoir-faire ou savoirs. */
    public static function items(int $boardId, string $type): array
    {
        return Database::fetchAll(
            'SELECT it.id, it.card_id, it.label, it.position, c.competence_code, c.title AS card_title
             FROM board_card_items it
             JOIN board_cards c ON c.id = it.card_id
             WHERE c.board_id = :id AND it.item_type = :type
             ORDER BY c.position, c.id, it.position, it.id',
            ['id' => $boardId, 'type' => $type]
        );
    }

    /** @return array<int, array<int, string>> critere => [membre => etat] */
    public static function criterionStates(int $boardId): array
    {
        $rows = Database::fetchAll(
            'SELECT ck.criterion_id, ck.member_id, ck.state
             FROM board_card_criterion_checks ck
             JOIN board_card_criteria cr ON cr.id = ck.criterion_id
             JOIN board_cards c ON c.id = cr.card_id
             WHERE c.board_id = :id', ['id' => $boardId]
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['criterion_id']][(int) $row['member_id']] = (string) $row['state'];
        }
        return $map;
    }

    /** @return array<int, array<int, string>> sous-tache => [membre => etat] */
    public static function itemStates(int $boardId): array
    {
        $rows = Database::fetchAll(
            'SELECT ck.card_item_id, ck.member_id, ck.state
             FROM board_card_item_checks ck
             JOIN board_card_items it ON it.id = ck.card_item_id
             JOIN board_cards c ON c.id = it.card_id
             WHERE c.board_id = :id', ['id' => $boardId]
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['card_item_id']][(int) $row['member_id']] = (string) $row['state'];
        }
        return $map;
    }
}
