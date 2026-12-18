<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Database;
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

    /** Detail d une carte (competence). */
    public function card(string $boardId = '', string $cardId = ''): never
    {
        \App\Core\App::requireUser();

        try {
            $board = Pedagogie::board((int) $boardId);
            $detail = $board !== null ? Pedagogie::cardDetail((int) $boardId, (int) $cardId) : null;
            if ($board === null || $detail === null) {
                Response::view('formateur/vide', [
                    'layout'  => null,
                    'message' => 'Cette carte n existe pas ou n appartient pas a cette formation.',
                ]);
            }

            $user = \App\Core\App::requireUser();
            Response::view('formateur/card', [
                'layout'  => null,
                'board'   => $board,
                'detail'  => $detail,
                'isAdmin' => ($user['role'] ?? '') === 'admin',
                'canCreate' => in_array((string) ($user['role'] ?? ''), ['admin', 'cfc'], true),
                'version' => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
            ]);
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
            Response::view('formateur/vide', [
                'layout'  => null,
                'message' => 'La carte ne peut pas etre chargee.'
                    . ' Détail technique : ' . substr(preg_replace("/[^\x20-\x7E\x{00C0}-\x{017F}]/u", "?", (string) $e->getMessage()), 0, 240),
            ]);
        }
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
            Response::view('formateur/show', [
                'layout'  => null,
                'board'   => $board,
                'members' => $members,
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
