<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\App;
use App\Core\Config;
use App\Core\Database;
use App\Core\Schema;
use App\Core\Request;
use App\Core\Session;
use App\Models\Board;
use App\Models\Folder;
use App\Models\Pedagogie;
use App\Models\User;

/** Administration : dossiers, tableaux, utilisateurs, maintenance. */
final class AdminController extends BaseController
{
    public function index(): never
    {
        App::requireAdmin();
        $this->redirect('/admin/dossiers');
    }

    public function dossiers(): never
    {
        $this->renderTab('dossiers');
    }

    public function tableaux(): never
    {
        $this->renderTab('tableaux');
    }

    public function utilisateurs(): never
    {
        $this->renderTab('utilisateurs');
    }

    public function folders(): never
    {
        App::requireAdmin();
        $this->redirect('/admin/dossiers');
    }

    public function boards(): never
    {
        App::requireAdmin();
        $this->redirect('/admin/tableaux');
    }

    public function users(): never
    {
        App::requireAdmin();
        $this->redirect('/admin/utilisateurs');
    }

    /** Pont vers kompBuffer : apercu des favoris et entree automatique. */
    public function basetampon(string $sub = ''): never
    {
        App::requireAdmin();
        $url = rtrim((string) Config::get('buffer.url', 'https://app.skills4ai.eu/certif-buffer/public'), '/');
        $secret = (string) Config::get('buffer.secret', '');

        if ($sub === 'entrer') {
            if ($secret === '') {
                $this->flash('error', 'Aucune cle buffer dans la configuration : renseignez buffer.secret.');
                $this->redirect('/admin/basetampon');
            }
            header('Location: ' . $url . '/pont.php?cle=' . rawurlencode($secret));
            exit;
        }

        $this->renderAdminPage('basetampon', [
            'bufferUrl'        => $url,
            'bufferConfigured' => $secret !== '',
            'etat'             => $this->bufferEtat($url, $secret),
        ]);
    }

