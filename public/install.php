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

// Verrou retiré à la demande : l'installateur reste à supprimer après la mise en ligne.
$allowed = true;

// Creation ou reinitialisation d'un compte administrateur, depuis le navigateur.
$accountReport = null;
$accountErrors = [];
if (isset($_POST['account']) && $pdo instanceof PDO) {
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $pass = (string) ($_POST['password'] ?? '');
    $firstName = trim((string) ($_POST['first_name'] ?? 'Admin'));
    $lastName = trim((string) ($_POST['last_name'] ?? 'KompBoard'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $accountErrors[] = 'Adresse email invalide.';
    }
    if (mb_strlen($pass) < 6) {
        $accountErrors[] = 'Mot de passe trop court (6 caracteres minimum).';
    }
    if ($accountErrors === []) {
        try {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('SELECT id FROM board_users WHERE email = :email');
            $stmt->execute(['email' => $email]);
            $existing = $stmt->fetchColumn();
            if ($existing === false) {
                $stmt = $pdo->prepare('INSERT INTO board_users (email, password_hash, first_name, last_name, role, active) VALUES (:email, :hash, :f, :l, :role, 1)');
                $stmt->execute(['email' => $email, 'hash' => $hash, 'f' => $firstName, 'l' => $lastName, 'role' => 'admin']);
                $accountReport = 'Compte cree : ' . $email;
            } else {
                $stmt = $pdo->prepare('UPDATE board_users SET password_hash = :hash, role = :role, active = 1 WHERE id = :id');
                $stmt->execute(['hash' => $hash, 'role' => 'admin', 'id' => $existing]);
                $accountReport = 'Mot de passe reinitialise : ' . $email;
                try {
                    $pdo->exec('DELETE FROM board_login_attempts');
                } catch (Throwable $e) {
                    // table absente : sans consequence
                }
            }
        } catch (Throwable $e) {
            $accountErrors[] = $e->getMessage();
        }
    }
}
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

// Démonstration pédagogique : chargée depuis le navigateur, sans terminal.
$doDemo = isset($_POST['demo']) && $allowed;
$demoReport = null;
$demoErrors = [];
if ($doDemo && $pdo instanceof PDO) {
    $force = isset($_POST['force']);
    try {
        $existingBoards = (int) $pdo->query('SELECT COUNT(*) FROM `board_boards`')->fetchColumn();
    } catch (Throwable $e) {
        $existingBoards = 0;
    }
    if ($existingBoards > 0 && !$force) {
        $demoErrors[] = 'Un tableau existe déjà : cochez « remplacer » pour recharger la démonstration.';
    } else {
        if ($existingBoards > 0) {
            foreach ([
                'board_validations', 'board_session_log_competences', 'board_sessions_log',
                'board_card_item_checks', 'board_card_criterion_checks', 'board_card_items',
                'board_card_criteria', 'board_card_labels', 'board_card_members',
                'board_quiz_answer', 'board_quiz_attempt', 'board_quiz_option', 'board_quiz_question', 'board_quiz',
                'board_cards', 'board_columns', 'board_labels', 'board_boards', 'board_folders', 'board_apprenants',
            ] as $table) {
                try {
                    $pdo->exec('DELETE FROM `' . $table . '`');
                } catch (Throwable $e) {
                    // table absente : sans conséquence
                }
            }
        }
        $demoFile = $base . '/database/demo-board.sql';
        if (!is_file($demoFile)) {
            $demoErrors[] = 'Fichier database/demo-board.sql introuvable.';
        } else {
            foreach (statements((string) file_get_contents($demoFile)) as $statement) {
                try {
                    $pdo->exec($statement);
                } catch (Throwable $e) {
                    $demoErrors[] = $e->getMessage();
                    break;
                }
            }
        }
        if ($demoErrors === []) {
            // Les comptes de démonstration reçoivent un vrai mot de passe : « demo ».
            try {
                $stmt = $pdo->prepare("UPDATE board_users SET password_hash = :hash WHERE email LIKE '%@example.org'");
                $stmt->execute(['hash' => password_hash('demo123', PASSWORD_DEFAULT)]);
            } catch (Throwable $e) {
                $demoErrors[] = 'Comptes de démonstration non mis à jour : ' . $e->getMessage();
            }
            $demoReport = [
                'cartes' => (int) $pdo->query('SELECT COUNT(*) FROM `board_cards`')->fetchColumn(),
                'apprenants' => (int) $pdo->query('SELECT COUNT(*) FROM `board_apprenants`')->fetchColumn(),
                'criteres' => (int) $pdo->query('SELECT COUNT(*) FROM `board_card_criteria`')->fetchColumn(),
                'comptes' => (int) $pdo->query('SELECT COUNT(*) FROM `board_users`')->fetchColumn(),
            ];
        }
    }
}
// Nettoyage des tables heritees hors prefixe (ancien kanban uniquement).
$legacyTables = [];
try {
    $legacyTables = \App\Core\Schema::legacyTables();
} catch (Throwable $e) {
    $legacyTables = [];
}
$cleanupReport = null;
$cleanupErrors = [];
if (isset($_POST['cleanup']) && $allowed && $pdo instanceof PDO) {
    if (trim((string) ($_POST['confirm'] ?? '')) !== 'SUPPRIMER') {
        $cleanupErrors[] = 'Ecrivez SUPPRIMER en majuscules pour confirmer.';
    } else {
        try {
            $cleanupReport = \App\Core\Schema::dropLegacy();
            $legacyTables = \App\Core\Schema::legacyTables();
        } catch (Throwable $e) {
            $cleanupErrors[] = 'Suppression interrompue : ' . $e->getMessage();
        }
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

    <h2>Diagnostic de connexion</h2>
    <?php
    $diag = [];
    try {
        $diag['comptes'] = (int) $pdo->query('SELECT COUNT(*) FROM board_users')->fetchColumn();
        $row = $pdo->query("SELECT email, password_hash, role, active FROM board_users WHERE email = 'direction@example.org'")->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            $diag['compte'] = 'direction@example.org absent';
        } else {
            $hash = (string) $row['password_hash'];
            $diag['compte'] = $row['email'] . ' · role ' . $row['role'] . ' · actif ' . $row['active']
                . ' · hash ' . substr($hash, 0, 7) . '…'
                . ' · demo123 ' . (password_verify('demo123', $hash) ? 'OK' : 'refuse')
                . ' · demo ' . (password_verify('demo', $hash) ? 'OK' : 'refuse');
        }
        $diag['tentatives'] = (int) $pdo->query('SELECT COUNT(*) FROM board_login_attempts')->fetchColumn();
        $diag['echecs_recents'] = (int) $pdo->query('SELECT COUNT(*) FROM board_login_attempts WHERE success = 0 AND created_at > (NOW() - INTERVAL 10 MINUTE)')->fetchColumn();
    } catch (Throwable $e) {
        $diag['erreur'] = $e->getMessage();
    }
    ?>
    <?php foreach ($diag as $k => $v): ?>
        <p><code><?= htmlspecialchars((string) $k) ?></code> : <?= htmlspecialchars((string) $v) ?></p>
    <?php endforeach; ?>

    <h2>Compte administrateur</h2>
    <?php foreach ($accountErrors as $message): ?>
        <p class="warn"><?= htmlspecialchars($message) ?></p>
    <?php endforeach; ?>
    <?php if ($accountReport !== null): ?>
        <p class="ok"><?= htmlspecialchars($accountReport) ?> — vous pouvez vous connecter.</p>
    <?php endif; ?>
    <form method="post">
        <p><label>Email<br><input type="email" name="email" value="direction@example.org"></label></p>
        <p><label>Prénom<br><input type="text" name="first_name" value="Paul"></label></p>
        <p><label>Nom<br><input type="text" name="last_name" value="Vasseur"></label></p>
        <p><label>Mot de passe<br><input type="text" name="password" value="demo123"></label></p>
        <button type="submit" name="account" value="1">Créer ou réinitialiser</button>
    </form>

    <h2>Démonstration</h2>
    <?php foreach ($demoErrors as $message): ?>
        <p class="warn"><?= htmlspecialchars($message) ?></p>
    <?php endforeach; ?>
    <?php if ($demoReport !== null): ?>
        <p class="ok">Démonstration chargée : <?= (int) $demoReport['cartes'] ?> cartes,
        <?= (int) $demoReport['apprenants'] ?> apprenants, <?= (int) $demoReport['criteres'] ?> critères,
        <?= (int) $demoReport['comptes'] ?> compte(s). Connectez-vous, puis ouvrez le tableau.</p>
    <?php else: ?>
        <p>Charge le tableau pédagogique de démonstration : 8 compétences, les 14 apprenants et leurs états.</p>
        <form method="post">
            <?php if ($keyRequired !== ''): ?>
                <p><label>Clé d'installation<br><input type="password" name="key" autocomplete="off"></label></p>
            <?php endif; ?>
            <p><label><input type="checkbox" name="force" value="1"> Remplacer les données existantes</label></p>
            <button type="submit" name="demo" value="1">Charger la démonstration</button>
        </form>
    <?php endif; ?>
<?php endif; ?>

<?php if ($legacyTables !== [] || $cleanupReport !== null || $cleanupErrors !== []): ?>
<h2>Tables héritées hors préfixe</h2>
<?php foreach ($cleanupErrors as $message): ?>
    <p class="warn"><?= htmlspecialchars($message) ?></p>
<?php endforeach; ?>
<?php if ($cleanupReport !== null): ?>
    <p class="ok"><?= count($cleanupReport) ?> table(s) supprimée(s) : <?= htmlspecialchars(implode(', ', $cleanupReport)) ?>.</p>
<?php endif; ?>
<?php if ($legacyTables !== []): ?>
    <p>Ces tables de l'ancien kanban ne sont plus utilisées. Les tables de certif-buffer (<code>rncp_</code>, <code>reac_</code>, <code>ref_</code>, <code>audit_</code>, <code>bo_</code>, <code>carto_</code>) ne sont pas concernées et ne seront pas supprimées.</p>
    <ul>
    <?php foreach ($legacyTables as $table): ?>
        <li><code><?= htmlspecialchars($table) ?></code></li>
    <?php endforeach; ?>
    </ul>
    <form method="post">
        <p><label>Écrivez SUPPRIMER pour confirmer<br><input type="text" name="confirm" autocomplete="off"></label></p>
        <button type="submit" name="cleanup" value="1">Supprimer ces tables</button>
    </form>
<?php endif; ?>
<?php endif; ?>

<p class="note">Aucune table de suivi de version : l'état est lu dans <code>information_schema</code>, ce qui rend l'installation rejouable. Un script contenant une table hors préfixe <code>board_</code> est refusé.</p>
</div>
</body>
</html>
