<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Formations · KompBoard</title>
<style>
<?= \App\Core\View::partial('_navcss') ?>
.h2{margin:0 0 14px;font-size:16px;color:var(--marine)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px}
.cardf{display:block;background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:16px;text-decoration:none;color:inherit}
.cardf:hover{border-color:var(--violet);box-shadow:0 2px 10px rgba(73,4,253,.08)}
.cardf h3{margin:0;font-size:16px;color:var(--marine);line-height:1.3}
.cardf .code{display:inline-block;margin-top:6px;font-size:11px;letter-spacing:.03em;color:#6B7280;text-transform:uppercase}
.cardf .meta{margin:8px 0 12px;font-size:13px;color:#6B7280}
.bar{height:8px;border-radius:999px;background:#EEF0F4;overflow:hidden}
.bar>span{display:block;height:100%;background:var(--vert)}
.cardf .pct{margin:6px 0 0;font-size:12px;color:#374151}
.cardf .stats{margin:10px 0 0;font-size:12px;color:#6B7280;display:flex;flex-wrap:wrap;gap:8px}
.cardf .stats span{background:#F3F4F6;border-radius:999px;padding:2px 8px}
.vide{background:#fff;border:1px dashed #CBD5E1;border-radius:12px;padding:24px;color:#6B7280}
.newf{display:flex;flex-direction:column;justify-content:center;gap:6px;min-height:170px;background:linear-gradient(135deg,#F5F2FF,#EFE9FF);border:1.5px dashed #C4B5FD;border-radius:12px;padding:18px;text-decoration:none;color:#3B0764}
.newf:hover{background:linear-gradient(135deg,#EFE9FF,#E4DAFF);border-color:#8B5CF6}
.newf .plus{font-size:26px;line-height:1;color:#6D28D9}
.newf b{font-size:15px}
.newf span{font-size:12.5px;color:#5B21B6}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => 'KompBoard',
    'navSub'    => count($cards) . ' formation(s) suivie(s)',
    'navActive' => 'dashboard',
    'isAdmin'   => $isAdmin ?? false,
]) ?>
<main>
<h2 class="h2">Formations</h2>
<?php if ($cards === []): ?>
    <p class="vide">Aucune formation enregistrée pour le moment.</p>
<?php else: ?>
<div class="grid">
<?php foreach ($cards as $card): ?>
    <?php $b = $card['board']; ?>
    <a class="cardf" href="<?= url('/formateur/' . (int) $b['id']) ?>">
        <h3><?= e($b['title']) ?></h3>
        <span class="code"><?= e(trim(((string) ($b['code_rncp'] ?? '')) . ' · ' . ((string) ($b['millesime'] ?? '')) , ' ·')) ?></span>
        <p class="meta"><?= e($b['folder_name'] ?? 'Sans dossier') ?> · <?= (int) $card['formateurs'] ?> formateur(s)</p>
        <div class="bar"><span style="width:<?= (int) $card['progress'] ?>%"></span></div>
        <p class="pct"><?= (int) $card['criteres']['closed'] ?>/<?= (int) $card['criteres']['total'] ?> critères au vert · <?= (int) $card['progress'] ?> %</p>
        <p class="stats">
            <span>Savoir-faire <?= (int) $card['savoir_faire']['closed'] ?>/<?= (int) $card['savoir_faire']['total'] ?></span>
            <span>Savoirs <?= (int) $card['savoirs']['closed'] ?>/<?= (int) $card['savoirs']['total'] ?></span>
        </p>
    </a>
<?php endforeach; ?>
    <?php if (!empty($canCreate)): ?>
    <a class="newf" href="<?= url('/admin/session/nouvelle') ?>">
        <span class="plus">＋</span>
        <b>Nouvelle formation</b>
        <span>Nouvelle session de formation à venir : titre RNCP, volume horaire, apprenants, formateurs.</span>
    </a>
    <?php endif; ?>
</div>
<?php endif; ?>
</main>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body>
</html>
