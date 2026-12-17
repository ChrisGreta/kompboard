<?php /** Sauvegarde / restauration SQL, exports. */ ?>
<?= \App\Core\View::partial('admin/_tabs', ['tab' => 'maintenance']) ?>
<section class="panel">
    <header class="panel__head">
        <h2>Schéma de la base</h2>
        <p class="panel__sub">L’état est lu dans la base elle-même : chaque fichier <code>schema/</code> est rejouable, rien n’est suivi dans une table.</p>
    </header>
    <?php if ($schemaVersion === null): ?>
        <p class="warn">Aucune installation enregistrée : <code>storage/schema.version</code> est absent.</p>
    <?php elseif ($schemaVersion !== $schemaCurrent): ?>
        <p class="warn">Les fichiers de schéma diffèrent de la dernière installation (installée <?= e(substr((string) $schemaVersion, 0, 8)) ?>, sur disque <?= e(substr((string) $schemaCurrent, 0, 8)) ?>).</p>
    <?php endif; ?>
    <table class="table">
        <thead><tr><th>Fichier</th><th>Objets</th><th>État</th></tr></thead>
        <tbody>
            <?php foreach ($schemaStatus['files'] as $file): ?>
                <tr>
                    <td><code><?= e($file['file']) ?></code></td>
                    <td><?= (int) $file['objects'] ?></td>
                    <td><?= $file['missing'] === [] ? 'à jour' : 'manquants : ' . e(implode(', ', $file['missing'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($schemaStatus['missing'] > 0): ?>
        <form method="post" action="<?= url('/admin/maintenance/schema') ?>" class="stack">
            <?= csrf_field() ?>
            <p class="warn">Sauvegardez la base et la configuration avant de continuer. Une mise à jour interrompue peut laisser des objets partiels.</p>
            <label class="switch"><input type="checkbox" name="backup_confirmed" value="1" required> J’ai effectué une sauvegarde.</label>
            <button class="btn btn--primary" type="submit">Installer les objets manquants</button>
        </form>
    <?php else: ?>
        <p class="panel__sub">Rien à installer : la base correspond aux fichiers.</p>
    <?php endif; ?>
</section>

<section class="panel">
    <header class="panel__head">
        <h2>Sauvegarde et restauration</h2>
        <p class="panel__sub">Export SQL complet de la base, réimportable depuis cPanel ou en ligne de commande.</p>
    </header>
    <div class="btnrow">
        <a class="btn btn--primary" href="<?= url('/admin/maintenance/backup') ?>">Télécharger la sauvegarde SQL</a>
        <a class="btn btn--ghost" href="<?= url('/api/boards/0/export') ?>">Exporter toutes les cartes (CSV)</a>
    </div>
    <form class="stack" method="post" action="<?= url('/admin/maintenance/restore') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label class="field">
            <span class="field__label">Restaurer une sauvegarde (.sql)</span>
            <input type="file" name="backup" accept=".sql" required>
        </label>
        <p class="warn">La restauration remplace les données existantes. Faites une sauvegarde avant.</p>
        <button class="btn btn--danger" type="submit">Restaurer</button>
    </form>
</section>

<section class="panel">
    <header class="panel__head"><h2>Webhooks / API publique</h2></header>
    <p class="placeholder-note">Fonctionnalité annoncée pour une prochaine version.</p>
</section>

<section class="panel">
    <header class="panel__head"><h2>Notifications email (SMTP)</h2></header>
    <p class="placeholder-note">Prête dans l'architecture — activable dans <code>config/config.php</code> (section <code>smtp</code>).</p>
</section>
