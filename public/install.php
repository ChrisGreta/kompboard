<?php
declare(strict_types=1);

/**
 * KompBoard — installateur de schéma.
 *
 * Applique les fichiers schema/NNN_*.sql manquants, dans l'ordre.
 * Aucune table de suivi de version : l'état est déduit de la base elle-même.
 *
 * Sécurités :
 *  - ne s'exécute que si aucun compte n'existe, ou si la clé d'installation
 *    configurée (config['install']['key']) est fournie ;
 *  - n'accepte que les tables préfixées board_ ;
 *  - n'écrit rien sans validation explicite (bouton « Appliquer »).
 */

$base = dirname(__DIR__);
$configFile = $base . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration absente : config/config.php introuvable.');
}
$config = require $configFile;
$db = $config['db'] ?? [];
// La configuration o2switch nomme les cles name / user / pass ; on accepte aussi
// les formes database / username / password.
$dbName = (string) ($db['name'] ?? $db['database'] ?? '');
$dbUser = (string) ($db['user'] ?? $db['username'] ?? '');
$dbPass = (string) ($db['pass'] ?? $db['password'] ?? '');
$expectedPrefix = (string) ($db['prefix'] ?? 'board_');
if ($expectedPrefix === '') {
    $expectedPrefix = 'board_';
}

$pdo = null;
$connectError = null;
try {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'] ?? 'localhost', (int) ($db['port'] ?? 3306), $dbName, $db['charset'] ?? 'utf8mb4');
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    $connectError = $e->getMessage();
}

/** Objets attendus par un script : tables et vues. */
function expectedObjects(string $sql): array
{
    $objects = [];
    if (preg_match_all('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`?([a-zA-Z0-9_]+)`?/i', $sql, $m)) {
        foreach ($m[1] as $name) {
            $objects[$name] = 'table';
        }
    }
    if (preg_match_all('/CREATE\s+(?:OR\s+REPLACE\s+)?VIEW\s+`?([a-zA-Z0-9_]+)`?/i', $sql, $m)) {
        foreach ($m[1] as $name) {
            $objects[$name] = 'vue';
        }
    }
    return $objects;
}

/** Découpe un script en instructions, en ignorant les commentaires. */
function statements(string $sql): array
{
    $lines = preg_split('/\R/', $sql) ?: [];
    $clean = [];
    foreach ($lines as $line) {
        $trim = ltrim($line);
        if ($trim === '' || str_starts_with($trim, '--')) {
            continue;
        }
        $clean[] = $line;
    }
    $out = [];
    foreach (explode(';', implode("\n", $clean)) as $chunk) {
        $chunk = trim($chunk);
        if ($chunk !== '') {
            $out[] = $chunk;
        }
    }
    return $out;
}

$files = glob($base . '/schema/*.sql') ?: [];
sort($files);

