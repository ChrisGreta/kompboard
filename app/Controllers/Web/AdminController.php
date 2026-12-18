<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\App;
use App\Core\Config;
use App\Core\Database;
use App\Core\Schema;
use App\Core\Request;
use App\Models\Board;
use App\Models\Folder;
use App\Models\User;

/** Administration : dossiers, tableaux, utilisateurs, maintenance. */
final class AdminController extends BaseController
{
    public function index(): never
    {
        $user = App::requireAdmin();
        $this->listUsers($user);
    }

    public function folders(): never
    {
        App::requireAdmin();
        $this->redirect('/admin');
    }

    public function boards(): never
    {
        App::requireAdmin();
        $this->redirect('/');
    }

    public function users(): never
    {
        $user = App::requireAdmin();
        $this->listUsers($user);
    }

    /** Etat du depot et de la version installee. */
    public function deploiement(): never
    {
        App::requireAdmin();

        $branch = '';
        $commit = '';
        $committedAt = '';
        if (function_exists('shell_exec')) {
            $dir = escapeshellarg(BASE_PATH);
            $branch = trim((string) @shell_exec('cd ' . $dir . ' && git rev-parse --abbrev-ref HEAD 2>/dev/null'));
            $commit = trim((string) @shell_exec('cd ' . $dir . ' && git log -1 --pretty=format:"%h" 2>/dev/null'));
            $committedAt = trim((string) @shell_exec('cd ' . $dir . ' && git log -1 --pretty=format:"%ad" --date=format:"%d/%m/%Y %H:%M" 2>/dev/null'));
        }

        \App\Core\Response::view('admin/deploiement', [
            'layout'        => null,
            'isAdmin'       => true,
            'version'       => trim((string) @file_get_contents(BASE_PATH . '/version.txt')),
            'branch'        => $branch,
            'commit'        => $commit,
            'committedAt'   => $committedAt,
            'installedAt'   => @filemtime(BASE_PATH . '/version.txt') ?: null,
            'schemaVersion' => Schema::version(),
            'deployUrl'     => url('/public/deploy.php'),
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

        $this->render('admin/maintenance', [
            'pageTitle' => 'Maintenance',
            'activeNav' => 'admin',
            'tab'       => 'maintenance',
            'backupDir' => Config::get('app.upload_dir'),
            'schemaStatus'  => Schema::status(),
            'schemaVersion' => Schema::version(),
            'schemaCurrent' => Schema::fingerprint(),
        ]);
    }

    // -----------------------------------------------------------------
    // Onglet Dossiers
    // -----------------------------------------------------------------
    private function listFolders(array $user): never
    {
        $folders = Folder::listFor($user);
        foreach ($folders as &$folder) {
            $folder['board_count'] = Folder::boardsCount((int) $folder['id']);
        }
        unset($folder);

        $this->render('admin/folders', [
            'pageTitle'  => 'Administration',
            'activeNav'  => 'admin',
            'pageScripts'=> ['admin.js'],
            'tab'        => 'folders',
            'folders'    => $folders,
        ]);
    }

    // -----------------------------------------------------------------
    // Onglet Tableaux
    // -----------------------------------------------------------------
    private function listBoards(array $user): never
    {
        $boards = Board::listFor($user, true);

        $this->render('admin/boards', [
            'pageTitle' => 'Tableaux',
            'activeNav' => 'admin',
            'pageScripts' => ['admin.js'],
            'tab'       => 'boards',
            'boards'    => $boards,
        ]);
    }

    // -----------------------------------------------------------------
    // Onglet Utilisateurs
    // -----------------------------------------------------------------
    private function listUsers(array $user): never
    {
        $users = Database::fetchAll(
            'SELECT id, email, first_name, last_name, role, active, last_login_at
             FROM board_users
             ORDER BY role, last_name, first_name'
        );

        \App\Core\Response::view('admin/users', [
            'layout'  => null,
            'isAdmin' => true,
            'users'   => $users,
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
