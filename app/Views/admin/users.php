<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Administration · KompBoard</title>
<style>
<?= \App\Core\View::partial('_navcss') ?>
.panel{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:16px}
.panel h2{margin:0 0 4px;font-size:16px;color:var(--marine)}
.panel p.sub2{margin:0 0 14px;font-size:13px;color:#6B7280}
table.t{width:100%;border-collapse:collapse;font-size:13px}
table.t th{text-align:left;background:#F9FAFB;color:#4B5563;font-size:11px;text-transform:uppercase;letter-spacing:.03em;padding:8px;border-bottom:1px solid #E5E7EB}
table.t td{padding:8px;border-bottom:1px solid #F3F4F6}
.tag{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;background:#EEF2FF;color:#3730A3}
.tag.on{background:#E7F6EC;color:#1E8E3E}
.tag.off{background:#FDECEA;color:#B3261E}
.vide{color:#6B7280;padding:12px 0}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => 'Administration',
    'navSub'    => 'Comptes de l’équipe pédagogique',
    'navActive' => 'admin',
    'isAdmin'   => $isAdmin ?? true,
]) ?>
<main>
<section class="panel">
    <h2>Chargés de formation</h2>
    <p class="sub2">Les administrateurs gèrent les formations ; les chargés de formation cochent les listes de contrôle.</p>
    <?php if ($users === []): ?>
        <p class="vide">Aucun compte enregistré.</p>
    <?php else: ?>
    <table class="t">
        <thead>
            <tr><th>Nom</th><th>Email</th><th>Rôle</th><th>État</th><th>Dernière connexion</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e(trim(((string) $u['first_name']) . ' ' . ((string) $u['last_name']))) ?></td>
                <td><?= e((string) $u['email']) ?></td>
                <td><span class="tag"><?= ($u['role'] ?? '') === 'admin' ? 'Administrateur' : 'Chargé de formation' ?></span></td>
                <td><span class="tag <?= (int) ($u['active'] ?? 0) === 1 ? 'on' : 'off' ?>"><?= (int) ($u['active'] ?? 0) === 1 ? 'Actif' : 'Inactif' ?></span></td>
                <td><?= e($u['last_login_at'] !== null && $u['last_login_at'] !== '' ? (string) $u['last_login_at'] : '—') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
</main>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body>
</html>
