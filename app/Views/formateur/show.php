<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($board['title']) ?> · KompBoard</title>
<style>
:root{--marine:#1B3A4B;--violet:#4904FD;--vert:#1E8E3E;--rouge:#D93025;--partiel:#9A7B00;--na:#6B4E9B;--fond:#F7F7FA}
*{box-sizing:border-box}
body{margin:0;font:15px/1.45 system-ui,Segoe UI,Roboto,sans-serif;color:#1F2937;background:var(--fond)}
header.top{padding:22px 26px 14px;background:var(--marine);color:#fff}
header.top h1{margin:0;font-size:20px}
header.top .sub{margin:6px 0 0;font-size:13px;opacity:.85}
main{padding:18px 26px 40px;max-width:1100px;margin:0 auto}
details.bloc{background:#fff;border:1px solid #E5E7EB;border-radius:12px;margin:0 0 14px}
details.bloc>summary{cursor:pointer;padding:14px 16px;font-weight:600;color:var(--marine);display:flex;gap:12px;align-items:center;list-style:none}
details.bloc>summary::-webkit-details-marker{display:none}
details.bloc>summary:before{content:'▸';color:var(--violet)}
details.bloc[open]>summary:before{content:'▾'}
details.bloc>summary .badge{margin-left:auto;font-weight:500;font-size:12px;color:#6B7280}
h3{margin:18px 16px 6px;font-size:13px;text-transform:uppercase;letter-spacing:.03em;color:#6B7280}
details.ligne{border-top:1px solid #F1F2F6}
details.ligne>summary{display:flex;gap:10px;align-items:center;padding:9px 16px;cursor:pointer;list-style:none}
details.ligne>summary::-webkit-details-marker{display:none}
.lbl{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.n{font-size:12px;color:#6B7280;font-variant-numeric:tabular-nums}
.pill{display:inline-block;min-width:74px;text-align:center;font-size:11px;padding:3px 8px;border-radius:999px;color:#fff;background:#9CA3AF}
.pill.satisfait,.pill.fait{background:var(--vert)}
.pill.partiel{background:var(--partiel)}
.pill.non_satisfait,.pill.non_fait{background:var(--rouge)}
.pill.non_applicable{background:var(--na)}
.pill.vide{background:#D1D5DB;color:#4B5563}
ul.membres{list-style:none;margin:0;padding:4px 16px 14px 42px;display:grid;gap:4px}
ul.membres .pill{min-width:64px;margin-right:8px}
.muted{color:#9CA3AF;font-size:13px;padding:6px 16px 14px}
footer{padding:16px;text-align:center;font-size:12px;color:#6B7280}
@media(max-width:640px){.lbl{white-space:normal}main{padding:12px}}
</style>
</head>
<body>
<header class="top">
    <h1><?= e($board['title']) ?></h1>
    <p class="sub"><?= e($board['code_rncp'] ?? '') ?> · <?= count($members) ?> apprenant(s) · <?= e($board['folder_name'] ?? '') ?></p>
</header>
<main>
<?php foreach ($blocks as $block): ?>
    <details class="bloc" data-bloc="<?= e($block['key']) ?>">
        <summary>
            <?= e($block['title']) ?>
            <span class="badge"><?= (int) $block['lines'] ?> contrôle(s) · <?= (int) $block['closed'] ?> au vert</span>
        </summary>
        <?php if ($block['groups'] === []): ?>
            <p class="muted">Aucun contrôle enregistré.</p>
        <?php endif; ?>
        <?php foreach ($block['groups'] as $groupTitle => $lines): ?>
            <h3><?= e($groupTitle) ?></h3>
            <?php foreach ($lines as $line): ?>
                <details class="ligne">
                    <summary>
                        <span class="pill <?= e($line['majority'] ?? 'vide') ?>"><?= e($line['majority'] === null ? 'à évaluer' : $line['majority']) ?></span>
                        <span class="lbl"><?= e($line['label']) ?></span>
                        <span class="n"><?= (int) $line['reach'] ?>/<?= (int) $line['total'] ?></span>
                    </summary>
                    <ul class="membres">
                        <?php foreach ($line['detail'] as $entry): ?>
                            <li><span class="pill <?= e($entry['state']) ?>"><?= e($entry['state']) ?></span><?= e($entry['name']) ?></li>
                        <?php endforeach; ?>
                        <?php if ($line['detail'] === []): ?>
                            <li class="muted">Aucun état enregistré pour ce contrôle.</li>
                        <?php endif; ?>
                    </ul>
                </details>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </details>
<?php endforeach; ?>
</main>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
<script>
document.querySelectorAll('details.bloc').forEach(function (bloc) {
    bloc.addEventListener('toggle', function () {
        if (!bloc.open) { return; }
        document.querySelectorAll('details.bloc[open]').forEach(function (autre) {
            if (autre !== bloc) { autre.open = false; }
        });
    });
});
document.querySelectorAll('details.ligne').forEach(function (ligne) {
    ligne.addEventListener('toggle', function () {
        if (!ligne.open) { return; }
        var bloc = ligne.closest('details.bloc');
        if (!bloc) { return; }
        bloc.querySelectorAll('details.ligne[open]').forEach(function (autre) {
            if (autre !== ligne) { autre.open = false; }
        });
    });
});
</script>
</body>
</html>
