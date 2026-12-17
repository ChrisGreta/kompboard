#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * KompBoard — ligne de commande.
 *   php bin/board.php check
 *   php bin/board.php install
 *   php bin/board.php create-admin email motdepasse [prenom] [nom]
 */

$base = dirname(__DIR__);
$configFile = $base . '/config/config.php';
if (!is_file($configFile)) { fwrite(STDERR, "config/config.php introuvable\n"); exit(1); }
$config = require $configFile;
$db = $config['db'] ?? [];
$dbName = (string) ($db['name'] ?? $db['database'] ?? '');
$dbUser = (string) ($db['user'] ?? $db['username'] ?? '');
$dbPass = (string) ($db['pass'] ?? $db['password'] ?? '');

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'] ?? 'localhost', (int) ($db['port'] ?? 3306), $dbName, $db['charset'] ?? 'utf8mb4'),
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (Throwable $e) {
    fwrite(STDERR, 'Connexion impossible : ' . $e->getMessage() . "\n");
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

function kb_statements(string $sql): array
{
    $lines = preg_split("/\R/", $sql) ?: [];
    $keep = [];
    foreach ($lines as $line) {
        $t = ltrim($line);
        if ($t === '' || str_starts_with($t, '--')) { continue; }
        $keep[] = $line;
    }
    $out = [];
    foreach (explode(";", implode("\n", $keep)) as $chunk) {
        $chunk = trim($chunk);
        if ($chunk !== '') { $out[] = $chunk; }
    }
    return $out;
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
    $stmt = $pdo->prepare('INSERT INTO board_users (email, password_hash, first_name, last_name, role, active) VALUES (?, ?, ?, ?, ?, 1)');
    $stmt->execute([$email, $hash, $firstName, $lastName, 'admin']);
    echo "Compte administrateur cree : " . $email . "\n";
    exit(0);
}

fwrite(STDERR, "Commandes : check, install, create-admin\n");
exit(1);
