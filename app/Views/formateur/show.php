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
header.top{padding:20px 24px 12px;background:var(--marine);color:#fff}
header.top h1{margin:0;font-size:20px}
header.top .sub{margin:6px 0 0;font-size:13px;opacity:.85}
main{padding:16px 20px 40px;max-width:1200px;margin:0 auto}
details.bloc{background:#fff;border:1px solid #E5E7EB;border-radius:12px;margin:0 0 14px}
details.bloc>summary{cursor:pointer;padding:14px 16px;font-weight:600;color:var(--marine);display:flex;gap:12px;align-items:center;list-style:none}
details.bloc>summary::-webkit-details-marker{display:none}
details.bloc>summary:before{content:'▸';color:var(--violet)}
details.bloc[open]>summary:before{content:'▾'}
details.bloc>summary .badge{margin-left:auto;font-weight:500;font-size:12px;color:#6B7280}
details.groupe{margin:0 16px 12px;border-top:1px solid #F1F2F6}
details.groupe>summary{cursor:pointer;padding:10px 2px;font-size:13px;color:#374151;list-style:none}
details.groupe>summary::-webkit-details-marker{display:none}
details.groupe>summary:before{content:'▸ ';color:var(--violet)}
details.groupe[open]>summary:before{content:'▾ '}
table.tab{width:100%;border-collapse:collapse;font-size:13px;margin-bottom:10px}
table.tab th{position:sticky;top:0;background:#F9FAFB;color:#4B5563;font-weight:600;font-size:11px;text-transform:uppercase;letter-spacing:.03em;padding:6px;border-bottom:1px solid #E5E7EB;text-align:center}
table.tab th.lbl{text-align:left}
table.tab td{padding:6px;border-bottom:1px solid #F3F4F6;vertical-align:middle}
table.tab td.lbl{max-width:520px}
table.tab td.c{text-align:center}
.pill{display:inline-block;min-width:26px;padding:2px 6px;border-radius:999px;font-size:10px;color:#fff;background:#9CA3AF}
.pill.satisfait,.pill.fait{background:var(--vert)}
.pill.partiel{background:var(--partiel)}
.pill.non_satisfait,.pill.non_fait{background:var(--rouge)}
.pill.non_applicable{background:var(--na)}
.pill.vide{background:#E5E7EB;color:#6B7280}
.n{font-size:12px;color:#6B7280;font-variant-numeric:tabular-nums;text-align:right;white-space:nowrap}
.muted{color:#9CA3AF;font-size:13px;padding:6px 16px 14px}
footer{padding:16px;text-align:center;font-size:12px;color:#6B7280}
@media(max-width:680px){table.tab td.lbl{max-width:none}}
</style>
</head>
<body>
<header class="top">
    <h1><?= e($board['title']) ?></h1>
    <p class="sub"><?= e($board['code_rncp'] ?? '') ?> · <?= count($members) ?> formateur(s) · <?= e($board['folder_name'] ?? '') ?></p>
</header>
<main>
<?php foreach ($blocks as $block): ?>
    <details class="bloc">
        <summary>
            <?= e($block['title']) ?>
            <span class="badge"><?= (int) $block['lines'] ?> contrôle(s) · <?= (int) $block['closed'] ?> au vert</span>
        </summary>
        <?php if ($block['groups'] === []): ?>
            <p class="muted">Aucun contrôle enregistré.</p>
        <?php endif; ?>
        <?php foreach ($block['groups'] as $groupTitle => $lines): ?>
            <details class="groupe">
                <summary><?= e($groupTitle) ?> — <?= count($lines) ?> contrôle(s)</summary>
                <table class="tab">
                    <thead>
                        <tr>
                            <th class="lbl">Contrôle</th>
                            <?php foreach ($members as $member): ?>
                                <th><?= e(mb_strtoupper(mb_substr((string) $member['first_name'], 0, 1) . mb_substr((string) $member['last_name'], 0, 1))) ?></th>
                            <?php endforeach; ?>
                            <th>Acquis</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr>
                            <td class="lbl"><?= e($line['label']) ?></td>
                            <?php foreach ($members as $member): ?>
                                <?php $state = $line['cells'][(int) $member['id']] ?? null; ?>
                                <td class="c">
                                    <span class="pill <?= e($state ?? 'vide') ?>" title="<?= e($state ?? 'non évalué') ?>"><?= $state === null ? '·' : '' ?></span>
                                </td>
                            <?php endforeach; ?>
                            <td class="n"><?= (int) $line['reach'] ?>/<?= (int) $line['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </details>
        <?php endforeach; ?>
    </details>
<?php endforeach; ?>
</main>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body>
</html>
