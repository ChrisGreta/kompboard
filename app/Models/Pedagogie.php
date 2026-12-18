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
