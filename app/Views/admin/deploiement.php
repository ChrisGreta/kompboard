<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Déploiement · KompBoard</title>
<style>
<?= \App\Core\View::partial('_navcss') ?>
.panel{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:16px;margin-bottom:14px}
.panel h2{margin:0 0 12px;font-size:16px;color:var(--marine)}
dl.etat{margin:0;display:grid;grid-template-columns:180px 1fr;row-gap:10px;font-size:14px}
dl.etat dt{color:#6B7280}
dl.etat dd{margin:0;color:#1F2937}
.btn{display:inline-block;margin-top:14px;padding:10px 16px;border-radius:8px;background:var(--violet);color:#fff;text-decoration:none;font-size:14px}
.note{font-size:13px;color:#6B7280;margin:10px 0 0}
@media(max-width:680px){dl.etat{grid-template-columns:1fr}}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => 'Déploiement',
    'navSub'    => 'Version installée et état du dépôt',
    'navActive' => 'deploiement',
    'isAdmin'   => $isAdmin ?? true,
]) ?>
<main>
<section class="panel">
    <h2>Version en service</h2>
    <dl class="etat">
        <dt>Version</dt><dd><?= e($version !== '' ? $version : 'inconnue') ?></dd>
        <dt>Fichiers installés</dt><dd><?= e($installedAt ? date('d/m/Y H:i', (int) $installedAt) : 'inconnu') ?></dd>
        <dt>Branche</dt><dd><?= e($branch !== '' ? $branch : 'indisponible') ?></dd>
        <dt>Commit</dt><dd><?= e($commit !== '' ? $commit : 'indisponible') ?></dd>
        <dt>Date du commit</dt><dd><?= e($committedAt !== '' ? $committedAt : 'indisponible') ?></dd>
        <dt>Schéma</dt><dd><?= e((string) ($schemaVersion ?? '')) ?></dd>
    </dl>
</section>
<section class="panel">
    <h2>Mettre à jour</h2>
    <p class="note">La page de déploiement tire la dernière version du dépôt puis affiche l’état du dossier. Elle demande le jeton défini dans la configuration.</p>
    <a class="btn" href="<?= e($deployUrl) ?>">Ouvrir la page de déploiement</a>
</section>
</main>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body>
</html>
