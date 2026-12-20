<?php /** Barre superieure commune : marque, recherche, theme, notifications, compte. */
$appName = $appName ?? \App\Core\Config::get('app_name', 'kompBoard');
$currentUser = $currentUser ?? null;
?>
<header class="topbar">
    <div class="topbar__inner">
        <?php if ($isAdmin): ?>
        <button class="iconbtn topbar__burger" type="button" data-action="toggle-sidebar"
                aria-label="Réduire la navigation" aria-controls="sidebar" aria-expanded="true">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        </button>
        <?php endif; ?>

        <a class="brand" href="<?= url('/') ?>">
            <span class="brand__mark" aria-hidden="true">K</span>
            <span class="brand__name"><?= e($appName) ?></span>
        </a>

        <?php if ($isAdmin): ?>
        <form class="searchbar" role="search" action="<?= url('/search') ?>" method="get">
            <svg class="searchbar__icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <input type="search" name="q" placeholder="Rechercher une carte, un membre, une étiquette…"
                   value="<?= e($_GET['q'] ?? '') ?>" aria-label="Recherche globale">
        </form>
        <?php endif; ?>

        <div class="topbar__actions">
            <button class="iconbtn" type="button" data-action="toggle-theme" aria-label="Basculer le thème clair / sombre">
                <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/></svg>
                <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z"/></svg>
            </button>

            <?php if (!empty($currentUser)): ?>
            <button class="iconbtn" type="button" data-action="toggle-notifications" aria-label="Notifications">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                <span class="badge badge--count" hidden data-notification-badge></span>
            </button>
            <?php endif; ?>

            <?php if (!empty($currentUser)): ?>
                <div class="usermenu" data-usermenu>
                    <button class="avatar avatar--btn" type="button" data-action="toggle-usermenu"
                            style="--avatar: <?= e($currentUser['color']) ?>" title="<?= e($currentUser['name']) ?>"
                            aria-haspopup="true" aria-expanded="false">
                        <?php if (!empty($currentUser['avatar_url'])): ?>
                            <img class="avatar__image" src="<?= e($currentUser['avatar_url']) ?>" alt="">
                        <?php else: ?>
                            <?= e($currentUser['initials']) ?>
                        <?php endif; ?>
                    </button>
                    <div class="usermenu__panel" hidden>
                        <div class="usermenu__head">
                            <span class="avatar" style="--avatar: <?= e($currentUser['color']) ?>" title="<?= e($currentUser['name']) ?>">
                                <?php if (!empty($currentUser['avatar_url'])): ?>
                                    <img class="avatar__image" src="<?= e($currentUser['avatar_url']) ?>" alt="">
                                <?php else: ?>
                                    <?= e($currentUser['initials']) ?>
                                <?php endif; ?>
                            </span>
                            <div>
                                <strong><?= e($currentUser['name']) ?></strong>
                                <?php if (!empty($currentUser['email'])): ?><small><?= e($currentUser['email']) ?></small><?php endif; ?>
                            </div>
                        </div>
                        <a href="<?= url('/settings') ?>">Mon compte</a>
                        <?php if (empty($isJunior)): ?>
                        <?php if ($isAdmin): ?><a href="<?= url('/admin') ?>">Administration</a><?php endif; ?>
                        <a href="<?= url('/calendar') ?>">Calendrier</a>
                        <button type="button" data-action="start-tour">Visite guidée</button>
                        <?php endif; ?>
                        <form method="post" action="<?= url('/logout') ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="link-danger">Se déconnecter</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a class="btn btn--primary btn--sm" href="<?= url('/login') ?>">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</header>
