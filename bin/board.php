#!/usr/bin/env php
<?php
declare(strict_types=1);

/*
 * KompBoard — ligne de commande.
 *
 *   php bin/board.php check
 *   php bin/board.php install
 *   php bin/board.php demo [--force]
 *   php bin/board.php create-admin email motdepasse [prenom] [nom]
 */

$base = dirname(__DIR__);
$configFile = null;
foreach ([$base . '/config/config.php', $base . '/config.php'] as $candidate) {
    if (is_file($candidate)) {
        $configFile = $candidate;
        break;
    }
}
if ($configFile === null) {
    fwrite(STDERR, "Configuration introuvable : attendu config/config.php ou config.php a la racine de " . $base . "\n");
    exit(1);
}
$config = require $configFile;
if (!is_array($config)) {
    fwrite(STDERR, 'Le fichier de configuration ne renvoie pas un tableau : ' . $configFile . "\n");
    exit(1);
}
$db = $config['db'] ?? $config['database'] ?? [];
if (!is_array($db)) {
    $db = [];
}
$dbName = (string) ($db['name'] ?? $db['database'] ?? $db['dbname'] ?? '');
$dbUser = (string) ($db['user'] ?? $db['username'] ?? $db['login'] ?? '');
$dbPass = (string) ($db['pass'] ?? $db['password'] ?? $db['passwd'] ?? '');

if ($dbName === '' || $dbUser === '') {
    fwrite(STDERR, 'Identifiants MySQL absents dans ' . $configFile . "\n");
    fwrite(STDERR, 'Cles presentes dans db : ' . ($db === [] ? 'aucune' : implode(', ', array_keys($db))) . "\n");
    fwrite(STDERR, "Attendu : name (ou database), user (ou username), pass (ou password).\n");
    exit(1);
}

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'] ?? 'localhost', (int) ($db['port'] ?? 3306), $dbName, $db['charset'] ?? 'utf8mb4'),
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (Throwable $e) {
    fwrite(STDERR, 'Connexion impossible pour ' . $dbUser . '@' . ($db['host'] ?? 'localhost') . ' sur ' . $dbName . ' : ' . $e->getMessage() . "\n");
    exit(1);
}

function kb_objects(string $sql): array
{
    $out = [];
    if (preg_match_all('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`?([a-zA-Z0-9_]+)`?/i', $sql, $m)) {
        foreach ($m[1] as $n) { $out[$n] = 'table'; }
    }
    if (preg_match_all('/CREATE\s+(?:OR\s+REPLACE\s+)?VIEW\s+`?([a-zA-Z0-9_]+)`?/i', $sql, $m)) {
        foreach ($m[1] as $n) { $out[$n] = 'vue'; }
    }
    return $out;
}

/**
 * Decoupe un fichier SQL en instructions, sans couper a l'interieur
 * d'une chaine ni dans un commentaire.
 */
function kb_statements(string $sql): array
{
    $statements = [];
    $current = '';
    $length = strlen($sql);
    $inSingle = false;
    $inDouble = false;

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';

        if (!$inSingle && !$inDouble) {
            if ($char === '-' && $next === '-') {
                while ($i < $length && $sql[$i] !== "\n") { $i++; }
                $current .= "\n";
                continue;
            }
            if ($char === '/' && $next === '*') {
                $i += 2;
                while ($i + 1 < $length && !($sql[$i] === '*' && $sql[$i + 1] === '/')) { $i++; }
                $i++;
                $current .= "\n";
                continue;
            }
            if ($char === ';') {
                $statement = trim($current);
                if ($statement !== '') { $statements[] = $statement; }
                $current = '';
                continue;
            }
            if ($char === "'") { $inSingle = true; }
            elseif ($char === '"') { $inDouble = true; }
            $current .= $char;
            continue;
        }

        if ($char === '\\') { $current .= $char . $next; $i++; continue; }
        if ($inSingle && $char === "'") {
            if ($next === "'") { $current .= "''"; $i++; continue; }
            $inSingle = false;
        } elseif ($inDouble && $char === '"') {
            if ($next === '"') { $current .= '""'; $i++; continue; }
            $inDouble = false;
        }
        $current .= $char;
    }

    $statement = trim($current);
    if ($statement !== '') { $statements[] = $statement; }
    return $statements;
}

