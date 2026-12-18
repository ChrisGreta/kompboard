<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Pedagogie;

/** Tableau formateur : une ligne par controle, etat majoritaire et detail par apprenant. */
final class FormateurController extends BaseController
{
    /** Severite croissante : sert a departager deux etats aussi frequents. */
    private const SEVERITY = [
        'satisfait' => 3, 'fait' => 3, 'partiel' => 2,
        'non_satisfait' => 1, 'non_fait' => 1, 'non_applicable' => 0,
    ];

    public function index(): never
    {
        $user = \App\Core\App::requireUser();
        $isAdmin = ($user['role'] ?? '') === 'admin';
        $version = trim((string) @file_get_contents(BASE_PATH . '/version.txt'));

        try {
            $cards = [];
            foreach (Pedagogie::boards() as $board) {
                $id = (int) $board['id'];
                $members = Pedagogie::members($id);
                $criteres = Pedagogie::criteria($id);
                $savoirFaire = Pedagogie::items($id, 'savoir_faire');
                $savoirs = Pedagogie::items($id, 'savoir');
                $blocks = [
                    $this->block('criteres', 'Criteres', $criteres, Pedagogie::criterionStates($id), $members, ['satisfait', 'partiel', 'non_satisfait', 'non_applicable']),
                    $this->block('savoir-faire', 'Savoir-faire', $savoirFaire, Pedagogie::itemStates($id), $members, ['fait', 'non_fait', 'non_applicable']),
                    $this->block('savoirs', 'Savoirs', $savoirs, Pedagogie::itemStates($id), $members, ['fait', 'non_fait', 'non_applicable']),
                ];
                $totalCriteres = count($criteres);
                $cards[] = [
                    'board'        => $board,
                    'formateurs'   => count($members),
                    'criteres'     => ['closed' => $blocks[0]['closed'], 'total' => $totalCriteres],
                    'savoir_faire' => ['closed' => $blocks[1]['closed'], 'total' => count($savoirFaire)],
                    'savoirs'      => ['closed' => $blocks[2]['closed'], 'total' => count($savoirs)],
                    'progress'     => $totalCriteres > 0 ? (int) round(100 * $blocks[0]['closed'] / $totalCriteres) : 0,
                ];
            }

            $q = trim((string) ($_GET['q'] ?? ''));
            $folder = isset($_GET['folder']) ? (int) $_GET['folder'] : 0;
            $cards = array_values(array_filter($cards, static function (array $card) use ($q, $folder): bool {
                if ($folder > 0 && (int) ($card['board']['folder_id'] ?? 0) !== $folder) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                $haystack = ($card['board']['title'] ?? '') . ' ' . ($card['board']['code_rncp'] ?? '') . ' ' . ($card['board']['folder_name'] ?? '');
                return mb_stripos($haystack, $q) !== false;
            }));

            Response::view('formateur/index', [
                'layout'  => null,
                'cards'   => $cards,
                'isAdmin' => $isAdmin,
                'canCreate' => $canCreate,
                'version' => $version,
            ]);
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
            $missing = [];
            try {
                $missing = array_column(\App\Core\Schema::status()['files'] ?? [], 'missing');
            } catch (\Throwable $ignored) {
                $missing = [];
            }
            $flat = [];
            foreach ($missing as $list) {
                foreach ((array) $list as $name) {
                    $flat[] = $name;
                }
            }
            Response::view('formateur/vide', [
                'layout'  => null,
                'message' => 'Les formations ne peuvent pas etre chargees.'
                    . ($flat === [] ? ' Le schema est probablement incomplet.' : ' Objets manquants : ' . implode(', ', array_slice($flat, 0, 12)) . '.'),
            ]);
        }
    }

    /** Etudiants de la session : saisie et import CSV. */
    public function students(string $boardId = ''): never
    {
        $user = \App\Core\App::requireUser();
        $board = Pedagogie::board((int) $boardId);
        if ($board === null) {
            Response::view('formateur/vide', ['layout' => null, 'message' => 'Cette session est introuvable.']);
        }
        $id = (int) $boardId;

        if (\App\Core\Request::method() === 'POST') {
            $action = (string) ($_POST['action'] ?? '');
            try {
                if ($action === 'add') {
                    $first = trim((string) ($_POST['first_name'] ?? ''));
                    $last = trim((string) ($_POST['last_name'] ?? ''));
                    $email = trim((string) ($_POST['email'] ?? ''));
                    if ($first === '' || $last === '') {
                        throw new \RuntimeException('Nom et prénom sont obligatoires.');
                    }
                    Database::insert('board_students', [
                        'board_id'     => $id,
                        'first_name'   => $first,
                        'last_name'    => $last,
                        'email'        => $email !== '' ? $email : null,
                        'access_token' => bin2hex(random_bytes(16)),
                        'active'       => 1,
                    ]);
                    Session::flash('success', 'Étudiant ajouté à la session.');
                } elseif ($action === 'import') {
                    $file = $_FILES['csv'] ?? null;
                    if (!is_array($file) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
                        throw new \RuntimeException('Aucun fichier CSV reçu.');
                    }
                    $handle = fopen((string) $file['tmp_name'], 'r');
                    if ($handle === false) {
                        throw new \RuntimeException('Fichier illisible.');
                    }
                    $added = 0;
                    $line = 0;
                    while (($row = fgetcsv($handle, 0, ';')) !== false) {
                        $line++;
                        if (count($row) === 1) {
                            $row = str_getcsv((string) $row[0], ',');
                        }
                        $row = array_map(static fn ($v): string => trim((string) $v), $row);
                        if ($line === 1 && preg_match('/pr[eé]nom|nom|email/i', implode(' ', $row))) {
                            continue;
                        }
                        if (count($row) < 2 || $row[0] === '' || $row[1] === '') {
                            continue;
                        }
                        Database::insert('board_students', [
                            'board_id'     => $id,
                            'first_name'   => $row[0],
                            'last_name'    => $row[1],
                            'email'        => ($row[2] ?? '') !== '' ? $row[2] : null,
                            'access_token' => bin2hex(random_bytes(16)),
                            'active'       => 1,
                        ]);
                        $added++;
                    }
                    fclose($handle);
                    Session::flash('success', $added . ' étudiant(s) importé(s) dans cette session.');
                } elseif ($action === 'toggle') {
                    Database::run('UPDATE board_students SET active = 1 - active WHERE id = :i AND board_id = :b', [
                        'i' => (int) ($_POST['id'] ?? 0), 'b' => $id,
                    ]);
                    Session::flash('success', 'État de l étudiant modifié.');
                } elseif ($action === 'delete') {
                    Database::run('DELETE FROM board_students WHERE id = :i AND board_id = :b', [
                        'i' => (int) ($_POST['id'] ?? 0), 'b' => $id,
                    ]);
                    Session::flash('success', 'Étudiant retiré de la session.');
                }
            } catch (\Throwable $e) {
                \App\Core\ErrorHandler::log($e);
                Session::flash('error', $e instanceof \RuntimeException ? $e->getMessage() : 'Action impossible : ' . $e->getMessage());
            }
            header('Location: ' . url('/formateur/' . $id . '/etudiants'));
            exit;
        }

        Response::view('formateur/students', [
            'layout'   => null,
            'board'    => $board,
            'students' => Pedagogie::students($id),
            'session'  => Pedagogie::session($id),
            'isAdmin'  => ($user['role'] ?? '') === 'admin',
            'version'  => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
            'flashes'  => Session::takeFlashes(),
        ]);
    }

    /** Detail d une carte : competence, commentaires, activites, cahier de texte. */
    public function card(string $boardId = '', string $cardId = '', string $tab = ''): never
    {
        \App\Core\App::requireUser();
        $boardIdI = (int) $boardId;
        $cardIdI = (int) $cardId;

        try {
            $board = Pedagogie::board($boardIdI);
            $detail = $board !== null ? Pedagogie::cardDetail($boardIdI, $cardIdI) : null;
            if ($board === null || $detail === null) {
                Response::view('formateur/vide', [
                    'layout'  => null,
                    'message' => 'Cette carte n existe pas ou n appartient pas a cette formation.',
                ]);
            }

            if (Request::method() === 'POST') {
                $this->cardAction($boardIdI, $cardIdI);
            }

            $user = \App\Core\App::requireUser();
            $role = (string) ($user['role'] ?? '');
            $isAdmin = $role === 'admin';
            $sessionTrainer = Pedagogie::isSessionTrainer($boardIdI, (int) ($user['id'] ?? 0));
            $canEdit = in_array($role, ['admin', 'cfc'], true) || ($role === 'professeur' && $sessionTrainer);

            $allowedTabs = ['criteres', 'savoir-faire', 'savoirs', 'commentaires', 'echanges', 'activites', 'cahier'];
            $tab = in_array($tab, $allowedTabs, true) ? $tab : 'criteres';

            $learners = $detail['learners'];
            $studentId = (int) ($_GET['etudiant'] ?? 0);
            if ($studentId <= 0 && $learners !== []) {
                $studentId = (int) $learners[0]['id'];
            }

            $comments = [];
            $activities = [];
            $notebook = [];
            try {
                $comments = Database::fetchAll(
                    'SELECT c.id, c.audience, c.body, c.created_at, c.user_id, c.student_id,
                            u.first_name, u.last_name, s.first_name AS student_first, s.last_name AS student_last
                     FROM board_card_comments c
                     LEFT JOIN board_users u ON u.id = c.user_id
                     LEFT JOIN board_students s ON s.id = c.student_id
                     WHERE c.card_id = :c AND c.audience = :a ORDER BY c.created_at DESC, c.id DESC',
                    ['c' => $cardIdI, 'a' => $tab === 'echanges' ? 'apprenant' : 'equipe']
                );
                $activities = Database::fetchAll(
                    'SELECT id, title, kind, activity_date, notes FROM board_card_activities
                     WHERE card_id = :c ORDER BY activity_date DESC, id DESC',
                    ['c' => $cardIdI]
                );
                $notebook = Database::fetchAll(
                    'SELECT n.id, n.session_date, n.title, n.body, n.file_name, n.file_path, n.trainer_id,
                            u.first_name, u.last_name
                     FROM board_notebook n LEFT JOIN board_users u ON u.id = n.trainer_id
                     WHERE n.board_id = :b AND (n.card_id = :c OR n.card_id IS NULL)
                     ORDER BY n.session_date DESC, n.id DESC',
                    ['b' => $boardIdI, 'c' => $cardIdI]
                );
            } catch (\Throwable $ignored) {
                // Tables non installées : on affiche la carte sans ces blocs.
            }

            $due = (string) ($detail['card']['due_date'] ?? '');

            Response::view('formateur/card', [
                'layout'      => null,
                'board'       => $board,
                'detail'      => $detail,
                'due'         => $due !== '' ? substr($due, 0, 10) : '',
                'tab'         => $tab,
                'learners'    => $learners,
                'studentId'   => $studentId,
                'comments'    => $comments,
                'teamCount'   => (int) Database::fetchColumn(
                    'SELECT COUNT(*) FROM board_card_comments WHERE card_id = :c AND audience = :a',
                    ['c' => $cardIdI, 'a' => 'equipe']
                ),
                'learnerCount' => (int) Database::fetchColumn(
                    'SELECT COUNT(*) FROM board_card_comments WHERE card_id = :c AND audience = :a',
                    ['c' => $cardIdI, 'a' => 'apprenant']
                ),
                'activities'  => $activities,
                'evenements'  => $evenements,
                'notebook'    => $notebook,
                'isAdmin'     => $isAdmin,
                'canCreate'   => in_array($role, ['admin', 'cfc'], true),
                'canEdit'     => $canEdit,
                'sessionTrainer' => $sessionTrainer,
                'isProfesseur' => $role === 'professeur',
                'sessionTrainers' => Pedagogie::sessionTrainers($boardIdI),
                'currentUser' => (int) ($user['id'] ?? 0),
                'flashes'     => Session::takeFlashes(),
                'version'     => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
            ]);
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
            Response::view('formateur/vide', [
                'layout'  => null,
                'message' => 'La carte ne peut pas etre chargee.'
                    . ' Détail technique : ' . substr(preg_replace('/[^\x20-\x7E]/', '?', (string) $e->getMessage()), 0, 240),
            ]);
        }
    }

