<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Pedagogie;

/** Espace eleve : connexion par le nom seul, puis consultation de sa progression. */
final class StudentController extends BaseController
{
    public function index(): never
    {
        $studentId = (int) Session::get('student_id', 0);
        if ($studentId > 0) {
            $this->redirect('/eleve/tableau');
        }

        $matches = [];
        $error = null;

        if (Request::method() === 'POST') {
            $last = trim((string) ($_POST['last_name'] ?? ''));
            $first = trim((string) ($_POST['first_name'] ?? ''));

            try {
                if ($last === '') {
                    throw new \RuntimeException('Indiquez votre nom.');
                }
                $rows = Database::fetchAll(
                    'SELECT id, first_name, last_name, board_id FROM board_students
                     WHERE active = 1 AND last_name LIKE :l AND first_name LIKE :f
                     ORDER BY last_name, first_name',
                    ['l' => '%' . $last . '%', 'f' => $first !== '' ? '%' . $first . '%' : '%']
                );

                if ($rows === []) {
                    throw new \RuntimeException('Aucun élève ne correspond à ce nom. Vérifiez l orthographe ou demandez à votre formateur.');
                }
                if (count($rows) === 1) {
                    Session::regenerate();
                    Session::set('student_id', (int) $rows[0]['id']);
                    $this->redirect('/eleve/tableau');
                }
                $matches = $rows;
            } catch (\Throwable $e) {
                $error = $e instanceof \RuntimeException ? $e->getMessage() : 'La connexion a échoué.';
            }
        }

        if (Request::method() === 'POST' && isset($_POST['student'])) {
            $id = (int) $_POST['student'];
            $row = Database::fetch('SELECT id FROM board_students WHERE id = :i AND active = 1', ['i' => $id]);
            if ($row !== null) {
                Session::regenerate();
                Session::set('student_id', $id);
                $this->redirect('/eleve/tableau');
            }
            $error = 'Ce compte élève n est plus actif.';
        }

        Response::view('eleve/login', [
            'layout'  => null,
            'matches' => $matches,
            'error'   => $error,
            'version' => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    public function tableau(): never
    {
        $studentId = (int) Session::get('student_id', 0);
        if ($studentId <= 0) {
            $this->redirect('/eleve');
        }

        $student = Database::fetch(
            'SELECT id, first_name, last_name, board_id FROM board_students WHERE id = :i AND active = 1',
            ['i' => $studentId]
        );
        if ($student === null) {
            Session::forget('student_id');
            $this->redirect('/eleve');
        }

        $boardId = (int) ($student['board_id'] ?? 0);
        $board = $boardId > 0 ? Pedagogie::board($boardId) : null;
        $cards = [];
        try {
            $cards = $board !== null ? Pedagogie::studentCards($boardId, $studentId) : [];
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
        }

        $acquis = 0;
        $enCours = 0;
        foreach ($cards as $card) {
            if ($card['status'] === 'acquis') {
                $acquis++;
            } elseif ($card['status'] === 'en_cours') {
                $enCours++;
            }
        }

        $prog = ['total' => 0, 'filled' => 0, 'green' => 0, 'amber' => 0, 'red' => 0, 'grey' => 0, 'empty' => 0, 'pct' => 0];
        try {
            if ($boardId > 0) {
                $critStates = Pedagogie::criterionStates($boardId);
                $itemStates = Pedagogie::itemStates($boardId);
                $lists = [
                    [Pedagogie::criteria($boardId), $critStates],
                    [Pedagogie::items($boardId, 'savoir_faire'), $itemStates],
                    [Pedagogie::items($boardId, 'savoir'), $itemStates],
                ];
                foreach ($lists as $list) {
                    foreach ((array) $list[0] as $row) {
                        $prog['total']++;
                        $state = (string) ($list[1][(int) $row['id']][$studentId] ?? '');
                        if (in_array($state, ['acquis', 'satisfait', 'fait'], true)) {
                            $prog['green']++;
                        } elseif (in_array($state, ['en_cours', 'partiel'], true)) {
                            $prog['amber']++;
                        } elseif (in_array($state, ['non_acquis', 'non_satisfait', 'non_fait'], true)) {
                            $prog['red']++;
                        } elseif ($state === 'non_applicable') {
                            $prog['grey']++;
                        } else {
                            $prog['empty']++;
                        }
                    }
                }
                $prog['filled'] = $prog['green'] + $prog['amber'] + $prog['red'] + $prog['grey'];
                $prog['pct'] = $prog['total'] > 0 ? min(100, (int) round(100 * $prog['filled'] / $prog['total'])) : 0;
            }
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
        }

        try {
            Response::view('eleve/board', [
                'layout'  => null,
                'student' => $student,
                'board'   => $board,
                'cards'   => $cards,
                'acquis'  => $acquis,
                'enCours' => $enCours,
                'prog'    => $prog,
                'version' => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
            ]);
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
            Response::view('formateur/vide', [
                'layout'  => null,
                'message' => 'La vue de cet étudiant n a pas pu être affichée : ' . $e->getMessage(),
            ]);
        }
    }

    public function cahier(): never
    {
        $student = $this->currentStudent();
        $boardId = (int) ($student['board_id'] ?? 0);

        $entries = [];
        try {
            $entries = Database::fetchAll(
                'SELECT n.id, n.session_date, n.title, n.body, n.file_name, n.file_path,
                        u.first_name, u.last_name, c.competence_code, c.title AS card_title
                 FROM board_notebook n
                 LEFT JOIN board_users u ON u.id = n.trainer_id
                 LEFT JOIN board_cards c ON c.id = n.card_id
                 WHERE n.board_id = :b
                 ORDER BY n.session_date DESC, n.id DESC',
                ['b' => $boardId]
            );
        } catch (\Throwable $e) {
            $entries = [];
        }

        Response::view('eleve/cahier', [
            'layout'  => null,
            'student' => $student,
            'entries' => $entries,
            'version' => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    public function carte(string $cardId = ''): never
    {
        $student = $this->currentStudent();
        $boardId = (int) ($student['board_id'] ?? 0);
        $studentId = (int) $student['id'];
        $cardIdI = (int) $cardId;

        $card = Database::fetch(
            'SELECT id, title, description, competence_code, due_date FROM board_cards WHERE id = :c AND board_id = :b',
            ['c' => $cardIdI, 'b' => $boardId]
        );
        if ($card === null) {
            $this->redirect('/eleve/tableau');
        }

        if (Request::method() === 'POST') {
            $this->verifyCsrf();
            $body = trim((string) ($_POST['body'] ?? ''));
            if ($body !== '') {
                Database::insert('board_card_comments', [
                    'card_id'    => $cardIdI,
                    'user_id'    => null,
                    'student_id' => $studentId,
                    'audience'   => 'apprenant',
                    'body'       => mb_substr($body, 0, 4000),
                ]);
                Session::flash('success', 'Message envoyé au formateur.');
            }
            $this->redirect('/eleve/carte/' . $cardIdI);
        }

        $comments = [];
        try {
            $comments = Database::fetchAll(
                'SELECT c.id, c.body, c.created_at, u.first_name, u.last_name, c.student_id
                 FROM board_card_comments c LEFT JOIN board_users u ON u.id = c.user_id
                 WHERE c.card_id = :c AND c.audience = :a ORDER BY c.created_at, c.id',
                ['c' => $cardIdI, 'a' => 'apprenant']
            );
        } catch (\Throwable $e) {
            $comments = [];
        }

        $criteria = [];
        try {
            $rows = Database::fetchAll(
                'SELECT id, label FROM board_card_criteria WHERE card_id = :c ORDER BY position, id',
                ['c' => $cardIdI]
            );
            $states = Pedagogie::criterionStates($boardId);
            foreach ($rows as $row) {
                $row['state'] = (string) ($states[(int) $row['id']][$studentId] ?? '');
                $criteria[] = $row;
            }
        } catch (\Throwable $e) {
            $criteria = [];
        }

        $items = [];
        try {
            $rows = Database::fetchAll(
                'SELECT id, label, item_type FROM board_card_items WHERE card_id = :c ORDER BY item_type, position, id',
                ['c' => $cardIdI]
            );
            $states = Pedagogie::itemStates($boardId);
            foreach ($rows as $row) {
                $row['state'] = (string) ($states[(int) $row['id']][$studentId] ?? '');
                $items[] = $row;
            }
        } catch (\Throwable $e) {
            $items = [];
        }

        Response::view('eleve/carte', [
            'layout'   => null,
            'student'  => $student,
            'card'     => $card,
            'criteria' => $criteria,
            'items'    => $items,
            'comments' => $comments,
            'flashes'  => Session::takeFlashes(),
            'version'  => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    /** Ouvre la vue apprenant pour un administrateur, sans quitter son compte. */
    public function apercu(string $studentId = ''): never
    {
        $user = App::requireUser();
        if (!in_array((string) ($user['role'] ?? ''), ['admin', 'cfc', 'professeur'], true)) {
            $this->redirect('/formateur');
        }

        $id = (int) $studentId;
        $student = $id > 0
            ? Database::fetch('SELECT id, board_id FROM board_students WHERE id = :i AND active = 1', ['i' => $id])
            : null;
        if ($student === null) {
            Session::flash('error', 'Apprenant introuvable.');
            $this->redirect('/formateur');
        }

        Session::set('student_id', $id);
        Session::set('student_preview', 1);
        Session::set('student_preview_board', (int) ($student['board_id'] ?? 0));
        $this->redirect('/eleve/tableau');
    }

    /** Ferme l apercu et revient a la liste des etudiants. */
    public function apercuSortie(): never
    {
        $boardId = (int) Session::get('student_preview_board', 0);
        Session::forget('student_preview');
        Session::forget('student_preview_board');
        Session::forget('student_id');
        $this->redirect($boardId > 0 ? '/formateur/' . $boardId . '/etudiants' : '/');
    }

    /** Etudiant connecte, ou redirection vers la connexion. */
    private function currentStudent(): array
    {
        $studentId = (int) Session::get('student_id', 0);
        if ($studentId <= 0) {
            $this->redirect('/eleve');
        }
        $student = Database::fetch(
            'SELECT id, first_name, last_name, board_id FROM board_students WHERE id = :i AND active = 1',
            ['i' => $studentId]
        );
        if ($student === null) {
            Session::forget('student_id');
            $this->redirect('/eleve');
        }
        return $student;
    }

    public function sortie(): never
    {
        Session::forget('student_id');
        $this->redirect('/eleve');
    }
}