$files = glob($base . '/schema/*.sql') ?: [];
sort($files);
$existing = array_flip(array_merge(
    $pdo->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN) ?: [],
    $pdo->query('SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN) ?: []
));

$command = $argv[1] ?? 'check';

if ($command === 'check' || $command === 'install') {
    $missingTotal = 0;
    foreach ($files as $file) {
        $sql = (string) file_get_contents($file);
        $objects = kb_objects($sql);
        $missing = [];
        foreach ($objects as $name => $kind) {
            if (!str_starts_with($name, 'board_')) {
                fwrite(STDERR, basename($file) . ' : objet hors prefixe board_ (' . $name . ")\n");
                exit(2);
            }
            if (!isset($existing[$name])) { $missing[] = $name; }
        }
        $missingTotal += count($missing);
        printf("%-28s %2d objets  %s\n", basename($file), count($objects), $missing === [] ? 'a jour' : 'manquants : ' . implode(', ', $missing));
        if ($command === 'install' && $missing !== []) {
            foreach (kb_statements($sql) as $statement) {
                try { $pdo->exec($statement); }
                catch (Throwable $e) { fwrite(STDERR, 'Echec dans ' . basename($file) . ' : ' . $e->getMessage() . "\n"); exit(3); }
            }
            echo "  applique\n";
        }
    }
    if ($missingTotal === 0) { echo "Schema complet.\n"; }
    exit(0);
}

if ($command === 'demo') {
    $file = $base . '/database/demo-board.sql';
    if (!is_file($file)) { fwrite(STDERR, "database/demo-board.sql introuvable\n"); exit(1); }
    $force = in_array('--force', array_slice($argv, 2), true);
    $boards = (int) $pdo->query('SELECT COUNT(*) FROM board_boards')->fetchColumn();
    if ($boards > 0 && !$force) {
        fwrite(STDERR, 'Des donnees existent deja (' . $boards . " tableau(x)).\n");
        fwrite(STDERR, "Relancez avec --force pour vider les tables board_ et recharger le jeu complet.\n");
        exit(4);
    }
    if ($force) {
        $order = ['board_validations', 'board_session_log_competences', 'board_sessions_log',
            'board_card_members', 'board_card_labels', 'board_card_criteria', 'board_card_items',
            'board_apprenants', 'board_labels', 'board_cards', 'board_columns', 'board_boards',
            'board_folders', 'board_users'];
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($order as $table) {
            $exists = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $table . "'")->fetchColumn();
            if ($exists === 1) { $pdo->exec('DELETE FROM `' . $table . '`'); }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        echo "Tables board_ videes.\n";
    }
    $count = 0;
    foreach (kb_statements((string) file_get_contents($file)) as $statement) {
        try { $pdo->exec($statement); $count++; }
        catch (Throwable $e) {
            fwrite(STDERR, 'Echec du jeu de demonstration : ' . $e->getMessage() . "\n");
            fwrite(STDERR, 'Instruction : ' . substr($statement, 0, 160) . "\n");
            exit(3);
        }
    }
    echo 'Jeu de demonstration charge : ' . $count . " instruction(s).\n";
    echo "Comptes de demonstration : admin@kompboard.test et deux professeurs (mot de passe demo).\n";
    exit(0);
}

if ($command === 'create-admin') {
    $email = $argv[2] ?? '';
    $password = $argv[3] ?? '';
    $firstName = $argv[4] ?? 'Admin';
    $lastName = $argv[5] ?? 'KompBoard';
    if ($email === '' || strlen($password) < 10) {
        fwrite(STDERR, "Usage : php bin/board.php create-admin email motdepasse [prenom] [nom]\n");
        exit(1);
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO board_users (email, password_hash, first_name, last_name, role, active) VALUES (?, ?, ?, ?, \'admin\', 1)');
    $stmt->execute([$email, $hash, $firstName, $lastName]);
    echo 'Compte administrateur cree : ' . $email . "\n";
    exit(0);
}

fwrite(STDERR, "Commandes : check, install, demo [--force], create-admin\n");
exit(1);