    /** Enregistre une action de la carte (echeance, description, coche, commentaire, cahier). */
    private function cardAction(int $boardId, int $cardId): never
    {
        $this->verifyCsrf();
        $user = \App\Core\App::requireUser();
        $userId = (int) ($user['id'] ?? 0);
        $role = (string) ($user['role'] ?? '');
        $tab = (string) ($_POST['tab'] ?? 'competence');
        $student = (int) ($_POST['etudiant'] ?? 0);
        $back = '/formateur/' . $boardId . '/carte/' . $cardId
            . (in_array($tab, ['commentaires', 'echanges', 'activites', 'cahier'], true) ? '/' . $tab : '')
            . ($student > 0 ? '?etudiant=' . $student : '');

        try {
            if (!in_array($role, ['admin', 'cfc', 'professeur'], true)) {
                throw new \RuntimeException('Action réservée à l équipe pédagogique.');
            }
            if ($role === 'professeur' && !Pedagogie::isSessionTrainer($boardId, $userId)) {
                throw new \RuntimeException('Vous n êtes pas autorisé à intervenir sur cette session.');
            }
            $do = (string) ($_POST['do'] ?? '');

            switch ($do) {
                case 'check_all':
                    $kind = (string) ($_POST['kind'] ?? '');
                    $itemId = (int) ($_POST['item'] ?? 0);
                    $state = (string) ($_POST['state'] ?? '');
                    if ($itemId <= 0 || !in_array($kind, ['criterion', 'item'], true)) {
                        throw new \RuntimeException('Coche invalide.');
                    }
                    $learners = Pedagogie::learners($boardId);
                    if ($learners === []) {
                        throw new \RuntimeException('Aucun élève inscrit à cette session.');
                    }
                    $cardOf = $kind === 'criterion'
                        ? (int) Database::fetchColumn('SELECT card_id FROM board_card_criteria WHERE id = :i', ['i' => $itemId])
                        : (int) Database::fetchColumn('SELECT card_id FROM board_card_items WHERE id = :i', ['i' => $itemId]);
                    foreach ($learners as $learner) {
                        $memberId = (int) $learner['id'];
                        $oldState = '';
                        try {
                            $prev = $kind === 'criterion'
                                ? Database::fetch('SELECT state FROM board_card_criterion_checks WHERE criterion_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId])
                                : Database::fetch('SELECT state FROM board_card_item_checks WHERE card_item_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                            $oldState = $prev !== null ? (string) $prev['state'] : '';
                            if ($state === '') {
                                if ($kind === 'criterion') {
                                    Database::run('DELETE FROM board_card_criterion_checks WHERE criterion_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                                } else {
                                    Database::run('DELETE FROM board_card_item_checks WHERE card_item_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                                }
                            } elseif ($kind === 'criterion') {
                                Database::run(
                                    'INSERT INTO board_card_criterion_checks (criterion_id, member_id, state, checked_by, checked_at)
                                     VALUES (:i, :m, :s, :u, NOW())
                                     ON DUPLICATE KEY UPDATE state = VALUES(state), checked_by = VALUES(checked_by), checked_at = NOW()',
                                    ['i' => $itemId, 'm' => $memberId, 's' => $state, 'u' => $userId]
                                );
                            } else {
                                Database::run(
                                    'INSERT INTO board_card_item_checks (card_item_id, member_id, state, checked_by, checked_at)
                                     VALUES (:i, :m, :s, :u, NOW())
                                     ON DUPLICATE KEY UPDATE state = VALUES(state), checked_by = VALUES(checked_by), checked_at = NOW()',
                                    ['i' => $itemId, 'm' => $memberId, 's' => $state, 'u' => $userId]
                                );
                            }
                            Database::insert('board_check_history', [
                                'board_id'    => $boardId,
                                'card_id'     => $cardOf > 0 ? $cardOf : null,
                                'target_kind' => $kind,
                                'target_id'   => $itemId,
                                'member_id'   => $memberId,
                                'old_state'   => $oldState !== '' ? $oldState : null,
                                'new_state'   => $state !== '' ? $state : null,
                                'checked_by'  => $userId,
                            ]);
                        } catch (\Throwable $ignored) {
                            // Une ligne en échec ne bloque pas le groupe.
                        }
                    }
                    $this->flash('success', $state === ''
                        ? 'Contrôle remis à venir pour ' . count($learners) . ' élève(s).'
                        : 'État appliqué à ' . count($learners) . ' élève(s).');
                    break;

                case 'assign_trainer':
                    $target = (int) ($_POST['user_id'] ?? 0);
                    $cardRole = (string) ($_POST['role'] ?? 'intervenant');
                    $cardRole = $cardRole === 'responsable' ? 'responsable' : 'intervenant';
                    if (!in_array($role, ['admin', 'cfc'], true)) {
                        $target = $userId;
                    }
                    if ($target <= 0) {
                        throw new \RuntimeException('Formateur invalide.');
                    }
                    if (!Pedagogie::isSessionTrainer($boardId, $target)) {
                        throw new \RuntimeException('Ce formateur n est pas rattaché à cette session.');
                    }
                    Database::run(
                        'INSERT INTO board_card_trainers (card_id, user_id, role) VALUES (:c, :u, :r)
                         ON DUPLICATE KEY UPDATE role = VALUES(role)',
                        ['c' => $cardId, 'u' => $target, 'r' => $cardRole]
                    );
                    $this->flash('success', 'Compétence attribuée.');
                    break;

                case 'unassign_trainer':
                    $target = (int) ($_POST['user_id'] ?? 0);
                    if (!in_array($role, ['admin', 'cfc'], true)) {
                        $target = $userId;
                    }
                    Database::run(
                        'DELETE FROM board_card_trainers WHERE card_id = :c AND user_id = :u',
                        ['c' => $cardId, 'u' => $target]
                    );
                    $this->flash('success', 'Attribution retirée.');
                    break;

                case 'check':
                    $kind = (string) ($_POST['kind'] ?? '');
                    $itemId = (int) ($_POST['item'] ?? 0);
                    $memberId = (int) ($_POST['member'] ?? 0);
                    $state = (string) ($_POST['state'] ?? '');
                    if ($itemId <= 0 || $memberId <= 0 || !in_array($kind, ['criterion', 'item'], true)) {
                        throw new \RuntimeException('Coche invalide.');
                    }
                    if ($state === '') {
                        if ($kind === 'criterion') {
                            Database::run('DELETE FROM board_card_criterion_checks WHERE criterion_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                        } else {
                            Database::run('DELETE FROM board_card_item_checks WHERE card_item_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                        }
                        $this->flash('success', 'État remis à venir.');
                        break;
                    }
                    if (!in_array($state, ['acquis', 'en_cours', 'non_acquis'], true)) {
                        throw new \RuntimeException('État inconnu.');
                    }

                    $oldState = '';
                    $cardOf = 0;
                    try {
                        if ($kind === 'criterion') {
                            $prev = Database::fetch('SELECT state FROM board_card_criterion_checks WHERE criterion_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                            $cardOf = (int) Database::fetchColumn('SELECT card_id FROM board_card_criteria WHERE id = :i', ['i' => $itemId]);
                        } else {
                            $prev = Database::fetch('SELECT state FROM board_card_item_checks WHERE card_item_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                            $cardOf = (int) Database::fetchColumn('SELECT card_id FROM board_card_items WHERE id = :i', ['i' => $itemId]);
                        }
                        $oldState = $prev !== null ? (string) $prev['state'] : '';
                    } catch (\Throwable $ignored) {
                        $oldState = '';
                    }

                    if ($kind === 'criterion') {
                        Database::run(
                            'INSERT INTO board_card_criterion_checks (criterion_id, member_id, state, checked_by, checked_at)
                             VALUES (:i, :m, :s, :u, NOW())
                             ON DUPLICATE KEY UPDATE state = VALUES(state), checked_by = VALUES(checked_by), checked_at = NOW()',
                            ['i' => $itemId, 'm' => $memberId, 's' => $state, 'u' => $userId]
                        );
                    } else {
                        Database::run(
                            'INSERT INTO board_card_item_checks (card_item_id, member_id, state, checked_by, checked_at)
                             VALUES (:i, :m, :s, :u, NOW())
                             ON DUPLICATE KEY UPDATE state = VALUES(state), checked_by = VALUES(checked_by), checked_at = NOW()',
                            ['i' => $itemId, 'm' => $memberId, 's' => $state, 'u' => $userId]
                        );
                    }
                    try {
                        Database::insert('board_check_history', [
                            'board_id'    => $boardId,
                            'card_id'     => $cardOf > 0 ? $cardOf : null,
                            'target_kind' => $kind,
                            'target_id'   => $itemId,
                            'member_id'   => $memberId,
                            'old_state'   => $oldState !== '' ? $oldState : null,
                            'new_state'   => $state,
                            'checked_by'  => $userId,
                        ]);
                    } catch (\Throwable $ignored) {
                        // Journal non installé : la validation reste enregistrée.
                    }
                    $this->flash('success', 'État enregistré.');
                    break;

                case 'due':
                    $due = trim((string) ($_POST['due_date'] ?? ''));
                    if ($due !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
                        throw new \RuntimeException('Date d échéance invalide.');
                    }
                    Database::run(
                        'UPDATE board_cards SET due_date = :d WHERE id = :c AND board_id = :b',
                        ['d' => $due !== '' ? $due : null, 'c' => $cardId, 'b' => $boardId]
                    );
                    $this->flash('success', 'Échéance enregistrée.');
                    break;

                case 'description':
                    $description = trim((string) ($_POST['description'] ?? ''));
                    Database::run(
                        'UPDATE board_cards SET description = :d WHERE id = :c AND board_id = :b',
                        ['d' => $description, 'c' => $cardId, 'b' => $boardId]
                    );
                    $this->flash('success', 'Description enregistrée.');
                    break;

                case 'comment':
                    $body = trim((string) ($_POST['body'] ?? ''));
                    $audience = $tab === 'echanges' ? 'apprenant' : 'equipe';
                    if ($body === '') {
                        throw new \RuntimeException('Le message est vide.');
                    }
                    Database::insert('board_card_comments', [
                        'card_id'  => $cardId,
                        'user_id'  => $userId,
                        'audience' => $audience,
                        'body'     => mb_substr($body, 0, 4000),
                    ]);
                    $this->flash('success', 'Commentaire ajouté.');
                    break;

                case 'comment_delete':
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        throw new \RuntimeException('Commentaire invalide.');
                    }
                    if ($role !== 'admin') {
                        Database::run('DELETE FROM board_card_comments WHERE id = :i AND card_id = :c AND user_id = :u', ['i' => $id, 'c' => $cardId, 'u' => $userId]);
                    } else {
                        Database::run('DELETE FROM board_card_comments WHERE id = :i AND card_id = :c', ['i' => $id, 'c' => $cardId]);
                    }
                    $this->flash('success', 'Commentaire supprimé.');
                    break;

                case 'activity':
                    $title = trim((string) ($_POST['title'] ?? ''));
                    $date = trim((string) ($_POST['activity_date'] ?? ''));
                    if ($title === '') {
                        throw new \RuntimeException('Le titre de l activité est obligatoire.');
                    }
                    Database::insert('board_card_activities', [
                        'card_id'       => $cardId,
                        'title'         => mb_substr($title, 0, 180),
                        'kind'          => mb_substr(trim((string) ($_POST['kind'] ?? '')), 0, 40),
                        'activity_date' => $date !== '' ? $date : null,
                        'notes'         => trim((string) ($_POST['notes'] ?? '')),
                        'created_by'    => $userId,
                    ]);
                    $this->flash('success', 'Activité ajoutée.');
                    break;

                case 'activity_delete':
                    Database::run('DELETE FROM board_card_activities WHERE id = :i AND card_id = :c', ['i' => (int) ($_POST['id'] ?? 0), 'c' => $cardId]);
                    $this->flash('success', 'Activité supprimée.');
                    break;

                case 'notebook':
                    $title = trim((string) ($_POST['title'] ?? ''));
                    $date = trim((string) ($_POST['session_date'] ?? ''));
                    if ($title === '') {
                        throw new \RuntimeException('Le titre du cahier de texte est obligatoire.');
                    }
                    $fileName = null;
                    $filePath = null;
                    $upload = $_FILES['support'] ?? null;
                    if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $original = (string) ($upload['name'] ?? 'support');
                        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
                        if (!in_array($ext, ['pdf', 'doc', 'docx', 'odt', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip'], true)) {
                            throw new \RuntimeException('Format de support non accepté.');
                        }
                        if ((int) $upload['size'] > 20 * 1024 * 1024) {
                            throw new \RuntimeException('Support trop volumineux (20 Mo maximum).');
                        }
                        $dir = BASE_PATH . '/public/upload/cahier';
                        if (!is_dir($dir) && !@mkdir($dir, 0o775, true)) {
                            throw new \RuntimeException('Dossier de dépôt inutilisable.');
                        }
                        $stored = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                        if (!@move_uploaded_file((string) $upload['tmp_name'], $dir . '/' . $stored)) {
                            throw new \RuntimeException('Le support n a pas pu être enregistré.');
                        }
                        $fileName = mb_substr($original, 0, 180);
                        $filePath = 'upload/cahier/' . $stored;
                    }
                    Database::insert('board_notebook', [
                        'board_id'     => $boardId,
                        'card_id'      => $cardId,
                        'trainer_id'   => $userId,
                        'session_date' => $date !== '' ? $date : null,
                        'title'        => mb_substr($title, 0, 180),
                        'body'         => trim((string) ($_POST['body'] ?? '')),
                        'file_name'    => $fileName,
                        'file_path'    => $filePath,
                    ]);
                    $this->flash('success', 'Séance ajoutée au cahier de texte.');
                    break;

                case 'notebook_delete':
                    $id = (int) ($_POST['id'] ?? 0);
                    $row = Database::fetch('SELECT file_path FROM board_notebook WHERE id = :i AND board_id = :b', ['i' => $id, 'b' => $boardId]);
                    if ($row !== null && ($row['file_path'] ?? '') !== '') {
                        $path = BASE_PATH . '/public/' . ltrim((string) $row['file_path'], '/');
                        if (is_file($path)) {
                            @unlink($path);
                        }
                    }
                    Database::run('DELETE FROM board_notebook WHERE id = :i AND board_id = :b', ['i' => $id, 'b' => $boardId]);
                    $this->flash('success', 'Séance supprimée.');
                    break;

                default:
                    throw new \RuntimeException('Action inconnue.');
            }
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
            $this->flash('error', $e instanceof \RuntimeException ? $e->getMessage() : 'Action impossible : ' . $e->getMessage());
        }

        if (!empty($_POST['ajax'])) {
            $state = (string) ($_POST['state'] ?? '');
            if (!in_array($state, ['', 'en_cours', 'acquis', 'non_acquis'], true)) {
                $state = '';
            }
            $kind = (string) ($_POST['kind'] ?? '');
            $itemId = (int) ($_POST['item'] ?? 0);
            $count = 0;
            try {
                if ($kind === 'criterion' && $itemId > 0) {
                    $count = (int) Database::fetchColumn(
                        'SELECT COUNT(*) FROM board_card_criterion_checks WHERE criterion_id = :i AND state = :s',
                        ['i' => $itemId, 's' => 'acquis']
                    );
                } elseif ($kind === 'item' && $itemId > 0) {
                    $count = (int) Database::fetchColumn(
                        'SELECT COUNT(*) FROM board_card_item_checks WHERE card_item_id = :i AND state = :s',
                        ['i' => $itemId, 's' => 'acquis']
                    );
                }
            } catch (\Throwable $ignored) {
                $count = 0;
            }
            $order = ['', 'en_cours', 'acquis', 'non_acquis'];
            $pos = array_search($state, $order, true);
            $next = $order[(($pos === false ? 0 : (int) $pos) + 1) % 4];
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['ok' => true, 'state' => $state, 'next' => $next, 'count' => $count], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $this->redirect($back);
    }

    /** Volume de formation : total de la session et heures par competence. */
    public function volumes(string $boardId = ''): never
    {
        \App\Core\App::requireUser();
        $this->verifyCsrf();

        $id = (int) $boardId;
        if (Pedagogie::board($id) === null) {
            Response::view('formateur/vide', ['layout' => null, 'message' => 'Cette formation n existe pas.']);
        }

        $action = (string) ($_POST['action'] ?? 'total');

        if ($action === 'card') {
            $cardId = (int) ($_POST['card_id'] ?? 0);
            $hours = (float) str_replace(',', '.', (string) ($_POST['hours'] ?? '0'));
            if ($cardId > 0) {
                Pedagogie::setCardVolume($id, $cardId, $hours);
                $this->flash('success', 'Heures de la compétence enregistrées.');
            }
            $this->redirect('/formateur/' . $id);
        }

        $raw = trim((string) ($_POST['volume'] ?? ''));
        $total = $raw === '' ? null : (float) str_replace(',', '.', $raw);
        if ($total !== null && ($total < 0 || $total > 9999)) {
            $this->flash('error', 'Le volume doit être compris entre 0 et 9 999 heures.');
            $this->redirect('/formateur/' . $id);
        }

        Pedagogie::saveVolumes($id, $total, (string) ($_POST['mode'] ?? 'reac'), !empty($_POST['reset']));
        $this->flash('success', $total === null
            ? 'Volume de la session retiré : la proposition est de nouveau affichée.'
            : 'Volume de ' . rtrim(rtrim(number_format($total, 1, ',', ' '), '0'), ',') . ' h enregistré et réparti.');
        $this->redirect('/formateur/' . $id);
    }

    /** Etiquettes de la session : liste, creation et rattachement aux competences. */
    public function etiquettes(string $boardId = ''): never
    {
        \App\Core\App::requireUser();
        $id = (int) $boardId;
        $board = Pedagogie::board($id);
        if ($board === null) {
            Response::view('formateur/vide', ['layout' => null, 'message' => 'Cette formation n existe pas.']);
        }

        $user = \App\Core\App::requireUser();
        $canEdit = in_array((string) ($user['role'] ?? ''), ['admin', 'cfc'], true);

        if (\App\Core\Request::method() === 'POST') {
            $this->verifyCsrf();
            if (!$canEdit) {
                $this->flash('error', 'Seuls le CFC et l’administration gèrent les étiquettes.');
                $this->redirect('/formateur/' . $id . '/etiquettes');
            }
            try {
                $name = trim((string) ($_POST['name'] ?? ''));
                if ($name === '') {
                    throw new \RuntimeException('Le nom de l’étiquette est obligatoire.');
                }
                $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($_POST['color'] ?? '')) ? (string) $_POST['color'] : '#64748b';
                $labelId = (int) Database::fetchColumn('SELECT id FROM board_labels WHERE name = :n LIMIT 1', ['n' => $name]);
                if ($labelId <= 0) {
                    $labelId = Database::insert('board_labels', ['name' => mb_substr($name, 0, 60), 'color' => $color]);
                }
                foreach ((array) ($_POST['cards'] ?? []) as $cardId) {
                    Database::run(
                        'INSERT IGNORE INTO board_card_labels (card_id, label_id) VALUES (:c, :l)',
                        ['c' => (int) $cardId, 'l' => $labelId]
                    );
                }
                $this->flash('success', 'Étiquette enregistrée.');
            } catch (\Throwable $e) {
                $this->flash('error', $e->getMessage());
            }
            $this->redirect('/formateur/' . $id . '/etiquettes');
        }

        $labels = [];
        try {
            $labels = Database::fetchAll(
                'SELECT l.id, l.name, l.color, COUNT(cl.card_id) AS cards
                 FROM board_labels l
                 JOIN board_card_labels cl ON cl.label_id = l.id
                 JOIN board_cards c ON c.id = cl.card_id AND c.board_id = :b
                 GROUP BY l.id, l.name, l.color
                 ORDER BY l.name',
                ['b' => $id]
            );
        } catch (\Throwable $ignored) {
            $labels = [];
        }

        Response::view('formateur/etiquettes', [
            'layout'  => null,
            'board'   => $board,
            'cards'   => Database::fetchAll('SELECT id, title, competence_code FROM board_cards WHERE board_id = :b ORDER BY position, id', ['b' => $id]),
            'labels'  => $labels,
            'canEdit' => $canEdit,
            'isAdmin' => (string) ($user['role'] ?? '') === 'admin',
            'version' => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    /** Suivi de l activite : journal des validations, par eleve et par competence. */
    public function activite(string $boardId = ''): never
    {
        \App\Core\App::requireUser();
        $boardIdI = (int) $boardId;
        $board = Pedagogie::board($boardIdI);
        if ($board === null) {
            Response::view('formateur/vide', ['layout' => null, 'message' => 'Cette formation n existe pas.']);
        }

        $memberId = (int) ($_GET['etudiant'] ?? 0);
        $cardId = (int) ($_GET['carte'] ?? 0);

        Response::view('formateur/activite', [
            'layout'   => null,
            'board'    => $board,
            'session'  => Pedagogie::session($boardIdI),
            'learners' => Pedagogie::learners($boardIdI),
            'cards'    => Database::fetchAll('SELECT id, title, competence_code FROM board_cards WHERE board_id = :b ORDER BY position, id', ['b' => $boardIdI]),
            'memberId' => $memberId,
            'cardId'   => $cardId,
            'rows'     => Pedagogie::history($boardIdI, $memberId, $cardId),
            'version'  => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    /** Dossier auditeur : synthese et preuves imprimables pour la session. */
    public function dossier(string $boardId = ''): never
    {
        \App\Core\App::requireUser();
        $boardIdI = (int) $boardId;
        $user = \App\Core\App::requireUser();
        $role = (string) ($user['role'] ?? '');
        if (!in_array($role, ['admin', 'cfc', 'professeur'], true)) {
            throw new \App\Core\HttpException(403, 'Dossier reserve a l equipe pedagogique.');
        }

        $board = Pedagogie::board($boardIdI);
        if ($board === null) {
            Response::view('formateur/vide', ['layout' => null, 'message' => 'Cette formation n existe pas.']);
        }

        $session = Pedagogie::session($boardIdI);
        $learners = Pedagogie::learners($boardIdI);
        $critStates = Pedagogie::criterionStates($boardIdI);
        $itemStates = Pedagogie::itemStates($boardIdI);

        $cards = Database::fetchAll(
            'SELECT id, title, competence_code, bloc_code FROM board_cards WHERE board_id = :b ORDER BY position, id',
            ['b' => $boardIdI]
        );

        $rows = [];
        $totCriteria = 0;
        $totCriteriaDone = 0;
        $totItems = 0;
        $totItemsDone = 0;

        foreach ($cards as $card) {
            $cardId = (int) $card['id'];
            $criteria = Database::fetchAll('SELECT id FROM board_card_criteria WHERE card_id = :c', ['c' => $cardId]);
            $items = Database::fetchAll('SELECT id FROM board_card_items WHERE card_id = :c', ['c' => $cardId]);

            $acquis = 0;
            $consolidate = 0;
            $started = 0;
            $perStudent = [];
            foreach ($learners as $learner) {
                $memberId = (int) $learner['id'];
                $critOk = 0;
                $anyState = false;
                $bad = false;
                foreach ($criteria as $criterion) {
                    $state = (string) ($critStates[(int) $criterion['id']][$memberId] ?? '');
                    if ($state !== '') {
                        $anyState = true;
                    }
                    if ($state === 'acquis' || $state === 'satisfait') {
                        $critOk++;
                    }
                    if ($state === 'non_acquis' || $state === 'non_satisfait') {
                        $bad = true;
                    }
                }
                foreach ($items as $item) {
                    $state = (string) ($itemStates[(int) $item['id']][$memberId] ?? '');
                    if ($state !== '') {
                        $anyState = true;
                    }
                    if ($state === 'non_acquis' || $state === 'non_fait') {
                        $bad = true;
                    }
                }
                if ($bad) {
                    $consolidate++;
                    $perStudent[$memberId] = 'a_consolider';
                } elseif ($criteria !== [] && $critOk >= count($criteria)) {
                    $acquis++;
                    $perStudent[$memberId] = 'acquis';
                } elseif ($anyState) {
                    $started++;
                    $perStudent[$memberId] = 'en_cours';
                } else {
                    $perStudent[$memberId] = 'a_venir';
                }
            }

            $critCriteria = 0;
            foreach ($criteria as $criterion) {
                foreach ($learners as $learner) {
                    $state = (string) ($critStates[(int) $criterion['id']][(int) $learner['id']] ?? '');
                    if ($state === 'acquis' || $state === 'satisfait') {
                        $critCriteria++;
                    }
                }
            }
            $critItems = 0;
            foreach ($items as $item) {
                foreach ($learners as $learner) {
                    $state = (string) ($itemStates[(int) $item['id']][(int) $learner['id']] ?? '');
                    if ($state === 'acquis' || $state === 'fait') {
                        $critItems++;
                    }
                }
            }

            $totCriteria += count($criteria) * max(1, count($learners));
            $totCriteriaDone += $critCriteria;
            $totItems += count($items) * max(1, count($learners));
            $totItemsDone += $critItems;

            $card['learner_count'] = count($learners);
            $card['criteria_total'] = count($criteria);
            $card['items_total'] = count($items);
            $card['acquis'] = $acquis;
            $card['consolidate'] = $consolidate;
            $card['started'] = $started;
            $card['per_student'] = $perStudent;
            $rows[] = $card;
        }

        $learnerRows = [];
        foreach ($learners as $learner) {
            $memberId = (int) $learner['id'];
            $counts = ['acquis' => 0, 'en_cours' => 0, 'a_consolider' => 0, 'a_venir' => 0];
            foreach ($rows as $row) {
                $st = (string) ($row['per_student'][$memberId] ?? 'a_venir');
                $counts[$st] = ($counts[$st] ?? 0) + 1;
            }
            $learner['counts'] = $counts;
            $learnerRows[] = $learner;
        }

        $checks = [];
        $notebook = [];
        $teamComments = 0;
        $learnerComments = 0;
        try {
            $checks = Database::fetchAll(
                'SELECT ck.checked_at, ck.state, cr.label AS criterion, c.competence_code,
                        u.first_name AS trainer_first, u.last_name AS trainer_last,
                        s.first_name AS student_first, s.last_name AS student_last
                 FROM board_card_criterion_checks ck
                 JOIN board_card_criteria cr ON cr.id = ck.criterion_id
                 JOIN board_cards c ON c.id = cr.card_id
                 LEFT JOIN board_users u ON u.id = ck.checked_by
                 LEFT JOIN board_students s ON s.id = ck.member_id
                 WHERE c.board_id = :b ORDER BY ck.checked_at DESC LIMIT 120',
                ['b' => $boardIdI]
            );
            $notebook = Database::fetchAll(
                'SELECT n.session_date, n.title, n.file_name, c.competence_code,
                        u.first_name, u.last_name
                 FROM board_notebook n
                 LEFT JOIN board_users u ON u.id = n.trainer_id
                 LEFT JOIN board_cards c ON c.id = n.card_id
                 WHERE n.board_id = :b ORDER BY n.session_date DESC, n.id DESC',
                ['b' => $boardIdI]
            );
            $teamComments = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM board_card_comments cc JOIN board_cards c ON c.id = cc.card_id
                 WHERE c.board_id = :b AND cc.audience = 'equipe'", ['b' => $boardIdI]
            );
            $learnerComments = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM board_card_comments cc JOIN board_cards c ON c.id = cc.card_id
                 WHERE c.board_id = :b AND cc.audience = 'apprenant'", ['b' => $boardIdI]
            );
        } catch (\Throwable $ignored) {
            // Blocs non installés : le dossier reste produit avec ce qui existe.
        }

        Response::view('formateur/dossier', [
            'layout'        => null,
            'board'         => $board,
            'session'       => $session,
            'learners'      => $learners,
            'learnerRows'   => $learnerRows,
            'cards'         => $rows,
            'checks'        => $checks,
            'notebook'      => $notebook,
            'teamComments'  => $teamComments,
            'learnerComments' => $learnerComments,
            'critCoverage'  => $totCriteria > 0 ? (int) round(100 * $totCriteriaDone / $totCriteria) : 0,
            'itemCoverage'  => $totItems > 0 ? (int) round(100 * $totItemsDone / $totItems) : 0,
            'generatedAt'   => date('d/m/Y à H:i'),
            'version'       => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    public function show(string $boardId = ''): never
    {
        if ((int) Session::get('user_id', 0) <= 0) {
            Response::redirect('/login');
        }

        try {
            $id = $boardId !== '' ? (int) $boardId : (int) (Pedagogie::firstBoardId() ?? 0);
            $board = $id > 0 ? Pedagogie::board($id) : null;
            if ($board === null) {
                Response::view('formateur/vide', ['layout' => null]);
            }

            $members = Pedagogie::members($id);
            $kanban = Pedagogie::kanban($id);

            $user = \App\Core\App::requireUser();
            $peekId = (int) ($_GET['carte'] ?? 0);
            $peek = $peekId > 0 ? Pedagogie::cardDetail($id, $peekId) : null;

            // Affectation automatique : le formateur qui ouvre une competence sans porteur la prend.
            if ($peek !== null && ($user['role'] ?? '') === 'professeur' && Pedagogie::isSessionTrainer($id, (int) ($user['id'] ?? 0))) {
                if (($peek['trainers'] ?? []) === []) {
                    try {
                        Database::run(
                            'INSERT IGNORE INTO board_card_trainers (card_id, user_id, role) VALUES (:c, :u, :r)',
                            ['c' => $peekId, 'u' => (int) $user['id'], 'r' => 'intervenant']
                        );
                        $peek = Pedagogie::cardDetail($id, $peekId);
                    } catch (\Throwable $ignored) {
                        // Table absente : l affectation manuelle reste possible.
                    }
                }
            }

            Response::view('formateur/show', [
                'layout'  => null,
                'board'   => $board,
                'members' => $members,
                'volumes' => Pedagogie::volumes($id),
                'peek'    => $peek,
                'peekSessionTrainers' => $peek !== null ? Pedagogie::sessionTrainers($id) : [],
                'peekCanEdit' => in_array((string) ($user['role'] ?? ''), ['admin', 'cfc'], true)
                    || ((string) ($user['role'] ?? '') === 'professeur' && Pedagogie::isSessionTrainer($id, (int) ($user['id'] ?? 0))),
                'columns' => $kanban['columns'],
                'totals'  => $kanban['totals'],
                'isAdmin' => ($user['role'] ?? '') === 'admin',
                'canCreate' => in_array((string) ($user['role'] ?? ''), ['admin', 'cfc'], true),
                'version' => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
            ]);
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
            Response::view('formateur/vide', [
                'layout'  => null,
                'message' => 'Le tableau ne peut pas etre charge.'
                    . ' Détail technique : ' . substr(preg_replace("/[^\x20-\x7E\x{00C0}-\x{017F}]/u", "?", (string) $e->getMessage()), 0, 240),
            ]);
        }
    }

    private function block(string $key, string $title, array $rows, array $states, array $members, array $order): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $label = trim((string) $row['label']);
            $groupKey = (string) ($row['competence_code'] ?? '') . ' · ' . (string) ($row['card_title'] ?? '');
            $total = count($members);
            $counts = [];
            $detail = [];
            $cells = [];
            foreach ($members as $member) {
                $state = $states[(int) $row['id']][(int) $member['id']] ?? null;
                $cells[(int) $member['id']] = $state;
                if ($state === null) {
                    continue;
                }
                $counts[$state] = ($counts[$state] ?? 0) + 1;
                $detail[] = [
                    'name'  => trim((string) $member['first_name'] . ' ' . (string) $member['last_name']),
                    'state' => $state,
                ];
            }
            $majority = $this->majority($counts, $order);
            $groups[$groupKey][] = [
                'label'    => $label,
                'counts'   => $counts,
                'total'    => $total,
                'majority' => $majority,
                'reach'    => $counts[$majority ?? ''] ?? 0,
                'detail'   => $detail,
                'cells'    => $cells,
            ];
        }

        $evaluated = 0;
        $closed = 0;
        foreach ($groups as $group) {
            foreach ($group as $line) {
                if ($line['majority'] !== null) {
                    $evaluated++;
                    if (in_array($line['majority'], ['satisfait', 'fait'], true)) {
                        $closed++;
                    }
                }
            }
        }

        return [
            'key'       => $key,
            'title'     => $title,
            'groups'    => $groups,
            'lines'     => $evaluated,
            'closed'    => $closed,
        ];
    }

    private function majority(array $counts, array $order): ?string
    {
        if ($counts === []) {
            return null;
        }
        $best = null;
        $bestCount = -1;
        $bestSeverity = -1;
        foreach ($order as $state) {
            $count = $counts[$state] ?? 0;
            $severity = self::SEVERITY[$state] ?? 0;
            if ($count > $bestCount || ($count === $bestCount && $severity < $bestSeverity)) {
                $best = $state;
                $bestCount = $count;
                $bestSeverity = $severity;
            }
        }
        return $best;
    }
}            $evenements = [];
            try {
                $critLabels = [];
                foreach ((array) Database::fetchAll('SELECT id, label FROM board_card_criteria WHERE card_id = :c', ['c' => $cardIdI]) as $row) {
                    $critLabels[(int) $row['id']] = (string) $row['label'];
                }
                $itemLabels = [];
                foreach ((array) Database::fetchAll('SELECT id, label FROM board_card_items WHERE card_id = :c', ['c' => $cardIdI]) as $row) {
                    $itemLabels[(int) $row['id']] = (string) $row['label'];
                }
                $labels = ['acquis' => 'Acquis', 'en_cours' => 'En cours', 'non_acquis' => 'Non acquis', '' => 'Remis à zéro'];
                $hist = Database::fetchAll(
                    'SELECT h.id, h.target_kind, h.target_id, h.new_state, h.created_at, h.member_id, h.checked_by,
                            u.first_name, u.last_name, s.first_name AS student_first, s.last_name AS student_last
                     FROM board_check_history h
                     LEFT JOIN board_users u ON u.id = h.checked_by
                     LEFT JOIN board_students s ON s.id = h.member_id
                     WHERE h.card_id = :c ORDER BY h.created_at DESC, h.id DESC LIMIT 40',
                    ['c' => $cardIdI]
                );
                foreach ($hist as $h) {
                    $etat = (string) ($h['new_state'] ?? '');
                    $targetId = (int) ($h['target_id'] ?? 0);
                    $libelle = ($h['target_kind'] ?? '') === 'criterion'
                        ? ($critLabels[$targetId] ?? 'Critère')
                        : ($itemLabels[$targetId] ?? 'Savoir-faire ou savoir');
                    $evenements[] = [
                        'type'   => 'check',
                        'date'   => (string) ($h['created_at'] ?? ''),
                        'titre'  => $libelle,
                        'detail' => ($labels[$etat] ?? $etat)
                            . ' · ' . trim((string) ($h['student_first'] ?? '') . ' ' . (string) ($h['student_last'] ?? '')),
                        'auteur' => trim((string) ($h['first_name'] ?? '') . ' ' . (string) ($h['last_name'] ?? '')),
                    ];
                }
            } catch (\Throwable $ignored) {
                // Historique non installé.
            }
            foreach ($notebook as $n) {
                $evenements[] = [
                    'type'   => 'cahier',
                    'date'   => (string) ($n['session_date'] ?? ''),
                    'titre'  => (string) ($n['title'] ?? 'Séance'),
                    'detail' => 'Nouvelle séance au cahier de texte',
                    'auteur' => trim((string) ($n['first_name'] ?? '') . ' ' . (string) ($n['last_name'] ?? '')),
                ];
            }
            foreach ($comments as $cm) {
                $evenements[] = [
                    'type'   => 'commentaire',
                    'date'   => (string) ($cm['created_at'] ?? ''),
                    'titre'  => mb_substr(trim((string) ($cm['body'] ?? '')), 0, 90),
                    'detail' => ($cm['audience'] ?? '') === 'apprenant' ? 'Message à l’élève' : 'Note interne',
                    'auteur' => trim((string) ($cm['first_name'] ?? '') . ' ' . (string) ($cm['last_name'] ?? '')),
                ];
            }
            foreach ($activities as $ac) {
                $evenements[] = [
                    'type'   => 'activite',
                    'date'   => (string) ($ac['activity_date'] ?? ''),
                    'titre'  => (string) ($ac['title'] ?? 'Activité'),
                    'detail' => 'Activité pédagogique',
                    'auteur' => '',
                ];
            }
            usort($evenements, static function (array $a, array $b): int {
                return strcmp((string) $b['date'], (string) $a['date']);
            });
            $evenements = array_slice($evenements, 0, 30);

            $due = (string) ($detail['card']['due_date'] ?? '');

            Response::view('formateur/card', [
                'layout'      => null,
                'board'       => $board,
                'detail'      => $detail,
                'due'         => $due !== '' ? substr($due, 0, 10) : '',
                'tab'         => $tab,
                'learners'    => $learners,
                'studentId'   => $studentId,
                'comments'    => $comments,
                'teamCount'   => (int) Database::fetchColumn(
                    'SELECT COUNT(*) FROM board_card_comments WHERE card_id = :c AND audience = :a',
                    ['c' => $cardIdI, 'a' => 'equipe']
                ),
                'learnerCount' => (int) Database::fetchColumn(
                    'SELECT COUNT(*) FROM board_card_comments WHERE card_id = :c AND audience = :a',
                    ['c' => $cardIdI, 'a' => 'apprenant']
                ),
                'activities'  => $activities,
                'notebook'    => $notebook,
                'isAdmin'     => $isAdmin,
                'canCreate'   => in_array($role, ['admin', 'cfc'], true),
                'canEdit'     => $canEdit,
                'sessionTrainer' => $sessionTrainer,
                'isProfesseur' => $role === 'professeur',
                'sessionTrainers' => Pedagogie::sessionTrainers($boardIdI),
                'currentUser' => (int) ($user['id'] ?? 0),
                'flashes'     => Session::takeFlashes(),
                'version'     => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
            ]);
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
            Response::view('formateur/vide', [
                'layout'  => null,
                'message' => 'La carte ne peut pas etre chargee.'
                    . ' Détail technique : ' . substr(preg_replace('/[^\x20-\x7E]/', '?', (string) $e->getMessage()), 0, 240),
            ]);
        }
    }

    /** Enregistre une action de la carte (echeance, description, coche, commentaire, cahier). */
    private function cardAction(int $boardId, int $cardId): never
    {
        $this->verifyCsrf();
        $user = \App\Core\App::requireUser();
        $userId = (int) ($user['id'] ?? 0);
        $role = (string) ($user['role'] ?? '');
        $tab = (string) ($_POST['tab'] ?? 'competence');
        $student = (int) ($_POST['etudiant'] ?? 0);
        $back = '/formateur/' . $boardId . '/carte/' . $cardId
            . (in_array($tab, ['commentaires', 'echanges', 'activites', 'cahier'], true) ? '/' . $tab : '')
            . ($student > 0 ? '?etudiant=' . $student : '');

        try {
            if (!in_array($role, ['admin', 'cfc', 'professeur'], true)) {
                throw new \RuntimeException('Action réservée à l équipe pédagogique.');
            }
            if ($role === 'professeur' && !Pedagogie::isSessionTrainer($boardId, $userId)) {
                throw new \RuntimeException('Vous n êtes pas autorisé à intervenir sur cette session.');
            }
            $do = (string) ($_POST['do'] ?? '');

            switch ($do) {
                case 'check_all':
                    $kind = (string) ($_POST['kind'] ?? '');
                    $itemId = (int) ($_POST['item'] ?? 0);
                    $state = (string) ($_POST['state'] ?? '');
                    if ($itemId <= 0 || !in_array($kind, ['criterion', 'item'], true)) {
                        throw new \RuntimeException('Coche invalide.');
                    }
                    $learners = Pedagogie::learners($boardId);
                    if ($learners === []) {
                        throw new \RuntimeException('Aucun élève inscrit à cette session.');
                    }
                    $cardOf = $kind === 'criterion'
                        ? (int) Database::fetchColumn('SELECT card_id FROM board_card_criteria WHERE id = :i', ['i' => $itemId])
                        : (int) Database::fetchColumn('SELECT card_id FROM board_card_items WHERE id = :i', ['i' => $itemId]);
                    foreach ($learners as $learner) {
                        $memberId = (int) $learner['id'];
                        $oldState = '';
                        try {
                            $prev = $kind === 'criterion'
                                ? Database::fetch('SELECT state FROM board_card_criterion_checks WHERE criterion_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId])
                                : Database::fetch('SELECT state FROM board_card_item_checks WHERE card_item_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                            $oldState = $prev !== null ? (string) $prev['state'] : '';
                            if ($state === '') {
                                if ($kind === 'criterion') {
                                    Database::run('DELETE FROM board_card_criterion_checks WHERE criterion_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                                } else {
                                    Database::run('DELETE FROM board_card_item_checks WHERE card_item_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                                }
                            } elseif ($kind === 'criterion') {
                                Database::run(
                                    'INSERT INTO board_card_criterion_checks (criterion_id, member_id, state, checked_by, checked_at)
                                     VALUES (:i, :m, :s, :u, NOW())
                                     ON DUPLICATE KEY UPDATE state = VALUES(state), checked_by = VALUES(checked_by), checked_at = NOW()',
                                    ['i' => $itemId, 'm' => $memberId, 's' => $state, 'u' => $userId]
                                );
                            } else {
                                Database::run(
                                    'INSERT INTO board_card_item_checks (card_item_id, member_id, state, checked_by, checked_at)
                                     VALUES (:i, :m, :s, :u, NOW())
                                     ON DUPLICATE KEY UPDATE state = VALUES(state), checked_by = VALUES(checked_by), checked_at = NOW()',
                                    ['i' => $itemId, 'm' => $memberId, 's' => $state, 'u' => $userId]
                                );
                            }
                            Database::insert('board_check_history', [
                                'board_id'    => $boardId,
                                'card_id'     => $cardOf > 0 ? $cardOf : null,
                                'target_kind' => $kind,
                                'target_id'   => $itemId,
                                'member_id'   => $memberId,
                                'old_state'   => $oldState !== '' ? $oldState : null,
                                'new_state'   => $state !== '' ? $state : null,
                                'checked_by'  => $userId,
                            ]);
                        } catch (\Throwable $ignored) {
                            // Une ligne en échec ne bloque pas le groupe.
                        }
                    }
                    $this->flash('success', $state === ''
                        ? 'Contrôle remis à venir pour ' . count($learners) . ' élève(s).'
                        : 'État appliqué à ' . count($learners) . ' élève(s).');
                    break;

                case 'assign_trainer':
                    $target = (int) ($_POST['user_id'] ?? 0);
                    $cardRole = (string) ($_POST['role'] ?? 'intervenant');
                    $cardRole = $cardRole === 'responsable' ? 'responsable' : 'intervenant';
                    if (!in_array($role, ['admin', 'cfc'], true)) {
                        $target = $userId;
                    }
                    if ($target <= 0) {
                        throw new \RuntimeException('Formateur invalide.');
                    }
                    if (!Pedagogie::isSessionTrainer($boardId, $target)) {
                        throw new \RuntimeException('Ce formateur n est pas rattaché à cette session.');
                    }
                    Database::run(
                        'INSERT INTO board_card_trainers (card_id, user_id, role) VALUES (:c, :u, :r)
                         ON DUPLICATE KEY UPDATE role = VALUES(role)',
                        ['c' => $cardId, 'u' => $target, 'r' => $cardRole]
                    );
                    $this->flash('success', 'Compétence attribuée.');
                    break;

                case 'unassign_trainer':
                    $target = (int) ($_POST['user_id'] ?? 0);
                    if (!in_array($role, ['admin', 'cfc'], true)) {
                        $target = $userId;
                    }
                    Database::run(
                        'DELETE FROM board_card_trainers WHERE card_id = :c AND user_id = :u',
                        ['c' => $cardId, 'u' => $target]
                    );
                    $this->flash('success', 'Attribution retirée.');
                    break;

                case 'check':
                    $kind = (string) ($_POST['kind'] ?? '');
                    $itemId = (int) ($_POST['item'] ?? 0);
                    $memberId = (int) ($_POST['member'] ?? 0);
                    $state = (string) ($_POST['state'] ?? '');
                    if ($itemId <= 0 || $memberId <= 0 || !in_array($kind, ['criterion', 'item'], true)) {
                        throw new \RuntimeException('Coche invalide.');
                    }
                    if ($state === '') {
                        if ($kind === 'criterion') {
                            Database::run('DELETE FROM board_card_criterion_checks WHERE criterion_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                        } else {
                            Database::run('DELETE FROM board_card_item_checks WHERE card_item_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                        }
                        $this->flash('success', 'État remis à venir.');
                        break;
                    }
                    if (!in_array($state, ['acquis', 'en_cours', 'non_acquis'], true)) {
                        throw new \RuntimeException('État inconnu.');
                    }

                    $oldState = '';
                    $cardOf = 0;
                    try {
                        if ($kind === 'criterion') {
                            $prev = Database::fetch('SELECT state FROM board_card_criterion_checks WHERE criterion_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                            $cardOf = (int) Database::fetchColumn('SELECT card_id FROM board_card_criteria WHERE id = :i', ['i' => $itemId]);
                        } else {
                            $prev = Database::fetch('SELECT state FROM board_card_item_checks WHERE card_item_id = :i AND member_id = :m', ['i' => $itemId, 'm' => $memberId]);
                            $cardOf = (int) Database::fetchColumn('SELECT card_id FROM board_card_items WHERE id = :i', ['i' => $itemId]);
                        }
                        $oldState = $prev !== null ? (string) $prev['state'] : '';
                    } catch (\Throwable $ignored) {
                        $oldState = '';
                    }

                    if ($kind === 'criterion') {
                        Database::run(
                            'INSERT INTO board_card_criterion_checks (criterion_id, member_id, state, checked_by, checked_at)
                             VALUES (:i, :m, :s, :u, NOW())
                             ON DUPLICATE KEY UPDATE state = VALUES(state), checked_by = VALUES(checked_by), checked_at = NOW()',
                            ['i' => $itemId, 'm' => $memberId, 's' => $state, 'u' => $userId]
                        );
                    } else {
                        Database::run(
                            'INSERT INTO board_card_item_checks (card_item_id, member_id, state, checked_by, checked_at)
                             VALUES (:i, :m, :s, :u, NOW())
                             ON DUPLICATE KEY UPDATE state = VALUES(state), checked_by = VALUES(checked_by), checked_at = NOW()',
                            ['i' => $itemId, 'm' => $memberId, 's' => $state, 'u' => $userId]
                        );
                    }
                    try {
                        Database::insert('board_check_history', [
                            'board_id'    => $boardId,
                            'card_id'     => $cardOf > 0 ? $cardOf : null,
                            'target_kind' => $kind,
                            'target_id'   => $itemId,
                            'member_id'   => $memberId,
                            'old_state'   => $oldState !== '' ? $oldState : null,
                            'new_state'   => $state,
                            'checked_by'  => $userId,
                        ]);
                    } catch (\Throwable $ignored) {
                        // Journal non installé : la validation reste enregistrée.
                    }
                    $this->flash('success', 'État enregistré.');
                    break;

                case 'due':
                    $due = trim((string) ($_POST['due_date'] ?? ''));
                    if ($due !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
                        throw new \RuntimeException('Date d échéance invalide.');
                    }
                    Database::run(
                        'UPDATE board_cards SET due_date = :d WHERE id = :c AND board_id = :b',
                        ['d' => $due !== '' ? $due : null, 'c' => $cardId, 'b' => $boardId]
                    );
                    $this->flash('success', 'Échéance enregistrée.');
                    break;

                case 'description':
                    $description = trim((string) ($_POST['description'] ?? ''));
                    Database::run(
                        'UPDATE board_cards SET description = :d WHERE id = :c AND board_id = :b',
                        ['d' => $description, 'c' => $cardId, 'b' => $boardId]
                    );
                    $this->flash('success', 'Description enregistrée.');
                    break;

                case 'comment':
                    $body = trim((string) ($_POST['body'] ?? ''));
                    $audience = $tab === 'echanges' ? 'apprenant' : 'equipe';
                    if ($body === '') {
                        throw new \RuntimeException('Le message est vide.');
                    }
                    Database::insert('board_card_comments', [
                        'card_id'  => $cardId,
                        'user_id'  => $userId,
                        'audience' => $audience,
                        'body'     => mb_substr($body, 0, 4000),
                    ]);
                    $this->flash('success', 'Commentaire ajouté.');
                    break;

                case 'comment_delete':
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        throw new \RuntimeException('Commentaire invalide.');
                    }
                    if ($role !== 'admin') {
                        Database::run('DELETE FROM board_card_comments WHERE id = :i AND card_id = :c AND user_id = :u', ['i' => $id, 'c' => $cardId, 'u' => $userId]);
                    } else {
                        Database::run('DELETE FROM board_card_comments WHERE id = :i AND card_id = :c', ['i' => $id, 'c' => $cardId]);
                    }
                    $this->flash('success', 'Commentaire supprimé.');
                    break;

                case 'activity':
                    $title = trim((string) ($_POST['title'] ?? ''));
                    $date = trim((string) ($_POST['activity_date'] ?? ''));
                    if ($title === '') {
                        throw new \RuntimeException('Le titre de l activité est obligatoire.');
                    }
                    Database::insert('board_card_activities', [
                        'card_id'       => $cardId,
                        'title'         => mb_substr($title, 0, 180),
                        'kind'          => mb_substr(trim((string) ($_POST['kind'] ?? '')), 0, 40),
                        'activity_date' => $date !== '' ? $date : null,
                        'notes'         => trim((string) ($_POST['notes'] ?? '')),
                        'created_by'    => $userId,
                    ]);
                    $this->flash('success', 'Activité ajoutée.');
                    break;

                case 'activity_delete':
                    Database::run('DELETE FROM board_card_activities WHERE id = :i AND card_id = :c', ['i' => (int) ($_POST['id'] ?? 0), 'c' => $cardId]);
                    $this->flash('success', 'Activité supprimée.');
                    break;

                case 'notebook':
                    $title = trim((string) ($_POST['title'] ?? ''));
                    $date = trim((string) ($_POST['session_date'] ?? ''));
                    if ($title === '') {
                        throw new \RuntimeException('Le titre du cahier de texte est obligatoire.');
                    }
                    $fileName = null;
                    $filePath = null;
                    $upload = $_FILES['support'] ?? null;
                    if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $original = (string) ($upload['name'] ?? 'support');
                        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
                        if (!in_array($ext, ['pdf', 'doc', 'docx', 'odt', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip'], true)) {
                            throw new \RuntimeException('Format de support non accepté.');
                        }
                        if ((int) $upload['size'] > 20 * 1024 * 1024) {
                            throw new \RuntimeException('Support trop volumineux (20 Mo maximum).');
                        }
                        $dir = BASE_PATH . '/public/upload/cahier';
                        if (!is_dir($dir) && !@mkdir($dir, 0o775, true)) {
                            throw new \RuntimeException('Dossier de dépôt inutilisable.');
                        }
                        $stored = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                        if (!@move_uploaded_file((string) $upload['tmp_name'], $dir . '/' . $stored)) {
                            throw new \RuntimeException('Le support n a pas pu être enregistré.');
                        }
                        $fileName = mb_substr($original, 0, 180);
                        $filePath = 'upload/cahier/' . $stored;
                    }
                    Database::insert('board_notebook', [
                        'board_id'     => $boardId,
                        'card_id'      => $cardId,
                        'trainer_id'   => $userId,
                        'session_date' => $date !== '' ? $date : null,
                        'title'        => mb_substr($title, 0, 180),
                        'body'         => trim((string) ($_POST['body'] ?? '')),
                        'file_name'    => $fileName,
                        'file_path'    => $filePath,
                    ]);
                    $this->flash('success', 'Séance ajoutée au cahier de texte.');
                    break;

                case 'notebook_delete':
                    $id = (int) ($_POST['id'] ?? 0);
                    $row = Database::fetch('SELECT file_path FROM board_notebook WHERE id = :i AND board_id = :b', ['i' => $id, 'b' => $boardId]);
                    if ($row !== null && ($row['file_path'] ?? '') !== '') {
                        $path = BASE_PATH . '/public/' . ltrim((string) $row['file_path'], '/');
                        if (is_file($path)) {
                            @unlink($path);
                        }
                    }
                    Database::run('DELETE FROM board_notebook WHERE id = :i AND board_id = :b', ['i' => $id, 'b' => $boardId]);
                    $this->flash('success', 'Séance supprimée.');
                    break;

                default:
                    throw new \RuntimeException('Action inconnue.');
            }
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
            $this->flash('error', $e instanceof \RuntimeException ? $e->getMessage() : 'Action impossible : ' . $e->getMessage());
        }

        if (!empty($_POST['ajax'])) {
            $state = (string) ($_POST['state'] ?? '');
            if (!in_array($state, ['', 'en_cours', 'acquis', 'non_acquis'], true)) {
                $state = '';
            }
            $kind = (string) ($_POST['kind'] ?? '');
            $itemId = (int) ($_POST['item'] ?? 0);
            $count = 0;
            try {
                if ($kind === 'criterion' && $itemId > 0) {
                    $count = (int) Database::fetchColumn(
                        'SELECT COUNT(*) FROM board_card_criterion_checks WHERE criterion_id = :i AND state = :s',
                        ['i' => $itemId, 's' => 'acquis']
                    );
                } elseif ($kind === 'item' && $itemId > 0) {
                    $count = (int) Database::fetchColumn(
                        'SELECT COUNT(*) FROM board_card_item_checks WHERE card_item_id = :i AND state = :s',
                        ['i' => $itemId, 's' => 'acquis']
                    );
                }
            } catch (\Throwable $ignored) {
                $count = 0;
            }
            $order = ['', 'en_cours', 'acquis', 'non_acquis'];
            $pos = array_search($state, $order, true);
            $next = $order[(($pos === false ? 0 : (int) $pos) + 1) % 4];
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['ok' => true, 'state' => $state, 'next' => $next, 'count' => $count], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $this->redirect($back);
    }

    /** Volume de formation : total de la session et heures par competence. */
    public function volumes(string $boardId = ''): never
    {
        \App\Core\App::requireUser();
        $this->verifyCsrf();

        $id = (int) $boardId;
        if (Pedagogie::board($id) === null) {
            Response::view('formateur/vide', ['layout' => null, 'message' => 'Cette formation n existe pas.']);
        }

        $action = (string) ($_POST['action'] ?? 'total');

        if ($action === 'card') {
            $cardId = (int) ($_POST['card_id'] ?? 0);
            $hours = (float) str_replace(',', '.', (string) ($_POST['hours'] ?? '0'));
            if ($cardId > 0) {
                Pedagogie::setCardVolume($id, $cardId, $hours);
                $this->flash('success', 'Heures de la compétence enregistrées.');
            }
            $this->redirect('/formateur/' . $id);
        }

        $raw = trim((string) ($_POST['volume'] ?? ''));
        $total = $raw === '' ? null : (float) str_replace(',', '.', $raw);
        if ($total !== null && ($total < 0 || $total > 9999)) {
            $this->flash('error', 'Le volume doit être compris entre 0 et 9 999 heures.');
            $this->redirect('/formateur/' . $id);
        }

        Pedagogie::saveVolumes($id, $total, (string) ($_POST['mode'] ?? 'reac'), !empty($_POST['reset']));
        $this->flash('success', $total === null
            ? 'Volume de la session retiré : la proposition est de nouveau affichée.'
            : 'Volume de ' . rtrim(rtrim(number_format($total, 1, ',', ' '), '0'), ',') . ' h enregistré et réparti.');
        $this->redirect('/formateur/' . $id);
    }

    /** Etiquettes de la session : liste, creation et rattachement aux competences. */
    public function etiquettes(string $boardId = ''): never
    {
        \App\Core\App::requireUser();
        $id = (int) $boardId;
        $board = Pedagogie::board($id);
        if ($board === null) {
            Response::view('formateur/vide', ['layout' => null, 'message' => 'Cette formation n existe pas.']);
        }

        $user = \App\Core\App::requireUser();
        $canEdit = in_array((string) ($user['role'] ?? ''), ['admin', 'cfc'], true);

        if (\App\Core\Request::method() === 'POST') {
            $this->verifyCsrf();
            if (!$canEdit) {
                $this->flash('error', 'Seuls le CFC et l’administration gèrent les étiquettes.');
                $this->redirect('/formateur/' . $id . '/etiquettes');
            }
            try {
                $name = trim((string) ($_POST['name'] ?? ''));
                if ($name === '') {
                    throw new \RuntimeException('Le nom de l’étiquette est obligatoire.');
                }
                $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($_POST['color'] ?? '')) ? (string) $_POST['color'] : '#64748b';
                $labelId = (int) Database::fetchColumn('SELECT id FROM board_labels WHERE name = :n LIMIT 1', ['n' => $name]);
                if ($labelId <= 0) {
                    $labelId = Database::insert('board_labels', ['name' => mb_substr($name, 0, 60), 'color' => $color]);
                }
                foreach ((array) ($_POST['cards'] ?? []) as $cardId) {
                    Database::run(
                        'INSERT IGNORE INTO board_card_labels (card_id, label_id) VALUES (:c, :l)',
                        ['c' => (int) $cardId, 'l' => $labelId]
                    );
                }
                $this->flash('success', 'Étiquette enregistrée.');
            } catch (\Throwable $e) {
                $this->flash('error', $e->getMessage());
            }
            $this->redirect('/formateur/' . $id . '/etiquettes');
        }

        $labels = [];
        try {
            $labels = Database::fetchAll(
                'SELECT l.id, l.name, l.color, COUNT(cl.card_id) AS cards
                 FROM board_labels l
                 JOIN board_card_labels cl ON cl.label_id = l.id
                 JOIN board_cards c ON c.id = cl.card_id AND c.board_id = :b
                 GROUP BY l.id, l.name, l.color
                 ORDER BY l.name',
                ['b' => $id]
            );
        } catch (\Throwable $ignored) {
            $labels = [];
        }

        Response::view('formateur/etiquettes', [
            'layout'  => null,
            'board'   => $board,
            'cards'   => Database::fetchAll('SELECT id, title, competence_code FROM board_cards WHERE board_id = :b ORDER BY position, id', ['b' => $id]),
            'labels'  => $labels,
            'canEdit' => $canEdit,
            'isAdmin' => (string) ($user['role'] ?? '') === 'admin',
            'version' => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    /** Suivi de l activite : journal des validations, par eleve et par competence. */
    public function activite(string $boardId = ''): never
    {
        \App\Core\App::requireUser();
        $boardIdI = (int) $boardId;
        $board = Pedagogie::board($boardIdI);
        if ($board === null) {
            Response::view('formateur/vide', ['layout' => null, 'message' => 'Cette formation n existe pas.']);
        }

        $memberId = (int) ($_GET['etudiant'] ?? 0);
        $cardId = (int) ($_GET['carte'] ?? 0);

        Response::view('formateur/activite', [
            'layout'   => null,
            'board'    => $board,
            'session'  => Pedagogie::session($boardIdI),
            'learners' => Pedagogie::learners($boardIdI),
            'cards'    => Database::fetchAll('SELECT id, title, competence_code FROM board_cards WHERE board_id = :b ORDER BY position, id', ['b' => $boardIdI]),
            'memberId' => $memberId,
            'cardId'   => $cardId,
            'rows'     => Pedagogie::history($boardIdI, $memberId, $cardId),
            'version'  => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    /** Dossier auditeur : synthese et preuves imprimables pour la session. */
    public function dossier(string $boardId = ''): never
    {
        \App\Core\App::requireUser();
        $boardIdI = (int) $boardId;
        $user = \App\Core\App::requireUser();
        $role = (string) ($user['role'] ?? '');
        if (!in_array($role, ['admin', 'cfc', 'professeur'], true)) {
            throw new \App\Core\HttpException(403, 'Dossier reserve a l equipe pedagogique.');
        }

        $board = Pedagogie::board($boardIdI);
        if ($board === null) {
            Response::view('formateur/vide', ['layout' => null, 'message' => 'Cette formation n existe pas.']);
        }

        $session = Pedagogie::session($boardIdI);
        $learners = Pedagogie::learners($boardIdI);
        $critStates = Pedagogie::criterionStates($boardIdI);
        $itemStates = Pedagogie::itemStates($boardIdI);

        $cards = Database::fetchAll(
            'SELECT id, title, competence_code, bloc_code FROM board_cards WHERE board_id = :b ORDER BY position, id',
            ['b' => $boardIdI]
        );

        $rows = [];
        $totCriteria = 0;
        $totCriteriaDone = 0;
        $totItems = 0;
        $totItemsDone = 0;

        foreach ($cards as $card) {
            $cardId = (int) $card['id'];
            $criteria = Database::fetchAll('SELECT id FROM board_card_criteria WHERE card_id = :c', ['c' => $cardId]);
            $items = Database::fetchAll('SELECT id FROM board_card_items WHERE card_id = :c', ['c' => $cardId]);

            $acquis = 0;
            $consolidate = 0;
            $started = 0;
            $perStudent = [];
            foreach ($learners as $learner) {
                $memberId = (int) $learner['id'];
                $critOk = 0;
                $anyState = false;
                $bad = false;
                foreach ($criteria as $criterion) {
                    $state = (string) ($critStates[(int) $criterion['id']][$memberId] ?? '');
                    if ($state !== '') {
                        $anyState = true;
                    }
                    if ($state === 'acquis' || $state === 'satisfait') {
                        $critOk++;
                    }
                    if ($state === 'non_acquis' || $state === 'non_satisfait') {
                        $bad = true;
                    }
                }
                foreach ($items as $item) {
                    $state = (string) ($itemStates[(int) $item['id']][$memberId] ?? '');
                    if ($state !== '') {
                        $anyState = true;
                    }
                    if ($state === 'non_acquis' || $state === 'non_fait') {
                        $bad = true;
                    }
                }
                if ($bad) {
                    $consolidate++;
                    $perStudent[$memberId] = 'a_consolider';
                } elseif ($criteria !== [] && $critOk >= count($criteria)) {
                    $acquis++;
                    $perStudent[$memberId] = 'acquis';
                } elseif ($anyState) {
                    $started++;
                    $perStudent[$memberId] = 'en_cours';
                } else {
                    $perStudent[$memberId] = 'a_venir';
                }
            }

            $critCriteria = 0;
            foreach ($criteria as $criterion) {
                foreach ($learners as $learner) {
                    $state = (string) ($critStates[(int) $criterion['id']][(int) $learner['id']] ?? '');
                    if ($state === 'acquis' || $state === 'satisfait') {
                        $critCriteria++;
                    }
                }
            }
            $critItems = 0;
            foreach ($items as $item) {
                foreach ($learners as $learner) {
                    $state = (string) ($itemStates[(int) $item['id']][(int) $learner['id']] ?? '');
                    if ($state === 'acquis' || $state === 'fait') {
                        $critItems++;
                    }
                }
            }

            $totCriteria += count($criteria) * max(1, count($learners));
            $totCriteriaDone += $critCriteria;
            $totItems += count($items) * max(1, count($learners));
            $totItemsDone += $critItems;

            $card['learner_count'] = count($learners);
            $card['criteria_total'] = count($criteria);
            $card['items_total'] = count($items);
            $card['acquis'] = $acquis;
            $card['consolidate'] = $consolidate;
            $card['started'] = $started;
            $card['per_student'] = $perStudent;
            $rows[] = $card;
        }

        $learnerRows = [];
        foreach ($learners as $learner) {
            $memberId = (int) $learner['id'];
            $counts = ['acquis' => 0, 'en_cours' => 0, 'a_consolider' => 0, 'a_venir' => 0];
            foreach ($rows as $row) {
                $st = (string) ($row['per_student'][$memberId] ?? 'a_venir');
                $counts[$st] = ($counts[$st] ?? 0) + 1;
            }
            $learner['counts'] = $counts;
            $learnerRows[] = $learner;
        }

        $checks = [];
        $notebook = [];
        $teamComments = 0;
        $learnerComments = 0;
        try {
            $checks = Database::fetchAll(
                'SELECT ck.checked_at, ck.state, cr.label AS criterion, c.competence_code,
                        u.first_name AS trainer_first, u.last_name AS trainer_last,
                        s.first_name AS student_first, s.last_name AS student_last
                 FROM board_card_criterion_checks ck
                 JOIN board_card_criteria cr ON cr.id = ck.criterion_id
                 JOIN board_cards c ON c.id = cr.card_id
                 LEFT JOIN board_users u ON u.id = ck.checked_by
                 LEFT JOIN board_students s ON s.id = ck.member_id
                 WHERE c.board_id = :b ORDER BY ck.checked_at DESC LIMIT 120',
                ['b' => $boardIdI]
            );
            $notebook = Database::fetchAll(
                'SELECT n.session_date, n.title, n.file_name, c.competence_code,
                        u.first_name, u.last_name
                 FROM board_notebook n
                 LEFT JOIN board_users u ON u.id = n.trainer_id
                 LEFT JOIN board_cards c ON c.id = n.card_id
                 WHERE n.board_id = :b ORDER BY n.session_date DESC, n.id DESC',
                ['b' => $boardIdI]
            );
            $teamComments = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM board_card_comments cc JOIN board_cards c ON c.id = cc.card_id
                 WHERE c.board_id = :b AND cc.audience = 'equipe'", ['b' => $boardIdI]
            );
            $learnerComments = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM board_card_comments cc JOIN board_cards c ON c.id = cc.card_id
                 WHERE c.board_id = :b AND cc.audience = 'apprenant'", ['b' => $boardIdI]
            );
        } catch (\Throwable $ignored) {
            // Blocs non installés : le dossier reste produit avec ce qui existe.
        }

        Response::view('formateur/dossier', [
            'layout'        => null,
            'board'         => $board,
            'session'       => $session,
            'learners'      => $learners,
            'learnerRows'   => $learnerRows,
            'cards'         => $rows,
            'checks'        => $checks,
            'notebook'      => $notebook,
            'teamComments'  => $teamComments,
            'learnerComments' => $learnerComments,
            'critCoverage'  => $totCriteria > 0 ? (int) round(100 * $totCriteriaDone / $totCriteria) : 0,
            'itemCoverage'  => $totItems > 0 ? (int) round(100 * $totItemsDone / $totItems) : 0,
            'generatedAt'   => date('d/m/Y à H:i'),
            'version'       => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    public function show(string $boardId = ''): never
    {
        if ((int) Session::get('user_id', 0) <= 0) {
            Response::redirect('/login');
        }

        try {
            $id = $boardId !== '' ? (int) $boardId : (int) (Pedagogie::firstBoardId() ?? 0);
            $board = $id > 0 ? Pedagogie::board($id) : null;
            if ($board === null) {
                Response::view('formateur/vide', ['layout' => null]);
            }

            $members = Pedagogie::members($id);
            $kanban = Pedagogie::kanban($id);

            $user = \App\Core\App::requireUser();
            $peekId = (int) ($_GET['carte'] ?? 0);
            $peek = $peekId > 0 ? Pedagogie::cardDetail($id, $peekId) : null;

            // Affectation automatique : le formateur qui ouvre une competence sans porteur la prend.
            if ($peek !== null && ($user['role'] ?? '') === 'professeur' && Pedagogie::isSessionTrainer($id, (int) ($user['id'] ?? 0))) {
                if (($peek['trainers'] ?? []) === []) {
                    try {
                        Database::run(
                            'INSERT IGNORE INTO board_card_trainers (card_id, user_id, role) VALUES (:c, :u, :r)',
                            ['c' => $peekId, 'u' => (int) $user['id'], 'r' => 'intervenant']
                        );
                        $peek = Pedagogie::cardDetail($id, $peekId);
                    } catch (\Throwable $ignored) {
                        // Table absente : l affectation manuelle reste possible.
                    }
                }
            }

            Response::view('formateur/show', [
                'layout'  => null,
                'board'   => $board,
                'members' => $members,
                'volumes' => Pedagogie::volumes($id),
                'peek'    => $peek,
                'peekSessionTrainers' => $peek !== null ? Pedagogie::sessionTrainers($id) : [],
                'peekCanEdit' => in_array((string) ($user['role'] ?? ''), ['admin', 'cfc'], true)
                    || ((string) ($user['role'] ?? '') === 'professeur' && Pedagogie::isSessionTrainer($id, (int) ($user['id'] ?? 0))),
                'columns' => $kanban['columns'],
                'totals'  => $kanban['totals'],
                'isAdmin' => ($user['role'] ?? '') === 'admin',
                'canCreate' => in_array((string) ($user['role'] ?? ''), ['admin', 'cfc'], true),
                'version' => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
            ]);
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
            Response::view('formateur/vide', [
                'layout'  => null,
                'message' => 'Le tableau ne peut pas etre charge.'
                    . ' Détail technique : ' . substr(preg_replace("/[^\x20-\x7E\x{00C0}-\x{017F}]/u", "?", (string) $e->getMessage()), 0, 240),
            ]);
        }
    }

    private function block(string $key, string $title, array $rows, array $states, array $members, array $order): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $label = trim((string) $row['label']);
            $groupKey = (string) ($row['competence_code'] ?? '') . ' · ' . (string) ($row['card_title'] ?? '');
            $total = count($members);
            $counts = [];
            $detail = [];
            $cells = [];
            foreach ($members as $member) {
                $state = $states[(int) $row['id']][(int) $member['id']] ?? null;
                $cells[(int) $member['id']] = $state;
                if ($state === null) {
                    continue;
                }
                $counts[$state] = ($counts[$state] ?? 0) + 1;
                $detail[] = [
                    'name'  => trim((string) $member['first_name'] . ' ' . (string) $member['last_name']),
                    'state' => $state,
                ];
            }
            $majority = $this->majority($counts, $order);
            $groups[$groupKey][] = [
                'label'    => $label,
                'counts'   => $counts,
                'total'    => $total,
                'majority' => $majority,
                'reach'    => $counts[$majority ?? ''] ?? 0,
                'detail'   => $detail,
                'cells'    => $cells,
            ];
        }

        $evaluated = 0;
        $closed = 0;
        foreach ($groups as $group) {
            foreach ($group as $line) {
                if ($line['majority'] !== null) {
                    $evaluated++;
                    if (in_array($line['majority'], ['satisfait', 'fait'], true)) {
                        $closed++;
                    }
                }
            }
        }

        return [
            'key'       => $key,
            'title'     => $title,
            'groups'    => $groups,
            'lines'     => $evaluated,
            'closed'    => $closed,
        ];
    }

    private function majority(array $counts, array $order): ?string
    {
        if ($counts === []) {
            return null;
        }
        $best = null;
        $bestCount = -1;
        $bestSeverity = -1;
        foreach ($order as $state) {
            $count = $counts[$state] ?? 0;
            $severity = self::SEVERITY[$state] ?? 0;
            if ($count > $bestCount || ($count === $bestCount && $severity < $bestSeverity)) {
                $best = $state;
                $bestCount = $count;
                $bestSeverity = $severity;
            }
        }
        return $best;
    }
}
