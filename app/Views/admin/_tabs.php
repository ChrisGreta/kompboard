<?php /** En-tête et onglets de l'administration, identiques à la page Dossiers. */ ?>
<section class="pagehead">
    <div><h1>Administration</h1><p class="pagehead__sub">Dossiers, formations et comptes</p></div>
</section>

<nav class="tabs">
    <a class="<?= ($tab ?? 'folders') === 'folders' ? 'on' : '' ?>" href="<?= url('/admin/dossiers') ?>">Dossiers</a>
    <a class="<?= ($tab ?? '') === 'boards' ? 'on' : '' ?>" href="<?= url('/admin/tableaux') ?>">Formations</a>
    <a class="<?= ($tab ?? '') === 'users' ? 'on' : '' ?>" href="<?= url('/admin/utilisateurs') ?>">Utilisateurs</a>
    <a class="<?= ($tab ?? '') === 'maintenance' ? 'on' : '' ?>" href="<?= url('/admin/maintenance') ?>">Maintenance</a>
    <a class="<?= ($tab ?? '') === 'deploiement' ? 'on' : '' ?>" href="<?= url('/admin/deploiement') ?>">Déploiement</a>
    <a class="tab-buffer<?= ($tab ?? '') === 'basetampon' ? ' on' : '' ?>" href="<?= url('/admin/basetampon') ?>"><span class="dot" aria-hidden="true"></span>Base tampon</a>
</nav>
