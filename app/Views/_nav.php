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
        <button type="button" class="kbicon" data-action="toggle-theme" title="Thème clair / sombre" aria-label="Thème clair ou sombre">
            <svg class="kbicon__sun" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/></svg>
            <svg class="kbicon__moon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z"/></svg>
        </button>
        <span class="kbicon is-idle" title="Notifications à venir" aria-label="Notifications à venir">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 8a6 6 0 1 1 12 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
            <span class="kbicon__badge">0</span>
        </span>
        <details class="kbuser">
            <summary class="kbavatar" title="Mon compte" aria-label="Mon compte">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="3.4"/><path d="M4.8 20c1.4-3.6 4-5.4 7.2-5.4S17.8 16.4 19.2 20"/></svg>
            </summary>
            <div class="kbpanel">
                <a href="<?= url('/settings') ?>">Mon compte</a>
                <a href="<?= url('/password') ?>">Mot de passe</a>
                <?php if ($isAdmin || $canCreate): ?><a href="<?= url('/admin') ?>">Administration</a><?php endif; ?>
                <a href="<?= url('/calendar') ?>">Calendrier</a>
                <button type="button" data-action="start-tour">Visite guidée</button>
                <form method="post" action="<?= url('/logout') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="kbpanel__danger">Se déconnecter</button>
                </form>
            </div>
        </details>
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

    </nav>
</aside>
<?php if ($navTitle !== 'kompBoard'): ?>
<div class="kbcrumbs"><a href="<?= url('/') ?>">Formations</a> › <strong><?= e($navTitle) ?></strong><?php if ($navSub !== ''): ?> <span>·</span> <?= e($navSub) ?><?php endif; ?></div>
<?php endif; ?>
<script src="<?= url('/public/js/theme-toggle.js') ?>" defer></script>