$existing = [];
if ($pdo instanceof PDO) {
    $existing = array_merge(
        $pdo->query('SELECT TABLE_NAME AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN) ?: [],
        $pdo->query('SELECT TABLE_NAME AS n FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN) ?: []
    );
    $existing = array_flip($existing);
}

$report = [];
$missingTotal = 0;
foreach ($files as $file) {
    $sql = (string) file_get_contents($file);
    $objects = expectedObjects($sql);
    $missing = [];
    foreach ($objects as $name => $kind) {
        if (!str_starts_with($name, $expectedPrefix)) {
            $missing['ERREUR'] = $name;
            continue;
        }
        if (!isset($existing[$name])) {
            $missing[] = $name;
        }
    }
    $missingTotal += count(array_filter($missing, 'is_string'));
    $report[] = [
        'file' => basename($file),
        'objects' => count($objects),
        'missing' => $missing,
        'sql' => $sql,
    ];
}

$installed = false;
$errors = [];
$keyRequired = (string) ($config['install']['key'] ?? '');
$keyGiven = (string) ($_POST['key'] ?? '');
$hasUsers = false;
if ($pdo instanceof PDO) {
    try {
        $hasUsers = (bool) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('board_users','users')")->fetchColumn();
    } catch (Throwable $e) {
        $hasUsers = false;
    }
}

$allowed = ($keyRequired !== '' && hash_equals($keyRequired, $keyGiven)) || ($keyRequired === '' && !$hasUsers);
$doRun = isset($_POST['run']) && $allowed;

if ($doRun && $pdo instanceof PDO) {
    foreach ($report as $entry) {
        foreach (statements($entry['sql']) as $statement) {
            try {
                $pdo->exec($statement);
            } catch (Throwable $e) {
                $errors[] = $entry['file'] . ' : ' . $e->getMessage();
                break;
            }
        }
    }
    $installed = $errors === [];
    if ($installed) {
        @file_put_contents($base . '/storage/schema.version', (string) count($report));
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>KompBoard — installation</title>
<style>
body{font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#F7F7F9;color:#1B3A4B;margin:0;padding:36px 20px}
.wrap{max-width:820px;margin:0 auto;background:#fff;border:1px solid #E6E6EA;border-radius:12px;padding:24px}
h1{margin:0 0 4px;font-size:20px}
.sub{color:#6B7280;font-size:13px;margin-bottom:18px}
table{width:100%;border-collapse:collapse;font-size:13px;margin:12px 0}
th,td{text-align:left;padding:7px 8px;border-bottom:1px solid #EFEFF3}
.ok{color:#1E8E3E}.warn{color:#9A7B00}.err{color:#D93025}
code{background:#F4F5F7;padding:1px 5px;border-radius:4px;font-size:12px}
button{background:#4904FD;color:#fff;border:0;border-radius:8px;padding:9px 16px;font-size:13px;cursor:pointer}
input[type=password]{padding:8px;border:1px solid #DDDDE3;border-radius:8px;width:260px}
.note{font-size:12px;color:#6B7280;margin-top:14px}
</style>
</head>
<body>
<div class="wrap">
<h1>KompBoard · installation du schéma</h1>
<div class="sub"><?= count($files) ?> fichiers dans <code>schema/</code> · préfixe attendu <code>board_</code></div>

<?php if ($connectError !== null): ?>
    <p class="err">Connexion impossible : <?= htmlspecialchars($connectError) ?></p>
<?php elseif ($installed): ?>
    <p class="ok"><strong>Schéma appliqué.</strong> Vérifiez l'application, puis supprimez ce fichier.</p>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <p class="err">Certaines instructions ont échoué :</p>
    <ul class="err"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<table>
<thead><tr><th>Fichier</th><th>Objets</th><th>Manquants</th></tr></thead>
<tbody>
<?php foreach ($report as $entry): ?>
    <tr>
        <td><?= htmlspecialchars($entry['file']) ?></td>
        <td><?= (int) $entry['objects'] ?></td>
        <td>
        <?php if ($entry['missing'] === []): ?>
            <span class="ok">à jour</span>
        <?php else: ?>
            <span class="warn"><?= htmlspecialchars(implode(', ', $entry['missing'])) ?></span>
        <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
</tbody>
</table>

<?php if ($pdo instanceof PDO && $missingTotal > 0): ?>
<form method="post">
    <?php if ($keyRequired !== ''): ?>
        <p><label>Clé d'installation<br><input type="password" name="key" autocomplete="off"></label></p>
    <?php endif; ?>
    <button type="submit" name="run" value="1">Appliquer les scripts manquants</button>
</form>
<?php elseif ($pdo instanceof PDO): ?>
    <p class="ok">Aucun objet manquant.</p>
<?php endif; ?>

<p class="note">Aucune table de suivi de version : l'état est lu dans <code>information_schema</code>, ce qui rend l'installation rejouable. Un script contenant une table hors préfixe <code>board_</code> est refusé.</p>
</div>
</body>
</html>
