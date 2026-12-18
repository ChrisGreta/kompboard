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
            'SELECT b.id, b.title, b.description, b.code_rncp, b.code_titre, b.millesime,
                    b.objectif_couverture, f.name AS folder_name
             FROM board_boards b
             LEFT JOIN board_folders f ON f.id = b.folder_id
             WHERE b.id = :id', ['id' => $boardId]
        );
        return $rows[0] ?? null;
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
                    SUM(CASE WHEN ck.nb > 0 AND ck.ok = ck.nb THEN 1 ELSE 0 END) AS verts
             FROM board_card_criteria cr
             JOIN board_cards c ON c.id = cr.card_id
             LEFT JOIN (SELECT criterion_id, COUNT(*) AS nb, SUM(state = \'satisfait\') AS ok
                        FROM board_card_criterion_checks GROUP BY criterion_id) ck ON ck.criterion_id = cr.id
             WHERE c.board_id = :id GROUP BY cr.card_id', ['id' => $boardId]
        ) as $row) {
            $criteria[(int) $row['card_id']] = [(int) $row['total'], (int) $row['verts']];
        }

        $items = [];
        foreach (Database::fetchAll(
            'SELECT it.card_id, it.item_type, COUNT(*) AS total,
                    SUM(CASE WHEN ck.nb > 0 AND ck.ok = ck.nb THEN 1 ELSE 0 END) AS verts
             FROM board_card_items it
             JOIN board_cards c ON c.id = it.card_id
             LEFT JOIN (SELECT card_item_id, COUNT(*) AS nb, SUM(state = \'fait\') AS ok
                        FROM board_card_item_checks GROUP BY card_item_id) ck ON ck.card_item_id = it.id
             WHERE c.board_id = :id GROUP BY it.card_id, it.item_type', ['id' => $boardId]
        ) as $row) {
            $items[(int) $row['card_id']][(string) $row['item_type']] = [(int) $row['total'], (int) $row['verts']];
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

        $members = self::members($boardId);
        $initials = [];
        foreach ($members as $member) {
            $initials[(int) $member['id']] = mb_strtoupper(mb_substr((string) $member['first_name'], 0, 1) . mb_substr((string) $member['last_name'], 0, 1));
        }
        $onCard = [];
        foreach (Database::fetchAll(
            'SELECT DISTINCT cr.card_id, ck.member_id
             FROM board_card_criterion_checks ck
             JOIN board_card_criteria cr ON cr.id = ck.criterion_id
             JOIN board_cards c ON c.id = cr.card_id
             WHERE c.board_id = :id', ['id' => $boardId]
        ) as $row) {
            $memberId = (int) $row['member_id'];
            if (isset($initials[$memberId])) {
                $onCard[(int) $row['card_id']][$memberId] = $initials[$memberId];
            }
        }

        $byColumn = [];
        $totals = ['cards' => 0, 'criteria' => 0, 'green' => 0, 'savoir_faire' => 0, 'savoir_faire_green' => 0, 'savoirs' => 0, 'savoirs_green' => 0];
        foreach ($cards as $card) {
            $id = (int) $card['id'];
            [$critTotal, $critGreen] = $criteria[$id] ?? [0, 0];
            [$sfTotal, $sfGreen] = $items[$id]['savoir_faire'] ?? [0, 0];
            [$svTotal, $svGreen] = $items[$id]['savoir'] ?? [0, 0];
            $card['criteria_total'] = $critTotal;
            $card['criteria_green'] = $critGreen;
            $card['savoir_faire_total'] = $sfTotal;
            $card['savoir_faire_green'] = $sfGreen;
            $card['savoirs_total'] = $svTotal;
            $card['savoirs_green'] = $svGreen;
            $card['labels'] = $labels[$id] ?? [];
            $card['initials'] = array_values($onCard[$id] ?? []);
            $byColumn[(int) $card['column_id']][] = $card;

            $totals['cards']++;
            $totals['criteria'] += $critTotal;
            $totals['green'] += $critGreen;
            $totals['savoir_faire'] += $sfTotal;
            $totals['savoir_faire_green'] += $sfGreen;
            $totals['savoirs'] += $svTotal;
            $totals['savoirs_green'] += $svGreen;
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
            'SELECT b.id, b.title, b.description, b.code_rncp, b.code_titre, b.millesime,
                    b.objectif_couverture, f.name AS folder_name
             FROM board_boards b
             LEFT JOIN board_folders f ON f.id = b.folder_id
             ORDER BY f.position, f.name, b.title'
        );
    }

    public static function firstBoardId(): ?int
    {
        $id = Database::fetchColumn('SELECT id FROM board_boards ORDER BY id LIMIT 1');
        return $id === false || $id === null ? null : (int) $id;
    }

    public static function members(int $boardId): array
    {
        return Database::fetchAll(
            'SELECT id, first_name, last_name, email FROM board_apprenants
             WHERE board_id = :id AND active = 1 ORDER BY last_name, first_name',
            ['id' => $boardId]
        );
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
