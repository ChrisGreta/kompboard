<?php
declare(strict_types=1);

// Déploiement manuel depuis le navigateur : git pull + état du dépôt.
// Protégé par un jeton lu dans la configuration (deploy.token) ou, à défaut,
// par le mot de passe de la base (db.pass) pour ne jamais rester ouvert.

$base = dirname(__DIR__);
$token = '';
$expected = '';

foreach (['/config/config.php', '/config.php'] as $candidate) {
    if (is_file($base . $candidate)) {
        $config = require $base . $candidate;
        if (is_array($config)) {
            $token = (string) ($config['deploy']['token'] ?? '');
            $expected = $token !== '' ? $token : (string) ($config['db']['pass'] ?? $config['db']['password'] ?? '');
        }
        break;
    }
}

$provided = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$ok = $expected !== '' && hash_equals($expected, $provided);

function run(string $cmd): array
{
    if (!function_exists('shell_exec')) {
        return ['', 'shell_exec indisponible'];
    }
    $out = shell_exec($cmd . ' 2>&1');
    return [(string) $out, null];
}

$report = '';
if ($ok && isset($_POST['pull'])) {
    [$out, $err] = run('cd ' . escapeshellarg($base) . ' && git rev-parse --abbrev-ref HEAD && git pull --ff-only');
    $report = $err ?? $out;
}

$branch = '';
$head = '';
$version = '';
if ($ok) {
    [$branch] = run('cd ' . escapeshellarg($base) . ' && git rev-parse --abbrev-ref HEAD');
    [$head] = run('cd ' . escapeshellarg($base) . ' && git log -1 --pretty=format:"%h %ad %s" --date=format:"%d/%m %H:%M"');
    $version = trim((string) @file_get_contents($base . '/version.txt'));
    $versionDate = @filemtime($base . '/version.txt');
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>KompBoard — déploiement</title>
<style>
body{font:15px/1.5 system-ui,sans-serif;background:#F7F7FA;color:#1F2937;padding:24px;max-width:720px;margin:0 auto}
h1{font-size:19px;color:#1B3A4B}
pre{background:#111827;color:#E5E7EB;padding:12px;border-radius:8px;overflow:auto;font-size:13px;white-space:pre-wrap}
button{background:#4904FD;color:#fff;border:0;border-radius:8px;padding:11px 18px;font-size:15px}
input{width:100%;padding:9px;border:1px solid #D1D5DB;border-radius:8px;font-size:15px}
.ok{color:#1E8E3E}.warn{color:#D93025}
</style>
</head>
<body>
<h1>Déploiement KompBoard</h1>
<?php if (!$ok): ?>
    <p>Jeton requis.</p>
    <form method="post">
        <p><input type="password" name="token" placeholder="Jeton de déploiement" autocomplete="off"></p>
        <button type="submit" name="pull" value="1">Déployer</button>
    </form>
<?php else: ?>
    <p>Version installée : <strong><?= htmlspecialchars($version !== '' ? $version : 'inconnue') ?></strong>
    <?php if ($versionDate): ?>· fichier du <?= date('d/m/Y H:i', (int) $versionDate) ?><?php endif; ?></p>
    <p>Branche <code><?= htmlspecialchars(trim($branch)) ?></code> · dernier commit <?= htmlspecialchars(trim($head)) ?></p>
    <form method="post">
        <input type="hidden" name="token" value="<?= htmlspecialchars($provided) ?>">
        <button type="submit" name="pull" value="1">Mettre à jour (git pull)</button>
    </form>
    <?php if ($report !== ''): ?>
        <h2>Résultat</h2>
        <pre><?= htmlspecialchars($report) ?></pre>
        <p class="ok">Rechargez la page pour voir la nouvelle version.</p>
    <?php endif; ?>
<?php endif; ?>
</body>
</html>
