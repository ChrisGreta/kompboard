<?php /** En-tete commun : titre, sous-titre et menu. */ 
$navTitle  = $navTitle ?? 'KompBoard';
$navSub    = $navSub ?? '';
$navActive = $navActive ?? '';
$isAdmin   = $isAdmin ?? false;
?>
<header class="top">
    <h1><?= e($navTitle) ?></h1>
    <?php if ($navSub !== ''): ?><p class="sub"><?= e($navSub) ?></p><?php endif; ?>
    <nav class="topnav">
        <a class="<?= $navActive === 'dashboard' ? 'is-on' : '' ?>" href="<?= url('/') ?>">Tableau de bord</a>
        <?php if ($isAdmin): ?>
            <a class="<?= $navActive === 'admin' ? 'is-on' : '' ?>" href="<?= url('/admin') ?>">Administration</a>
            <a class="<?= $navActive === 'deploiement' ? 'is-on' : '' ?>" href="<?= url('/admin/deploiement') ?>">Déploiement</a>
        <?php endif; ?>
        <a class="out" href="<?= url('/logout') ?>">Déconnexion</a>
    </nav>
</header>