    /** Lecture seule de l etat des favoris, sans session cote buffer. */
    private function bufferEtat(string $url, string $secret): array
    {
        if ($secret === '') {
            return ['erreur' => 'Cle absente de la configuration.'];
        }
        $cible = $url . '/pont.php?etat=1&cle=' . rawurlencode($secret);
        $corps = false;
        $code = 0;
        if (function_exists('curl_init')) {
            $ch = curl_init($cible);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 6,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_FOLLOWLOCATION => true,
            ]);
            $corps = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } else {
            $contexte = stream_context_create(['http' => ['timeout' => 6, 'ignore_errors' => true]]);
            $corps = @file_get_contents($cible, false, $contexte);
        }
        if ($code === 403) {
            return ['erreur' => 'kompBuffer refuse la cle : buffer.secret ne correspond pas a security.secret_key.'];
        }
        if ($corps === false || $corps === '') {
            return ['erreur' => 'kompBuffer injoignable a l adresse ' . $url . '.'];
        }
        $donnees = json_decode((string) $corps, true);
        if (!is_array($donnees) || !isset($donnees['fiches'])) {
            return ['erreur' => 'Reponse illisible de kompBuffer (version anterieure a la 7.118 ?).'];
        }

        return $donnees;
    }

    /** Rendu commun des onglets, avec traitement des formulaires. */
    private function renderTab(string $tab): never
    {
        $user = App::requireUser();
        $role = (string) ($user['role'] ?? '');
        if (!in_array($role, ['admin', 'cfc'], true)) {
            throw new \App\Core\HttpException(403, 'Acces reserve a l equipe pedagogique.');
        }
        if ($tab !== 'tableaux' && $role !== 'admin') {
            $this->flash('error', 'Seul un administrateur peut ouvrir cet onglet.');
            $this->redirect('/admin/tableaux');
        }
        if (Request::method() === 'POST') {
            $this->handleAction($tab);
        }

        $this->renderAdminPage($tab);
    }

    /** Page d'administration commune : memes onglets, meme en-tete et meme volet partout. */
    private function renderAdminPage(string $tab, array $extra = []): never
    {
        $user = App::requireUser();

        $folders = Database::fetchAll(
            'SELECT f.id, f.name, f.position,
                    (SELECT COUNT(*) FROM board_boards b WHERE b.folder_id = f.id) AS boards
             FROM board_folders f ORDER BY f.position, f.name'
        );

        $boards = Database::fetchAll(
            'SELECT b.id, b.title, b.folder_id, b.code_rncp, b.millesime, f.name AS folder_name,
                    CASE WHEN b.code_rncp IS NULL OR b.code_rncp = \'\' THEN \'\'
                         ELSE COALESCE((SELECT c.source FROM rncp_certification c
                                        WHERE c.numero_fiche = b.code_rncp LIMIT 1), \'rncp\')
                    END AS source,
                    (SELECT COUNT(*) FROM board_cards c WHERE c.board_id = b.id) AS cards,
                    (SELECT COUNT(*) FROM board_cards c JOIN board_columns col ON col.id = c.column_id
                     WHERE c.board_id = b.id AND col.is_done = 1) AS done
             FROM board_boards b
             LEFT JOIN board_folders f ON f.id = b.folder_id
             ORDER BY (f.name IS NULL), f.position, f.name, b.title'
        );

        $grouped = [];
        foreach ($boards as $board) {
            $key = $board['folder_name'] !== null && $board['folder_name'] !== '' ? (string) $board['folder_name'] : 'Sans dossier';
            $grouped[$key][] = $board;
        }

        $users = Database::fetchAll(
            'SELECT id, email, first_name, last_name, role, active, last_login_at
             FROM board_users ORDER BY role, last_name, first_name'
        );

        try {
            $schemaStatus = Schema::status();
        } catch (\Throwable $e) {
            $schemaStatus = [];
        }

        \App\Core\Response::view('admin/index', array_merge([
            'layout'       => null,
            'isAdmin'      => ($user['role'] ?? '') === 'admin',
            'canCreate'    => in_array((string) ($user['role'] ?? ''), ['admin', 'cfc'], true),
            'tab'          => $tab,
            'folders'      => $folders,
            'grouped'      => $grouped,
            'boards'       => $boards,
            'users'        => $users,
            'trainerLabels'   => $this->trainerLabels(),
            'trainerSessions' => $this->trainerSessions(),
            'boardLabels'  => $this->boardLabels(),
            'allBoards'    => $boards,
            'certifications' => Pedagogie::certifications(),
            'currentUser'  => (int) ($user['id'] ?? 0),
            'version'      => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
            'schemaStatus' => $schemaStatus,
            'flashes'      => Session::takeFlashes(),
        ], $extra));
    }

    /** Etiquettes portees par les cartes de chaque session, avec leur couleur. */
    private function boardLabels(): array
    {
        $map = [];
        try {
            $rows = Database::fetchAll(
                'SELECT c.board_id, l.name, l.color
                 FROM board_card_labels cl
                 JOIN board_cards c ON c.id = cl.card_id
                 JOIN board_labels l ON l.id = cl.label_id
                 ORDER BY l.name'
            );
            foreach ($rows as $row) {
                $map[(int) $row['board_id']][(string) $row['name']] = (string) ($row['color'] ?? '#64748b');
            }
        } catch (\Throwable $ignored) {
            return [];
        }
        foreach ($map as $boardId => $pairs) {
            ksort($pairs);
            $map[$boardId] = $pairs;
        }
        return $map;
    }

    /** Etiquettes generiques portees par chaque charge de formation. */
    private function trainerLabels(): array
    {
        $map = [];
        try {
            foreach (Database::fetchAll('SELECT user_id, label FROM board_trainer_labels ORDER BY label') as $row) {
                $map[(int) $row['user_id']][] = (string) $row['label'];
            }
        } catch (\Throwable $ignored) {
            return [];
        }
        return $map;
    }

    /** Sessions rattachees a chaque charge de formation. */
    private function trainerSessions(): array
    {
        $map = [];
        try {
            foreach (Database::fetchAll('SELECT user_id, board_id FROM board_session_trainers') as $row) {
                $map[(int) $row['user_id']][] = (int) $row['board_id'];
            }
        } catch (\Throwable $ignored) {
            return [];
        }
        return $map;
    }

    /** Cree un tableau-session a partir d un titre du buffer. */
    private function createBoardFromCertification(): never
    {
        $code = trim((string) ($_POST['code_rncp'] ?? ''));
        $label = trim((string) ($_POST['session_label'] ?? ''));
        $folderId = (int) ($_POST['folder_id'] ?? 0);
        $start = trim((string) ($_POST['start_date'] ?? ''));
        $end = trim((string) ($_POST['end_date'] ?? ''));
        $volumeRaw = trim((string) ($_POST['volume'] ?? ''));
        $volume = $volumeRaw === '' ? null : (float) str_replace(',', '.', $volumeRaw);
        if ($volume !== null && ($volume < 0 || $volume > 9999)) {
            throw new \RuntimeException('Le volume de formation doit être compris entre 0 et 9 999 heures.');
        }

        if ($code === '' || $label === '') {
            throw new \RuntimeException('Choisissez un titre et nommez la session.');
        }

        $certification = Database::fetch(
            'SELECT c.numero_fiche, c.intitule, c.source,
                (SELECT d.millesime FROM reac_document d WHERE d.numero_fiche = c.numero_fiche AND d.statut = \'parse\' ORDER BY d.id DESC LIMIT 1) AS millesime
         FROM rncp_certification c WHERE c.numero_fiche = :c LIMIT 1',
            ['c' => $code]
        );
        if ($certification === null) {
            throw new \RuntimeException('Ce titre est inconnu du buffer.');
        }

        $estProgramme = (string) ($certification['source'] ?? 'rncp') === 'education_nationale';
        if ($estProgramme) {
            $rowsCompetences = Database::fetchAll(
                'SELECT nc.id, nc.libelle
                 FROM rncp_competence nc
                 JOIN rncp_bloc nb ON nb.id = nc.bloc_id
                 WHERE nc.numero_fiche = :c AND nc.disparue = 0
                 ORDER BY nb.ordre, nb.code, nc.ordre, nc.id',
                ['c' => $code]
            );
            $competences = [];
            foreach ($rowsCompetences as $index => $row) {
                $row['numero'] = $index + 1;
                $competences[] = $row;
            }
            if ($competences === []) {
                throw new \RuntimeException('Aucune compétence pour ce programme : générez-le dans kompBuffer.');
            }
            $criteres = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM ref_checklist cl
                 JOIN rncp_competence nc ON nc.id = cl.competence_id
                 WHERE nc.numero_fiche = :c AND cl.niveau_code = :n AND cl.type = 'critere'",
                ['c' => $code, 'n' => $code]
            );
            if ($criteres === 0) {
                throw new \RuntimeException('Aucun critère pour ce programme : complétez sa check-list dans kompBuffer.');
            }
        } else {
            $doc = Database::fetch(
                "SELECT id FROM reac_document WHERE numero_fiche = :c AND statut = 'parse' ORDER BY id DESC LIMIT 1",
                ['c' => $code]
            );
            if ($doc === null) {
                throw new \RuntimeException('Le REAC de ce titre n est pas encore analysé dans le buffer.');
            }
            $docId = (int) $doc['id'];

            $competences = Database::fetchAll(
                'SELECT id, numero, libelle FROM reac_competence WHERE reac_document_id = :d ORDER BY numero',
                ['d' => $docId]
            );
            if ($competences === []) {
                throw new \RuntimeException('Aucune compétence pour ce REAC : importez les listes de contrôle avant de créer la session.');
            }

            $criteres = (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM reac_critere cr JOIN reac_competence rc ON rc.id = cr.reac_competence_id WHERE rc.reac_document_id = :d',
                ['d' => $docId]
            );
            if ($criteres === 0) {
                throw new \RuntimeException('Aucun critère de performance pour ce titre.');
            }

            $liens = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM reac_lien l JOIN reac_competence rc ON rc.id = l.reac_competence_id
                 WHERE rc.reac_document_id = :d AND l.statut = 'valide'",
                ['d' => $docId]
            );
            if ($liens < count($competences) && !Request::bool('force')) {
                throw new \RuntimeException(
                    'Les liens REAC ne sont pas tous validés (' . $liens . '/' . count($competences)
                    . '). Terminez la validation dans le buffer, ou cochez la création forcée.'
                );
            }
        }

        if ($volume === null) {
            $volumeBuffer = Pedagogie::certificationVolume($code);
            if ($volumeBuffer !== null && !empty($volumeBuffer['volume_valide']) && $volumeBuffer['volume_heures'] !== null) {
                $volume = (float) $volumeBuffer['volume_heures'];
            }
        }

        $millesime = $certification['millesime'] ?? null;
        $title = mb_substr($certification['intitule'] . ' · ' . $label, 0, 150);

        Database::transaction(function () use ($title, $folderId, $code, $label, $start, $end, $competences, $millesime, $volume, $estProgramme): void {
            $position = (int) Database::fetchColumn('SELECT COALESCE(MAX(position), 0) + 1 FROM board_boards');
            $boardId = Database::insert('board_boards', [
                'folder_id'   => $folderId > 0 ? $folderId : null,
                'title'       => $title,
                'description' => '',
                'code_rncp'   => $code,
                'millesime'   => $millesime,
                'position'    => $position,
            ]);

            Database::insert('board_columns', [
                'board_id' => $boardId,
                'title'    => 'À cadrer',
                'position' => 0,
                'is_done'  => 0,
            ]);
            $columnId = (int) Database::fetchColumn('SELECT id FROM board_columns WHERE board_id = :b ORDER BY position LIMIT 1', ['b' => $boardId]);

            Database::insert('board_sessions', [
                'board_id'   => $boardId,
                'code_rncp'  => $code,
                'label'      => $label,
                'start_date' => $start !== '' ? $start : null,
                'end_date'   => $end !== '' ? $end : null,
            ]);

            foreach ($competences as $competence) {
                $numero = (int) $competence['numero'];
                $cardId = Database::insert('board_cards', [
                    'board_id'        => $boardId,
                    'column_id'       => $columnId,
                    'title'           => mb_substr((string) $competence['libelle'], 0, 250),
                    'description'     => '',
                    'position'        => $numero,
                    'card_type'       => 'competence',
                    'competence_code' => 'CP' . str_pad((string) $numero, 2, '0', STR_PAD_LEFT),
                ]);

                if ($estProgramme) {
                    foreach (Database::fetchAll(
                        "SELECT ordre, libelle FROM ref_checklist
                         WHERE competence_id = :c AND niveau_code = :n AND type = 'critere'
                         ORDER BY ordre, id",
                        ['c' => (int) $competence['id'], 'n' => $code]
                    ) as $critere) {
                        Database::insert('board_card_criteria', [
                            'card_id'  => $cardId,
                            'label'    => mb_substr((string) $critere['libelle'], 0, 500),
                            'position' => (int) $critere['ordre'],
                        ]);
                    }
                    foreach (Database::fetchAll(
                        "SELECT ordre, libelle FROM ref_checklist
                         WHERE competence_id = :c AND niveau_code = :n AND type = 'savoir_faire'
                         ORDER BY ordre, id",
                        ['c' => (int) $competence['id'], 'n' => $code]
                    ) as $sf) {
                        Database::insert('board_card_items', [
                            'card_id'    => $cardId,
                            'item_type'  => 'savoir_faire',
                            'label'      => mb_substr((string) $sf['libelle'], 0, 1000),
                            'position'   => (int) $sf['ordre'],
                        ]);
                    }
                    foreach (Database::fetchAll(
                        "SELECT ordre, libelle FROM ref_checklist
                         WHERE competence_id = :c AND niveau_code = :n AND type = 'savoir'
                         ORDER BY ordre, id",
                        ['c' => (int) $competence['id'], 'n' => $code]
                    ) as $savoir) {
                        Database::insert('board_card_items', [
                            'card_id'    => $cardId,
                            'item_type'  => 'savoir',
                            'label'      => mb_substr((string) $savoir['libelle'], 0, 1000),
                            'position'   => (int) $savoir['ordre'],
                        ]);
                    }
                } else {
                    foreach (Database::fetchAll('SELECT id, ordre, libelle FROM reac_critere WHERE reac_competence_id = :c ORDER BY ordre, id', ['c' => (int) $competence['id']]) as $critere) {
                        Database::insert('board_card_criteria', [
                            'card_id'  => $cardId,
                            'label'    => mb_substr((string) $critere['libelle'], 0, 500),
                            'position' => (int) $critere['ordre'],
                        ]);
                    }
                    foreach (Database::fetchAll('SELECT ordre, libelle FROM reac_savoir_faire WHERE reac_competence_id = :c ORDER BY ordre, id', ['c' => (int) $competence['id']]) as $sf) {
                        Database::insert('board_card_items', [
                            'card_id'    => $cardId,
                            'item_type'  => 'savoir_faire',
                            'label'      => mb_substr((string) $sf['libelle'], 0, 1000),
                            'position'   => (int) $sf['ordre'],
                        ]);
                    }
                    foreach (Database::fetchAll('SELECT ordre, libelle FROM reac_savoir WHERE reac_competence_id = :c ORDER BY ordre, id', ['c' => (int) $competence['id']]) as $savoir) {
                        Database::insert('board_card_items', [
                            'card_id'    => $cardId,
                            'item_type'  => 'savoir',
                            'label'      => mb_substr((string) $savoir['libelle'], 0, 1000),
                            'position'   => (int) $savoir['ordre'],
                        ]);
                    }
                }
            }

            if ($volume !== null) {
                Pedagogie::saveVolumes($boardId, $volume, 'reac', true);
            }
        });
    }

    private function handleAction(string $tab): never
    {
        $action = (string) ($_POST['action'] ?? '');
        $role = (string) (App::requireUser()['role'] ?? '');
        if ($role !== 'admin' && $action !== 'board_create') {
            $this->flash('error', 'Action reservee aux administrateurs.');
            $this->redirect('/admin/tableaux');
        }
        $back = '/admin/' . $tab;

        try {
            switch ($action) {
                case 'folder_create':
                    $name = trim((string) ($_POST['name'] ?? ''));
                    if ($name === '') {
                        throw new \RuntimeException('Le nom du dossier est obligatoire.');
                    }
                    $position = (int) Database::fetchColumn('SELECT COALESCE(MAX(position), 0) + 1 FROM board_folders');
                    Database::insert('board_folders', ['name' => $name, 'position' => $position]);
                    $this->flash('success', 'Dossier créé.');
                    break;

                case 'folder_rename':
                    $id = (int) ($_POST['id'] ?? 0);
                    $name = trim((string) ($_POST['name'] ?? ''));
                    if ($id <= 0 || $name === '') {
                        throw new \RuntimeException('Nom de dossier invalide.');
                    }
                    Database::run('UPDATE board_folders SET name = :n WHERE id = :id', ['n' => $name, 'id' => $id]);
                    $this->flash('success', 'Dossier renommé.');
                    break;

                case 'folder_delete':
                    $id = (int) ($_POST['id'] ?? 0);
                    $count = (int) Database::fetchColumn('SELECT COUNT(*) FROM board_boards WHERE folder_id = :id', ['id' => $id]);
                    if ($count > 0) {
                        throw new \RuntimeException('Ce dossier contient ' . $count . ' formation(s) : déplacez-les d abord.');
                    }
                    Database::run('DELETE FROM board_folders WHERE id = :id', ['id' => $id]);
                    $this->flash('success', 'Dossier supprimé.');
                    break;

                case 'board_create':
                    $this->createBoardFromCertification();
                    $this->flash('success', 'Session créée depuis le référentiel.');
                    break;

                case 'board_update':
                    $id = (int) ($_POST['id'] ?? 0);
                    $title = trim((string) ($_POST['title'] ?? ''));
                    if ($id <= 0 || $title === '') {
                        throw new \RuntimeException('Formation invalide.');
                    }
                    $folderId = (int) ($_POST['folder_id'] ?? 0);
                    Database::run(
                        'UPDATE board_boards SET title = :t, folder_id = :f WHERE id = :id',
                        ['t' => $title, 'f' => $folderId > 0 ? $folderId : null, 'id' => $id]
                    );
                    $this->flash('success', 'Formation mise à jour.');
                    break;

                case 'board_move':
                    $id = (int) ($_POST['id'] ?? 0);
                    $folderId = (int) ($_POST['folder_id'] ?? 0);
                    Database::run(
                        'UPDATE board_boards SET folder_id = :f WHERE id = :id',
                        ['f' => $folderId > 0 ? $folderId : null, 'id' => $id]
                    );
                    $this->flash('success', 'Dossier de la formation mis à jour.');
                    break;

                case 'board_delete':
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        throw new \RuntimeException('Formation invalide.');
                    }
                    Database::run('DELETE FROM board_boards WHERE id = :id', ['id' => $id]);
                    $this->flash('success', 'Formation supprimée.');
                    break;

                case 'user_labels':
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        throw new \RuntimeException('Compte invalide.');
                    }
                    $attached = (int) Database::fetchColumn(
                        'SELECT COUNT(*) FROM board_session_trainers WHERE user_id = :u',
                        ['u' => $id]
                    );
                    if ($attached === 0) {
                        throw new \RuntimeException('Rattachez d abord le formateur à une session : ses étiquettes en découlent.');
                    }
                    $raw = $_POST['labels'] ?? [];
                    if (!is_array($raw)) {
                        $raw = explode(',', (string) $raw);
                    }
                    $labels = array_values(array_unique(array_filter(array_map(
                        static fn ($v): string => is_string($v) ? trim($v) : '',
                        $raw
                    ))));
                    Database::run('DELETE FROM board_trainer_labels WHERE user_id = :u', ['u' => $id]);
                    foreach ($labels as $label) {
                        if ($label === '') {
                            continue;
                        }
                        Database::run(
                            'INSERT IGNORE INTO board_trainer_labels (user_id, label) VALUES (:u, :l)',
                            ['u' => $id, 'l' => mb_substr($label, 0, 128)]
                        );
                    }
                    $this->flash('success', count($labels) . ' étiquette(s) enregistrée(s).');
                    break;

                case 'user_sessions':
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        throw new \RuntimeException('Compte invalide.');
                    }
                    $selected = array_map('intval', (array) ($_POST['boards'] ?? []));
                    Database::run('DELETE FROM board_session_trainers WHERE user_id = :u', ['u' => $id]);
                    foreach (array_unique($selected) as $boardId) {
                        if ($boardId <= 0) {
                            continue;
                        }
                        Database::run(
                            'INSERT IGNORE INTO board_session_trainers (board_id, user_id, role) VALUES (:b, :u, :r)',
                            ['b' => $boardId, 'u' => $id, 'r' => 'intervenant']
                        );
                    }
                    $this->flash('success', count(array_unique($selected)) . ' session(s) rattachée(s).');
                    break;

                case 'label_create':
                    $name = trim((string) ($_POST['name'] ?? ''));
                    $color = trim((string) ($_POST['color'] ?? ''));
                    $family = trim((string) ($_POST['family'] ?? 'domaine'));
                    if ($name === '') {
                        throw new \RuntimeException('Nom d étiquette obligatoire.');
                    }
                    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
                        $color = '#64748b';
                    }
                    if (!in_array($family, ['domaine', 'transverse', 'vigilance', 'bloc', 'langue'], true)) {
                        $family = 'domaine';
                    }
                    $exists = Database::fetchColumn('SELECT id FROM board_labels WHERE name = :n LIMIT 1', ['n' => $name]);
                    if ($exists !== null && $exists !== false) {
                        throw new \RuntimeException('Cette étiquette existe déjà.');
                    }
                    Database::insert('board_labels', ['name' => mb_substr($name, 0, 60), 'color' => $color, 'family' => $family]);
                    $this->flash('success', 'Étiquette « ' . $name . ' » créée.');
                    break;

                case 'user_session_toggle':
                    $id = (int) ($_POST['id'] ?? 0);
                    $boardId = (int) ($_POST['board'] ?? 0);
                    $attach = (string) ($_POST['mode'] ?? 'add') === 'add';
                    if ($id <= 0 || $boardId <= 0) {
                        throw new \RuntimeException('Rattachement invalide.');
                    }
                    $present = (int) Database::fetchColumn(
                        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'board_session_trainers'"
                    );
                    if ($present === 0) {
                        Database::run(
                            "CREATE TABLE IF NOT EXISTS board_session_trainers (
                                board_id INT UNSIGNED NOT NULL,
                                user_id INT UNSIGNED NOT NULL,
                                role ENUM('responsable','intervenant') NOT NULL DEFAULT 'intervenant',
                                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                PRIMARY KEY (board_id, user_id),
                                KEY idx_str_user (user_id)
                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
                        );
                    }
                    $target = Database::fetch('SELECT id, title FROM board_boards WHERE id = :b LIMIT 1', ['b' => $boardId]);
                    if ($target === null) {
                        throw new \RuntimeException('Session introuvable.');
                    }
                    if ($attach) {
                        Database::run(
                            'INSERT IGNORE INTO board_session_trainers (board_id, user_id, role) VALUES (:b, :u, :r)',
                            ['b' => $boardId, 'u' => $id, 'r' => 'intervenant']
                        );
                        $this->flash('success', 'Formateur rattaché à « ' . (string) $target['title'] . ' ».');
                    } else {
                        Database::run(
                            'DELETE FROM board_session_trainers WHERE board_id = :b AND user_id = :u',
                            ['b' => $boardId, 'u' => $id]
                        );
                        $this->flash('success', 'Formateur retiré de « ' . (string) $target['title'] . ' ».');
                    }
                    break;

                case 'user_create':
                    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                    $first = trim((string) ($_POST['first_name'] ?? ''));
                    $last = trim((string) ($_POST['last_name'] ?? ''));
                    $role = (string) ($_POST['role'] ?? 'professeur');
                    $password = (string) ($_POST['password'] ?? '');
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $first === '' || $last === '') {
                        throw new \RuntimeException('Nom, prénom et adresse valide sont obligatoires.');
                    }
                    if (mb_strlen($password) < 6) {
                        throw new \RuntimeException('Le mot de passe doit faire au moins 6 caractères.');
                    }
                    if (!in_array($role, ['admin', 'professeur'], true)) {
                        $role = 'professeur';
                    }
                    Database::insert('board_users', [
                        'email'         => $email,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'first_name'    => $first,
                        'last_name'     => $last,
                        'role'          => $role,
                        'active'        => 1,
                    ]);
                    $this->flash('success', 'Compte créé.');
                    break;

                case 'user_toggle':
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        throw new \RuntimeException('Compte invalide.');
                    }
                    Database::run('UPDATE board_users SET active = 1 - active WHERE id = :id', ['id' => $id]);
                    $this->flash('success', 'État du compte modifié.');
                    break;

                default:
                    throw new \RuntimeException('Action inconnue.');
            }
        } catch (\Throwable $e) {
            \App\Core\ErrorHandler::log($e);
            $this->flash('error', $e instanceof \RuntimeException ? $e->getMessage() : 'L action a échoué : ' . $e->getMessage());
        }

        $this->redirect($back);
    }

    /** Onglet Deploiement : etat du depot et git pull, reserve a l administrateur connecte. */
    /** Assistant de creation d une session : formation, volume, apprenants, formateurs. */
    public function session(string $sub = ''): never
    {
        $user = App::requireUser();
        if (!in_array((string) ($user['role'] ?? ''), ['admin', 'cfc'], true)) {
            $this->flash('error', 'Seuls le CFC et l administration créent une session.');
            $this->redirect('/formateur');
        }

        $wiz = (array) (Session::get('wizard', []) ?? []);
        if (!is_array($wiz)) {
            $wiz = [];
        }
        $etape = (int) ($_GET['etape'] ?? ($_POST['etape'] ?? 1));

        $error = '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->verifyCsrf();
            try {
                if ($etape === 1) {
                    $code = trim((string) ($_POST['code_rncp'] ?? ''));
                    $label = trim((string) ($_POST['session_label'] ?? ''));
                    if ($code === '' || $label === '') {
                        throw new \RuntimeException('Choisissez un titre et nommez la session.');
                    }
                    $plan = Pedagogie::certificationPlan($code);
                    if ($plan === []) {
                        throw new \RuntimeException('Ce titre n a pas de compétences validées dans le buffer.');
                    }
                    $volumeBuffer = Pedagogie::certificationVolume($code);
                    $volumeValideBuffer = ($volumeBuffer !== null && !empty($volumeBuffer['volume_valide']) && $volumeBuffer['volume_heures'] !== null)
                        ? (float) $volumeBuffer['volume_heures']
                        : null;
                    $wiz = [
                        'code_rncp'  => $code,
                        'label'      => $label,
                        'start_date' => trim((string) ($_POST['start_date'] ?? '')),
                        'end_date'   => trim((string) ($_POST['end_date'] ?? '')),
                        'folder_id'  => (int) ($_POST['folder_id'] ?? 0),
                        'volume'     => $volumeValideBuffer,
                        'learners'   => '',
                        'trainers'   => [],
                    ];
                    Session::set('wizard', $wiz);
                    $this->redirect('/admin/session/nouvelle?etape=2');
                }

                if ($etape === 2) {
                    $raw = trim((string) ($_POST['volume'] ?? ''));
                    $volume = $raw === '' ? null : (float) str_replace(',', '.', $raw);
                    if ($volume !== null && ($volume < 0 || $volume > 9999)) {
                        throw new \RuntimeException('Le volume doit être compris entre 0 et 9 999 heures.');
                    }
                    $wiz['volume'] = $volume;
                    $wiz['mode'] = (string) ($_POST['mode'] ?? 'reac');
                    Session::set('wizard', $wiz);
                    $this->redirect('/admin/session/nouvelle?etape=3');
                }

                if ($etape === 3) {
                    $wiz['learners'] = (string) ($_POST['learners'] ?? '');
                    Session::set('wizard', $wiz);
                    $this->redirect('/admin/session/nouvelle?etape=4');
                }

                if ($etape === 4) {
                    $assigned = $_POST['trainer'] ?? [];
                    $roles = $_POST['role'] ?? [];
                    $clean = [];
                    if (is_array($assigned)) {
                        foreach ($assigned as $numero => $userId) {
                            $userId = (int) $userId;
                            if ($userId <= 0) {
                                continue;
                            }
                            $role = (string) ($roles[$numero] ?? 'intervenant');
                            $clean[(int) $numero] = [
                                'user_id' => $userId,
                                'role'    => $role === 'responsable' ? 'responsable' : 'intervenant',
                            ];
                        }
                    }
                    $wiz['trainers'] = $clean;
                    $boardId = $this->createSessionFromWizard($wiz);
                    Session::forget('wizard');
                    $this->flash('success', 'Session créée : ' . $wiz['label'] . '.');
                    $this->redirect('/formateur/' . $boardId);
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $code = (string) ($wiz['code_rncp'] ?? '');
        $plan = $code !== '' ? Pedagogie::certificationPlan($code) : [];

        $this->render('admin/session_wizard', [
            'layout'      => null,
            'etape'       => max(1, min(4, $etape)),
            'wizard'      => $wiz,
            'error'       => $error,
            'certifications' => Pedagogie::certifications(),
            'folders'     => Folder::all(),
            'plan'        => $plan,
            'trainers'    => Pedagogie::trainersWithLabels(),
            'version'     => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
        ]);
    }

    /** Cree le tableau, les cartes, les volumes, les apprenants et les formateurs. */
    private function createSessionFromWizard(array $wiz): int
    {
        $code = (string) $wiz['code_rncp'];
        $label = (string) $wiz['label'];
        $folderId = (int) ($wiz['folder_id'] ?? 0);
        $volume = $wiz['volume'] ?? null;
        if ($volume === null) {
            $volumeBuffer = Pedagogie::certificationVolume($code);
            if ($volumeBuffer !== null && !empty($volumeBuffer['volume_valide']) && $volumeBuffer['volume_heures'] !== null) {
                $volume = (float) $volumeBuffer['volume_heures'];
            }
        }

        $certification = Database::fetch(
            'SELECT c.numero_fiche, c.intitule, c.source,
                (SELECT d.millesime FROM reac_document d WHERE d.numero_fiche = c.numero_fiche AND d.statut = \'parse\' ORDER BY d.id DESC LIMIT 1) AS millesime
         FROM rncp_certification c WHERE c.numero_fiche = :c LIMIT 1',
            ['c' => $code]
        );
        if ($certification === null) {
            throw new \RuntimeException('Ce titre est inconnu du buffer.');
        }
        $estProgramme = (string) ($certification['source'] ?? 'rncp') === 'education_nationale';

        $plan = Pedagogie::certificationPlan($code);
        if ($plan === []) {
            throw new \RuntimeException('Aucune compétence pour ce titre.');
        }

        $labels = [];
        try {
            foreach (Database::fetchAll('SELECT id, name FROM board_labels') as $row) {
                $labels[mb_strtolower((string) $row['name'])] = (int) $row['id'];
            }
        } catch (\Throwable $ignored) {
            $labels = [];
        }

        $title = mb_substr((string) $certification['intitule'] . ' · ' . $label, 0, 150);
        $start = (string) ($wiz['start_date'] ?? '');
        $end = (string) ($wiz['end_date'] ?? '');
        $trainers = (array) ($wiz['trainers'] ?? []);
        $learners = (string) ($wiz['learners'] ?? '');

        $boardId = 0;
        Database::transaction(function () use ($title, $folderId, $code, $label, $start, $end, $plan, $certification, $volume, $trainers, $learners, $labels, $estProgramme, &$boardId): void {
            $position = (int) Database::fetchColumn('SELECT COALESCE(MAX(position), 0) + 1 FROM board_boards');
            $boardId = Database::insert('board_boards', [
                'folder_id'   => $folderId > 0 ? $folderId : null,
                'title'       => $title,
                'description' => '',
                'code_rncp'   => $code,
                'millesime'   => $certification['millesime'] ?? null,
                'position'    => $position,
            ]);

            Database::insert('board_columns', [
                'board_id' => $boardId,
                'title'    => 'À cadrer',
                'position' => 0,
                'is_done'  => 0,
            ]);
            $columnId = (int) Database::fetchColumn('SELECT id FROM board_columns WHERE board_id = :b ORDER BY position LIMIT 1', ['b' => $boardId]);

            Database::insert('board_sessions', [
                'board_id'   => $boardId,
                'code_rncp'  => $code,
                'label'      => $label,
                'start_date' => $start !== '' ? $start : null,
                'end_date'   => $end !== '' ? $end : null,
            ]);

            $doc = Database::fetch(
                "SELECT id FROM reac_document WHERE numero_fiche = :c AND statut = 'parse' ORDER BY id DESC LIMIT 1",
                ['c' => $code]
            );
            $docId = $doc !== null ? (int) $doc['id'] : 0;
            $codes = [];
            foreach ($plan as $item) {
                $numero = (int) $item['numero'];
                $codes[$numero] = 'CP' . str_pad((string) $numero, 2, '0', STR_PAD_LEFT);
            }

            $cards = [];
            foreach ($plan as $item) {
                $numero = (int) $item['numero'];
                $cardId = Database::insert('board_cards', [
                    'board_id'        => $boardId,
                    'column_id'       => $columnId,
                    'title'           => mb_substr((string) $item['label'], 0, 250),
                    'description'     => '',
                    'position'        => $numero,
                    'card_type'       => 'competence',
                    'competence_code' => $codes[$numero],
                ]);
                $cards[$numero] = $cardId;

                if ($estProgramme) {
                    $competenceId = (int) ($item['source_id'] ?? 0);
                    if ($competenceId > 0) {
                        foreach (Database::fetchAll(
                            "SELECT ordre, libelle FROM ref_checklist
                             WHERE competence_id = :c AND niveau_code = :n AND type = 'critere'
                             ORDER BY ordre, id",
                            ['c' => $competenceId, 'n' => $code]
                        ) as $critere) {
                            Database::insert('board_card_criteria', [
                                'card_id'  => $cardId,
                                'label'    => mb_substr((string) $critere['libelle'], 0, 500),
                                'position' => (int) $critere['ordre'],
                            ]);
                        }
                        foreach (Database::fetchAll(
                            "SELECT ordre, libelle FROM ref_checklist
                             WHERE competence_id = :c AND niveau_code = :n AND type = 'savoir_faire'
                             ORDER BY ordre, id",
                            ['c' => $competenceId, 'n' => $code]
                        ) as $sf) {
                            Database::insert('board_card_items', [
                                'card_id'   => $cardId,
                                'item_type' => 'savoir_faire',
                                'label'     => mb_substr((string) $sf['libelle'], 0, 1000),
                                'position'  => (int) $sf['ordre'],
                            ]);
                        }
                        foreach (Database::fetchAll(
                            "SELECT ordre, libelle FROM ref_checklist
                             WHERE competence_id = :c AND niveau_code = :n AND type = 'savoir'
                             ORDER BY ordre, id",
                            ['c' => $competenceId, 'n' => $code]
                        ) as $savoir) {
                            Database::insert('board_card_items', [
                                'card_id'   => $cardId,
                                'item_type' => 'savoir',
                                'label'     => mb_substr((string) $savoir['libelle'], 0, 1000),
                                'position'  => (int) $savoir['ordre'],
                            ]);
                        }
                    }
                } elseif ($docId > 0) {
                    $competence = Database::fetch(
                        'SELECT id FROM reac_competence WHERE reac_document_id = :d AND numero = :n LIMIT 1',
                        ['d' => $docId, 'n' => $numero]
                    );
                    if ($competence !== null) {
                        $competenceId = (int) $competence['id'];
                        foreach (Database::fetchAll('SELECT ordre, libelle FROM reac_critere WHERE reac_competence_id = :c ORDER BY ordre, id', ['c' => $competenceId]) as $critere) {
                            Database::insert('board_card_criteria', [
                                'card_id'  => $cardId,
                                'label'    => mb_substr((string) $critere['libelle'], 0, 500),
                                'position' => (int) $critere['ordre'],
                            ]);
                        }
                        foreach (Database::fetchAll('SELECT ordre, libelle FROM reac_savoir_faire WHERE reac_competence_id = :c ORDER BY ordre, id', ['c' => $competenceId]) as $sf) {
                            Database::insert('board_card_items', [
                                'card_id'   => $cardId,
                                'item_type' => 'savoir_faire',
                                'label'     => mb_substr((string) $sf['libelle'], 0, 1000),
                                'position'  => (int) $sf['ordre'],
                            ]);
                        }
                        foreach (Database::fetchAll('SELECT ordre, libelle FROM reac_savoir WHERE reac_competence_id = :c ORDER BY ordre, id', ['c' => $competenceId]) as $savoir) {
                            Database::insert('board_card_items', [
                                'card_id'   => $cardId,
                                'item_type' => 'savoir',
                                'label'     => mb_substr((string) $savoir['libelle'], 0, 1000),
                                'position'  => (int) $savoir['ordre'],
                            ]);
                        }
                    }
                }

                foreach ((array) ($item['labels'] ?? []) as $etiquette) {
                    $key = mb_strtolower($etiquette);
                    if (!isset($labels[$key])) {
                        $labels[$key] = Database::insert('board_labels', ['name' => mb_substr($etiquette, 0, 60), 'color' => '#64748b']);
                    }
                    Database::insert('board_card_labels', ['card_id' => $cardId, 'label_id' => $labels[$key]]);
                }
            }

            if ($volume !== null) {
                Pedagogie::saveVolumes($boardId, (float) $volume, 'reac', true);
            }

            foreach ($trainers as $numero => $assignment) {
                if (!isset($cards[(int) $numero])) {
                    continue;
                }
                Database::insert('board_card_trainers', [
                    'card_id' => $cards[(int) $numero],
                    'user_id' => (int) $assignment['user_id'],
                    'role'    => (string) $assignment['role'],
                ]);
                $etiquettes = [];
                foreach ($plan as $item) {
                    if ((int) $item['numero'] === (int) $numero) {
                        $etiquettes = (array) $item['labels'];
                    }
                }
                foreach ($etiquettes as $etiquette) {
                    try {
                        Database::run(
                            'INSERT IGNORE INTO board_trainer_labels (user_id, label) VALUES (:u, :l)',
                            ['u' => (int) $assignment['user_id'], 'l' => mb_substr($etiquette, 0, 128)]
                        );
                    } catch (\Throwable $ignored) {
                        // Table absente : le rattachement se fera a la main.
                    }
                }
            }

            foreach (preg_split('/\R/u', $learners) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $parts = preg_split('/\s+/u', $line);
                $lastName = count($parts) > 1 ? array_pop($parts) : $line;
                $firstName = count($parts) > 0 ? implode(' ', $parts) : '';
                Database::insert('board_students', [
                    'board_id'   => $boardId,
                    'first_name' => mb_substr($firstName, 0, 80),
                    'last_name'  => mb_substr($lastName, 0, 80),
                    'email'      => null,
                    'active'     => 1,
                ]);
            }
        });

        return $boardId;
    }

    public function deploiement(): never
    {
        App::requireAdmin();

        $report = null;
        if (Request::method() === 'POST') {
            $this->verifyCsrf();
            if (!function_exists('shell_exec')) {
                $report = 'shell_exec est desactive sur ce serveur : le deploiement doit se faire en SSH.';
            } else {
                $command = 'cd ' . escapeshellarg(BASE_PATH) . ' && git rev-parse --abbrev-ref HEAD && git pull --ff-only 2>&1';
                $report = trim((string) @shell_exec($command . ' 2>&1'));
                if ($report === '') {
                    $report = 'Aucune sortie : git est peut-etre introuvable pour PHP.';
                }
            }
        }

        $branch = '';
        $commit = '';
        $committedAt = '';
        if (function_exists('shell_exec')) {
            $dir = escapeshellarg(BASE_PATH);
            $branch = trim((string) @shell_exec('cd ' . $dir . ' && git rev-parse --abbrev-ref HEAD 2>/dev/null'));
            $commit = trim((string) @shell_exec('cd ' . $dir . ' && git log -1 --pretty=format:"%h" 2>/dev/null'));
            $committedAt = trim((string) @shell_exec('cd ' . $dir . ' && git log -1 --pretty=format:"%ad" --date=format:"%d/%m/%Y %H:%M" 2>/dev/null'));
        }

        $journalPath = BASE_PATH . '/CHANGELOG.md';
        $readmePath = BASE_PATH . '/README.md';
        $journal = is_readable($journalPath) ? (string) @file_get_contents($journalPath) : '';
        $readme = is_readable($readmePath) ? (string) @file_get_contents($readmePath) : '';
        $journal = mb_substr($journal, 0, 40000);
        $readme = mb_substr($readme, 0, 40000);

        \App\Core\Response::view('admin/deploiement', [
            'layout'        => null,
            'isAdmin'       => true,
            'canCreate'     => true,
            'tab'           => 'deploiement',
            'version'       => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
            'branch'        => $branch,
            'commit'        => $commit,
            'committedAt'   => $committedAt,
            'installedAt'   => @filemtime(BASE_PATH . '/version.txt') ?: null,
            'schemaVersion' => Schema::version(),
            'report'        => $report,
            'journal'       => $journal,
            'journalAt'     => is_readable($journalPath) ? (@filemtime($journalPath) ?: null) : null,
            'readme'        => $readme,
            'readmeAt'      => is_readable($readmePath) ? (@filemtime($readmePath) ?: null) : null,
            'flashes'       => Session::takeFlashes(),
        ]);
    }

    public function maintenance(string $sub = ''): never
    {
        App::requireAdmin();

        if ($sub === 'backup') {
            $this->backup();
        }
        if ($sub === 'restore') {
            $this->restore();
        }
        if ($sub === 'schema') {
            $this->installSchema();
        }

        $this->renderAdminPage('maintenance', [
            'backupDir'     => Config::get('app.upload_dir'),
            'schemaStatus'  => Schema::status(),
            'schemaVersion' => Schema::version(),
            'schemaCurrent' => Schema::fingerprint(),
        ]);
    }

    // -----------------------------------------------------------------
    // Maintenance : sauvegarde et restauration SQL
    // -----------------------------------------------------------------

    private function installSchema(): never
    {
        if (Request::method() !== 'POST') {
            throw new \App\Core\HttpException(405, 'Méthode non autorisée.');
        }
        $this->verifyCsrf();
        if (!Request::bool('backup_confirmed')) {
            $this->flash('error', 'Confirmez avoir effectué une sauvegarde avant de mettre le schéma à jour.');
            $this->redirect('/admin/maintenance');
        }
        try {
            $count = Schema::install();
            $this->flash('success', $count === 0
                ? 'Le schéma est déjà à jour.'
                : $count . ' instruction(s) appliquée(s).');
        } catch (\Throwable $exception) {
            \App\Core\ErrorHandler::log($exception);
            $this->flash('error', 'Mise à jour du schéma interrompue : ' . $exception->getMessage());
        }
        $this->redirect('/admin/maintenance');
    }

    /** Télécharge un dump complet (structure + données). */
    public function backup(): never
    {
        App::requireAdmin();

        $sql = self::dump();

        // Copie de sécurité dans storage/backups si le dossier est accessible.
        $dir = STORAGE_PATH . '/backups';
        if (is_dir($dir) || @mkdir($dir, 0o775, true)) {
            @file_put_contents($dir . '/' . \App\Support\Str::exportName('sauvegarde', 'sql'), $sql);
        }

        \App\Core\Response::download($sql, \App\Support\Str::exportName('kanban-sauvegarde', 'sql'), 'application/sql');
    }

    /** Restaure une sauvegarde .sql déposée par l'administrateur. */
    public function restore(): never
    {
        App::requireAdmin();
        $this->verifyCsrf();

        $file = $_FILES['backup'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->flash('error', 'Aucun fichier de sauvegarde reçu.');
            $this->redirect('/admin/maintenance');
        }

        $maxSize = (int) Config::get('app.max_upload', 10 * 1024 * 1024);
        if ((int) $file['size'] > $maxSize * 20) {
            $this->flash('error', 'Fichier trop volumineux pour une restauration en ligne.');
            $this->redirect('/admin/maintenance');
        }

        $temporary = (string) $file['tmp_name'];
        if (!is_uploaded_file($temporary)) {
            $this->flash('error', 'Téléversement invalide.');
            $this->redirect('/admin/maintenance');
        }

        try {
            $statements = Database::runSqlFile($temporary);
            $this->flash('success', "Restauration terminée ($statements instructions exécutées).");
        } catch (\Throwable $e) {
            $this->flash('error', 'Échec de la restauration : ' . $e->getMessage());
        }

        $this->redirect('/admin/maintenance');
    }

    /** Génère le dump SQL complet, sans dépendre de mysqldump. */
    public static function dump(): string
    {
        $pdo = Database::pdo();
        $prefix = (string) Config::get('db.prefix', '');

        $tables = array_map(
            static fn(array $row): string => (string) reset($row),
            $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_NUM)
        );

        $out = "-- Sauvegarde Kanban — " . now() . "\n";
        $out .= "-- Base : " . Config::get('db.database', '') . "\n";
        $out .= "-- Généré par l'application (aucune dépendance externe)\n\n";
        $out .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $table) {
            $create = Database::fetch("SHOW CREATE TABLE `$table`");
            $ddl = $create['Create Table'] ?? ($create['Create View'] ?? '');
            $out .= "DROP TABLE IF EXISTS `$table`;\n" . $ddl . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(\PDO::FETCH_ASSOC);
            if ($rows === []) {
                continue;
            }
            $columns = array_keys($rows[0]);
            $columnList = '`' . implode('`, `', $columns) . '`';

            // Insertion par lots de 100 lignes pour rester lisible.
            foreach (array_chunk($rows, 100) as $chunk) {
                $values = [];
                foreach ($chunk as $row) {
                    $encoded = array_map(
                        static fn(mixed $value): string => $value === null
                            ? 'NULL'
                            : $pdo->quote((string) $value),
                        $row
                    );
                    $values[] = '(' . implode(', ', $encoded) . ')';
                }
                $out .= "INSERT INTO `$table` ($columnList) VALUES\n" . implode(",\n", $values) . ";\n";
            }
            $out .= "\n";
        }

        $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        return $out;
    }
}
