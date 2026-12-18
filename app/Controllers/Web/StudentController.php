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
        $cards = $board !== null ? Pedagogie::studentCards($boardId, $studentId) : [];

        $acquis = 0;
        $enCours = 0;
        foreach ($cards as $card) {
            if ($card['status'] === 'acquis') {
                $acquis++;
            } elseif ($card['status'] === 'en_cours') {
                $enCours++;
            }
        }

        Response::view('eleve/board', [
            'layout'  => null,
            'student' => $student,
            'board'   => $board,
            'cards'   => $cards,
            'acquis'  => $acquis,
            'enCours' => $enCours,
            'version' => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    public function sortie(): never
    {
        Session::forget('student_id');
        $this->redirect('/eleve');
    }
}
