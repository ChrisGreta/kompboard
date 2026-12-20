<?php /** Barre superieure et volet lateral, repris du kanban d origine. */
$navTitle  = $navTitle ?? 'kompBoard';
$navSub    = $navSub ?? '';
$navActive = $navActive ?? '';
$isAdmin   = $isAdmin ?? false;
$canCreate = $canCreate ?? $isAdmin;

$navFolders = [];
try {
    $navFolders = \App\Models\Pedagogie::folders();
} catch (\Throwable $e) {
    $navFolders = [];
}
$navQuery = trim((string) ($_GET['q'] ?? ''));
$navFolder = isset($_GET['folder']) ? (int) $_GET['folder'] : 0;
?>
<input type="checkbox" id="kbd">
<input type="checkbox" id="kbc">
<header class="kbtop">
    <label for="kbd" class="kbburger" aria-label="Ouvrir le menu"><span></span><span></span><span></span></label>
    <a class="kbbrand" href="<?= url('/') ?>"><span class="kblogo">K</span><span class="kbname">kompBoard</span></a>
    <form class="kbsearch" action="<?= url('/') ?>" method="get" role="search">
        <input type="search" name="q" value="<?= e($navQuery) ?>" placeholder="Rechercher une formation, un code RNCP…" aria-label="Rechercher">
    </form>
    <div class="kbout">
        <a class="kbavatar" href="<?= url('/logout') ?>" title="Déconnexion" aria-label="Déconnexion">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="3.4"/><path d="M4.8 20c1.4-3.6 4-5.4 7.2-5.4S17.8 16.4 19.2 20"/></svg>
        </a>
    </div>
</header>
<label for="kbd" class="kbshade" aria-hidden="true"></label>
<aside class="kbside">
    <label for="kbd" class="kbclose" aria-label="Fermer le menu">×</label>
    <label for="kbc" class="kbcollapse" aria-label="Rabattre le menu">‹</label>
    <nav>
        <a class="kblink <?= $navActive === 'dashboard' ? 'is-active' : '' ?>" href="<?= url('/') ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/></svg>
            Formations
        </a>
        <?php if ($isAdmin || $canCreate): ?>
            <details class="kbsub"<?= $navActive === 'admin' ? ' open' : '' ?>>
                <summary class="kblink <?= $navActive === 'admin' ? 'is-active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="3.2"/><path d="M12 3.6v2M12 18.4v2M3.6 12h2M18.4 12h2M6 6l1.4 1.4M16.6 16.6L18 18M18 6l-1.4 1.4M7.4 16.6L6 18"/></svg>
                    Administration<span class="kbcaret" aria-hidden="true">▸</span>
                </summary>
                <div class="kbsub__list">
                    <a class="kblink sub" href="<?= url('/admin/dossiers') ?>">Dossiers</a>
                    <a class="kblink sub" href="<?= url('/admin/tableaux') ?>">Formations</a>
                    <a class="kblink sub" href="<?= url('/admin/utilisateurs') ?>">Utilisateurs</a>
                    <a class="kblink sub" href="<?= url('/admin/maintenance') ?>">Maintenance</a>
                    <a class="kblink sub" href="<?= url('/admin/deploiement') ?>">Déploiement</a>
                    <a class="kblink sub" href="<?= url('/admin/basetampon') ?>">Base tampon</a>
                </div>
            </details>
        <?php endif; ?>
        <div class="grp">Dossiers</div>
        <a class="kblink <?= $navFolder === 0 ? 'is-active' : '' ?>" href="<?= url('/') ?>">Toutes les formations</a>
        <?php foreach ($navFolders as $navF): ?>
            <a class="kblink <?= $navFolder === (int) $navF['id'] ? 'is-active' : '' ?>" href="<?= url('/') . '?folder=' . (int) $navF['id'] ?>"><?= e($navF['name']) ?><span class="n"><?= (int) $navF['boards'] ?></span></a>
        <?php endforeach; ?>

        <div class="grp">Compte</div>
        <a class="kblink" href="<?= url('/settings') ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="3.4"/><path d="M4.8 20c1.4-3.6 4-5.4 7.2-5.4S17.8 16.4 19.2 20"/></svg>
            Mon compte
        </a>
        <a class="kblink" href="<?= url('/password') ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="4.6" y="10.4" width="14.8" height="9.2" rx="2"/><path d="M8.4 10.4V7.6a3.6 3.6 0 0 1 7.2 0v2.8"/></svg>
            Mot de passe
        </a>
        <a class="kblink" href="<?= url('/calendar') ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3.6" y="5.2" width="16.8" height="15.2" rx="2"/><path d="M3.6 10h16.8M8 3.6v3.2M16 3.6v3.2"/></svg>
            Calendrier
        </a>
        <button type="button" class="kblink kbtour" data-action="toggle-theme">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20.4 13.6A8.4 8.4 0 1 1 10.4 3.6a6.6 6.6 0 0 0 10 10z"/></svg>
            Thème clair / sombre
        </button>
        <button type="button" class="kblink kbtour" data-action="start-tour">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="8.4"/><path d="M12 8.4v.6M12 11.4v4.2"/></svg>
            Visite guidée
        </button>
        <span class="kblink is-idle" title="Disponible dans une prochaine version">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 8a6 6 0 1 1 12 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
            Notifications<span class="kbtag">bientôt</span>
        </span>
        <form class="kblogout" method="post" action="<?= url('/logout') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="kblink kblink--danger">Se déconnecter</button>
        </form>
    </nav>
</aside>
<?php if ($navTitle !== 'kompBoard'): ?>
<div class="kbcrumbs"><a href="<?= url('/') ?>">Formations</a> › <strong><?= e($navTitle) ?></strong><?php if ($navSub !== ''): ?> <span>·</span> <?= e($navSub) ?><?php endif; ?></div>
<?php endif; ?>
<script src="<?= url('/public/js/theme-toggle.js') ?>" defer></script>
