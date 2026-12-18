<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Déploiement · KompBoard</title>
<style>
<?= \App\Core\View::partial('_navcss') ?>
.tabs{display:flex;gap:4px;border-bottom:1px solid var(--bord);margin:0 0 18px;overflow:auto}
.tabs a{padding:9px 14px;text-decoration:none;color:#4B5563;font-size:14px;border-bottom:2px solid transparent;white-space:nowrap}
.tabs a.on{color:var(--violet);border-bottom-color:var(--violet);font-weight:600}
.panel{background:#fff;border:1px solid var(--bord);border-radius:12px;padding:16px;margin:0 0 16px}
.panel h2{margin:0 0 12px;font-size:16px;color:var(--marine)}
dl.etat{margin:0;display:grid;grid-template-columns:180px 1fr;row-gap:10px;font-size:14px}
dl.etat dt{color:#6B7280}
dl.etat dd{margin:0;color:#1F2937}
.btn{display:inline-block;margin:0;padding:11px 18px;border:0;border-radius:8px;background:var(--violet);color:#fff;font-size:14px;font-weight:600;cursor:pointer}
.note{font-size:13px;color:#6B7280;margin:10px 0 0}
.doc{margin:0}
.doc>summary{list-style:none;cursor:pointer;font-size:15px;font-weight:600;color:var(--marine);display:flex;align-items:center;gap:8px}
.doc>summary::-webkit-details-marker{display:none}
.doc>summary::before{content:"▸";color:#9CA3AF;font-size:12px}
.doc[open]>summary::before{content:"▾"}
.doc .when{font-size:12px;color:#6B7280;font-weight:400;margin-left:auto}
.doc pre{margin:12px 0 0;background:#F8FAFC;border:1px solid var(--bord);border-radius:8px;padding:12px;font-size:12.5px;line-height:1.55;color:#1F2937;white-space:pre-wrap;max-height:420px;overflow:auto}
pre.out{background:#111827;color:#E5E7EB;padding:12px;border-radius:8px;font-size:13px;white-space:pre-wrap;overflow:auto}
.flash{padding:10px 12px;border-radius:8px;font-size:13px;margin:0 0 12px}
.flash.ok{background:#E6F4EA;color:#137333}
.flash.err{background:#FDECEA;color:#B3261E}
@media(max-width:680px){dl.etat{grid-template-columns:1fr}}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => 'Déploiement',
    'navSub'    => 'Version installée et état du dépôt',
    'navActive' => 'admin',
    'isAdmin'   => true,
    'canCreate' => true,
]) ?>
<main>
<nav class="tabs">
    <a href="<?= url('/admin/dossiers') ?>">Dossiers</a>
    <a href="<?= url('/admin/tableaux') ?>">Formations</a>
    <a href="<?= url('/admin/utilisateurs') ?>">Utilisateurs</a>
    <a href="<?= url('/admin/maintenance') ?>">Maintenance</a>
    <a class="on" href="<?= url('/admin/deploiement') ?>">Déploiement</a>
</nav>

<?php foreach (($flashes ?? []) as $f): ?>
    <p class="flash <?= ($f['type'] ?? '') === 'success' ? 'ok' : 'err' ?>"><?= e((string) ($f['message'] ?? '')) ?></p>
<?php endforeach; ?>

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
    <p class="note">Réservé à l’administrateur connecté : la commande tire la branche courante sans jeton.</p>
    <form method="post" action="<?= url('/admin/deploiement') ?>">
        <?= csrf_field() ?>
        <button class="btn" type="submit" name="pull" value="1">Déployer (git pull)</button>
    </form>
    <?php if ($report !== null): ?>
        <h3>Résultat</h3>
        <pre class="out"><?= e($report) ?></pre>
        <p class="note">Rechargez la page pour voir la nouvelle version et vider le cache du navigateur.</p>
    <?php endif; ?>
</section>
<section class="panel">
    <details class="doc" open>
        <summary>Journal des évolutions<span class="when"><?= !empty($journalAt) ? e(date('d/m/Y H:i', (int) $journalAt)) : '' ?></span></summary>
        <?php if (($journal ?? '') === ''): ?>
            <p class="note">Aucun fichier CHANGELOG.md installé : déployez pour le récupérer.</p>
        <?php else: ?>
            <pre><?= e((string) $journal) ?></pre>
        <?php endif; ?>
    </details>
</section>

<section class="panel">
    <details class="doc">
        <summary>README du projet<span class="when"><?= !empty($readmeAt) ? e(date('d/m/Y H:i', (int) $readmeAt)) : '' ?></span></summary>
        <?php if (($readme ?? '') === ''): ?>
            <p class="note">Aucun README installé.</p>
        <?php else: ?>
            <pre><?= e((string) $readme) ?></pre>
        <?php endif; ?>
    </details>
</section>
</main>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body>
</html>
