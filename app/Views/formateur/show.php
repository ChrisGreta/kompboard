<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($board['title']) ?> · KompBoard</title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>
<?= \App\Core\View::partial('_navcss') ?>
main.boardmain{max-width:none;padding:0 0 28px}
.bhead{display:block;padding:18px 20px 6px}
.bhead h1{margin:0;font-size:20px;color:#1B3A4B}
.bhead .meta{margin:6px 0 0;font-size:13px;color:#64748b}
.kpis{display:flex;gap:8px;flex-wrap:wrap}
.kpi{background:#fff;border:1px solid #E5E7EB;border-radius:999px;padding:6px 11px;font-size:12px;color:#374151;white-space:nowrap}
.kpi b{color:#1E8E3E}
.board{padding:14px 20px 0;align-items:flex-start}
.column__body{max-height:none}
.card--readonly{cursor:pointer;text-decoration:none;color:inherit;display:block}
.lbl-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:600;color:#fff;background:var(--label,#64748b);margin:0 4px 4px 0}
.card__code{display:block;font-size:11px;letter-spacing:.03em;color:#6B7280;text-transform:uppercase;margin-bottom:4px}
.card__badge--pct{background:#1B3A4B;color:#fff;font-weight:700}
.card__mbar{display:flex;height:6px;border-radius:999px;overflow:hidden;background:#EEF0F4;margin:7px 0 0}
.card__mbar>span{display:block;height:100%}
.card__mbar>span.g{background:#188038}
.card__mbar>span.a{background:#FBBC04}
.card__mbar>span.r{background:#D93025}
.card__mbar>span.b{background:#1A73E8}
.pctline{font-size:12px;color:#374151;margin:8px 0 0}
.init{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:50%;background:#4904FD;color:#fff;font-size:10px;font-weight:600;margin-left:-4px;border:2px solid #fff}
.card__assignees{display:flex;align-items:center}
.emptycol{padding:14px;color:#94a3b8;font-size:13px;text-align:center}
.peek{position:fixed;inset:0;z-index:80;display:flex;align-items:center;justify-content:center;padding:16px}
.peek__back{position:absolute;inset:0;background:rgba(15,23,42,.55)}
.peek__panel{position:relative;background:#fff;border-radius:14px;width:100%;max-width:620px;max-height:86vh;overflow:auto;padding:18px 20px 20px;box-shadow:0 18px 50px rgba(15,23,42,.28)}
.peek__head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.peek h2{margin:0;font-size:18px;color:#1B3A4B;line-height:1.3}
.peek .code{display:block;font-size:11px;letter-spacing:.03em;color:#6B7280;text-transform:uppercase;margin:0 0 3px}
.peek .close{flex:0 0 auto;width:30px;height:30px;border-radius:50%;background:#F3F4F6;color:#374151;text-decoration:none;display:grid;place-items:center;font-size:16px;line-height:1}
.peek .meta{margin:8px 0 0;font-size:12.5px;color:#6B7280}
.peek .desc{margin:10px 0 0;font-size:13.5px;color:#374151;line-height:1.5}
.peek .counts{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 0;padding:0;list-style:none}
.peek .counts li{background:#F3F4F6;border-radius:999px;padding:4px 10px;font-size:12px;color:#374151}
.peek .foot{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px}
.peek .foot a{border-radius:8px;padding:8px 14px;font-size:13px;font-weight:600;text-decoration:none}
.peek .foot .primary{background:#4904FD;color:#fff}
.peek .foot .ghost{background:#F3F4F6;color:#374151}
.pk-launch{display:flex;gap:6px;flex-wrap:wrap;margin:14px 0 0}
.pk-launch a{flex:1 1 30%;min-width:120px;display:flex;justify-content:space-between;align-items:center;gap:6px;background:#fff;border:1px solid #E5E7EB;border-radius:9px;padding:8px 10px;font-size:12.5px;font-weight:600;color:#1B3A4B;text-decoration:none}
.pk-launch a b{background:#EEF2FF;color:#3730A3;border-radius:999px;padding:0 7px;font-size:11px}
.pk-sheet{display:none;position:fixed;inset:0;z-index:95}
.pk-sheet:target{display:block}
.pk-sheet__back{position:absolute;inset:0;background:rgba(15,23,42,.5)}
.pk-sheet__c{position:absolute;left:0;right:0;bottom:0;top:6%;background:#F8FAFC;border-radius:14px 14px 0 0;display:flex;flex-direction:column;overflow:hidden}
.pk-sheet__h{display:flex;align-items:center;justify-content:space-between;padding:11px 14px;background:#fff;border-bottom:1px solid #E5E7EB;font-size:15px;font-weight:700;color:#1B3A4B}
.pk-sheet__h a{text-decoration:none;color:#6B7280;font-size:16px;padding:2px 6px}
.pk-sheet__t{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;padding:8px 10px;background:#fff;border-bottom:1px solid #E5E7EB}
.pk-sheet__t a{display:flex;align-items:center;justify-content:center;gap:4px;min-width:0;text-decoration:none;font-size:12px;font-weight:600;color:#475569;background:#F1F5F9;border-radius:999px;padding:6px 4px}
.pk-sheet__t a span{font-size:10.5px;font-weight:700;color:#64748B;background:#fff;border-radius:999px;padding:0 5px;line-height:1.6}
.pk-sheet__t a.on{background:#4904FD;color:#fff}
.pk-sheet__t a.on span{color:#4904FD;background:#fff}
.pk-sheet__b{overflow:auto;-webkit-overflow-scrolling:touch;padding:12px 14px 28px}
.pki{display:flex;gap:8px;align-items:flex-start;background:#fff;border:1px solid #E5E7EB;border-radius:9px;padding:5px 8px;margin-bottom:5px}
.pki .chk{margin:0;flex:0 0 auto;padding-top:2px}
.pki__d{flex:1;min-width:0}
.pki__d>summary{list-style:none;display:flex;gap:8px;align-items:baseline;cursor:pointer;padding:2px 0}
.pki__d>summary::-webkit-details-marker{display:none}
.pki__l{flex:1;font-size:12.5px;color:#111827;line-height:1.35}
.pki__b{padding:5px 0 2px;border-top:1px dashed #EEF2F7;margin-top:3px}
form.chk{display:flex;gap:4px;margin:0}
form.chk button{width:26px;height:24px;border-radius:7px;border:1px solid #E5E7EB;background:#fff;cursor:pointer;font-size:12px;line-height:1;color:#9CA3AF}
form.chk button.ok.on{background:#1E8E3E;border-color:#1E8E3E;color:#fff}
form.chk button.mid.on{background:#F2C200;border-color:#F2C200;color:#3B2F00}
form.chk button.ko.on{background:#D93025;border-color:#D93025;color:#fff}
form.chk button.nil.on{background:#F3F4F6;border-color:#CBD5E1;color:#374151}
.pk-row{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12.5px;padding:2px 0;color:#374151}
.pk-vide{font-size:12.5px;color:#6B7280}
@media(max-width:600px){.peek{padding:10px}.peek__panel{max-height:92vh;padding:16px}}
.volbar{margin:10px 20px 0;background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:11px 14px}
.volbar form{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:0}
.volbar label{font-size:12.5px;color:#374151;display:flex;align-items:center;gap:6px}
.volbar input[type=number]{width:88px;height:30px;border:1px solid #E5E7EB;border-radius:7px;padding:0 8px;font-size:13px}
.volbar button{border:0;border-radius:7px;padding:7px 12px;background:#4904FD;color:#fff;font-size:12.5px;font-weight:600;cursor:pointer}
.volbar .hint{font-size:12px;color:#6B7280}
.volbar details{margin-top:8px}
.volbar summary{cursor:pointer;font-size:12.5px;color:#4904FD;font-weight:600}
.voltable{width:100%;border-collapse:collapse;margin-top:8px;font-size:12.5px}
.voltable th{text-align:left;color:#6B7280;font-weight:600;font-size:10.5px;text-transform:uppercase;letter-spacing:.03em;padding:5px 6px;border-bottom:1px solid #E5E7EB}
.voltable td{padding:5px 6px;border-bottom:1px solid #F3F4F6}
.voltable form{display:flex;gap:6px;align-items:center;margin:0}
.voltable input[type=number]{width:74px;height:26px;border:1px solid #E5E7EB;border-radius:6px;padding:0 6px;font-size:12px}
.voltable button{background:#F3F4F6;color:#374151;padding:5px 9px;font-size:11.5px}
.tag-manual{font-size:10px;color:#8A6D00;background:#FEF7E0;border-radius:999px;padding:1px 6px;margin-left:5px}
@media(max-width:680px){.volbar{margin:10px 14px 0}}
.bhead__bar{display:flex;height:10px;border-radius:999px;background:#E5E7EB;overflow:hidden;margin:0 0 8px}
.bhead__bar span{display:block;height:100%}
.bhead__bar .g{background:#16A34A}
.bhead__bar .a{background:#F2B01E}
.bhead__bar .r{background:#DC2626}
.bhead__bar .b{background:#E5E7EB}
.dlg{width:min(560px,94vw);border:0;border-radius:16px;padding:0;box-shadow:0 24px 60px rgba(15,23,42,.28)}
.dlg::backdrop{background:rgba(15,23,42,.45)}
.dlg__h{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 16px;border-bottom:1px solid #E5E7EB}
.dlg__h strong{font-size:15px;color:#1B3A4B}
.dlg__b{padding:12px 16px 16px}
.bhead__row{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.bhead__sum{margin:0;font-size:12.5px;color:#475569;flex:1 1 220px;min-width:0}
.bhead__sum b{color:#1B3A4B}
.menus{display:flex;gap:6px;flex:0 0 auto}
.menu{position:relative}
.menu>summary{list-style:none;cursor:pointer;padding:7px 13px;border-radius:999px;background:#F1F5F9;font-size:13px;font-weight:600;color:#475569}
.menu>summary::-webkit-details-marker{display:none}
.menu[open]>summary{background:#4904FD;color:#fff}
.menu__b{position:absolute;right:0;top:calc(100% + 6px);min-width:210px;max-height:60vh;overflow:auto;background:#fff;border:1px solid #E5E7EB;border-radius:12px;box-shadow:0 14px 30px rgba(15,23,42,.16);padding:6px;z-index:60}
.menu__b a{display:block;padding:8px 10px;border-radius:8px;font-size:13px;color:#1F2937;text-decoration:none}
.menu__b a:hover{background:#F4F1FF;color:#4904FD}
.menu__e{display:block;padding:8px 10px;font-size:12px;color:#6B7280}
.menu__f{border-top:1px solid #E5E7EB;margin-top:4px;font-weight:600;color:#4904FD}
@media(max-width:680px){.bhead{padding:14px 14px 0}.board{padding:10px 14px 0}}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => (string) $board['title'],
    'navSub'    => trim(((string) ($board['code_rncp'] ?? '')) . ' · ' . count($members) . ' étudiant(s) · ' . (string) ($board['folder_name'] ?? ''), ' ·'),
    'navActive' => 'dashboard',
    'isAdmin'   => $isAdmin ?? false,
    'canCreate' => $canCreate ?? ($isAdmin ?? false),
]) ?>
<main class="boardmain">
<section class="bhead">
    <?php
    $kbChecks = (int) $totals['criteria'] + (int) $totals['savoir_faire'] + (int) $totals['savoirs'];
    $kbOk = (int) $totals['green'] + (int) $totals['savoir_faire_green'] + (int) $totals['savoirs_green'];
    $kbPct = $kbChecks > 0 ? (int) round(100 * $kbOk / max(1, $kbChecks)) : 0;
    $kbRed = (int) ($totals['red'] ?? 0);
    $kbAmber = (int) ($totals['amber'] ?? 0);
    $kbEmpty = max(0, $kbChecks - $kbOk - $kbRed - $kbAmber);
    $kbBase = max(1, $kbChecks);
    ?>
    <div class="bhead__bar" title="<?= $kbOk ?> validés, <?= $kbAmber ?> en cours, <?= $kbRed ?> à revoir, <?= $kbEmpty ?> non évalués sur <?= $kbChecks ?>">
        <?php foreach ([['g', $kbOk], ['a', $kbAmber], ['r', $kbRed], ['b', $kbEmpty]] as [$kbCls, $kbN]): ?>
            <?php $kbW = round(100 * (int) $kbN / $kbBase, 2); if ($kbW <= 0) { continue; } ?>
            <span class="<?= $kbCls ?>" style="width:<?= $kbW ?>%"></span>
        <?php endforeach; ?>
    </div>
    <div class="bhead__row">
        <p class="bhead__sum"><b><?= $kbPct ?> %</b> · <?= (int) $totals['cards'] ?> compétences · <?= (int) $totals['green'] ?>/<?= (int) $totals['criteria'] ?> critères · <?= (int) $totals['savoir_faire_green'] ?>/<?= (int) $totals['savoir_faire'] ?> savoir-faire · <?= (int) $totals['savoirs_green'] ?>/<?= (int) $totals['savoirs'] ?> savoirs</p>
        <div class="menus">
            <details class="menu">
                <summary>Vue</summary>
                <div class="menu__b">
                    <?php foreach ($members as $mb): ?>
                        <a href="<?= url('/eleve/apercu/' . (int) $mb['id']) ?>"><?= e(trim((string) ($mb['first_name'] ?? '') . ' ' . (string) ($mb['last_name'] ?? ''))) ?></a>
                    <?php endforeach; ?>
                    <?php if ($members === []): ?><span class="menu__e">Aucun étudiant inscrit.</span><?php endif; ?>
                    <a class="menu__f" href="<?= url('/formateur/' . (int) $board['id'] . '/etudiants') ?>">Gérer les étudiants</a>
                </div>
            </details>
            <details class="menu">
                <summary>Gérer</summary>
                <div class="menu__b">
                    <a href="#kb-volumes" data-dialog="kb-volumes">Horaires</a>
                    <a href="<?= url('/formateur/' . (int) $board['id'] . '/dossier') ?>">Dossier auditeur</a>
                    <a href="<?= url('/formateur/' . (int) $board['id'] . '/livret') ?>">Livret ECF</a>
                    <a href="<?= url('/formateur/' . (int) $board['id'] . '/etiquettes') ?>">Étiquettes</a>
                    <a href="<?= url('/admin/utilisateurs') ?>">Formateurs</a>
                    <a href="<?= url('/formateur/' . (int) $board['id'] . '/activite') ?>">Suivi de l’activité</a>
                </div>
            </details>
        </div>
    </div>
</section>

<?php
$vol = $volumes ?? ['total' => null, 'proposal' => 600.0, 'rows' => [], 'sum' => 0.0, 'mode' => 'reac'];
$hoursByCard = [];
foreach (($vol['rows'] ?? []) as $row) {
    $hoursByCard[(int) $row['card_id']] = $row;
}
$volLabel = $vol['total'] !== null
    ? rtrim(rtrim(number_format((float) $vol['total'], 1, ',', ' '), '0'), ',') . ' h'
    : 'non défini';
?>
<dialog id="kb-volumes" class="dlg">
    <form method="dialog" class="dlg__h"><strong>Horaires de la session</strong><button class="ghost small">Fermer</button></form>
    <div class="dlg__b">
<section class="volbar" style="margin:0">
    <form method="post" action="<?= url('/formateur/' . (int) $board['id'] . '/volumes') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="total">
        <label>Volume de la session
            <input type="number" step="0.5" min="0" max="9999" name="volume" value="<?= $vol['total'] !== null ? e((string) (float) $vol['total']) : '' ?>" placeholder="600"> h
        </label>
        <?php if ($vol['total'] !== null): ?>
            <label><input type="checkbox" name="reset" value="1"> réévaluer aussi les compétences ajustées à la main</label>
        <?php endif; ?>
        <button type="submit"><?= $vol['total'] !== null ? 'Enregistrer et répartir' : 'Proposer et répartir' ?></button>
        <span class="hint"><?= $vol['total'] !== null ? 'Réparti : ' . e(rtrim(rtrim(number_format((float) $vol['sum'], 1, ',', ' '), '0'), ',')) . ' h' : 'Aucun volume enregistré · proposition calculée sur ' . e((string) (float) $vol['proposal']) . ' h' ?></span>
    </form>
    <?php if (($vol['rows'] ?? []) !== []): ?>
    <details>
        <summary>Répartition par compétence</summary>
        <table class="voltable">
            <thead><tr><th>Compétence</th><th>Poids</th><th>Part</th><th>Heures</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($vol['rows'] as $row): ?>
                <tr>
                    <td><?= e(trim((string) $row['code'] . ' · ' . (string) $row['title'], ' ·')) ?><?= !empty($row['manual']) ? '<span class="tag-manual">ajusté</span>' : '' ?></td>
                    <td><?= (int) $row['weight'] ?></td>
                    <td><?= e(number_format((float) $row['part'] * 100, 1, ',', ' ')) ?> %</td>
                    <td>
                        <form method="post" action="<?= url('/formateur/' . (int) $board['id'] . '/volumes') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="card">
                            <input type="hidden" name="card_id" value="<?= (int) $row['card_id'] ?>">
                            <input type="number" step="0.5" min="0" max="9999" name="hours" value="<?= e((string) (float) $row['hours']) ?>">
                            <button type="submit">Fixer</button>
                        </form>
                    </td>
                    <td><?= e(rtrim(rtrim(number_format((float) $row['hours'], 1, ',', ' '), '0'), ',')) ?> h</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="hint">Le poids vient du nombre de critères, savoir-faire et savoirs de la compétence. Une valeur fixée à la main reste en place lors d'un nouveau volume, sauf réévaluation complète.</p>
    </details>
    <?php endif; ?>
</section>
    </div>
</dialog>

<div class="board">
<?php foreach ($columns as $column): ?>
    <section class="column" style="--column: <?= e($column['color']) ?>">
        <header class="column__head">
            <h2 class="column__title"><?= e($column['title']) ?></h2>
            <span class="column__count"><?= count($column['cards']) ?></span>
        </header>
        <div class="column__body">
        <?php if ($column['cards'] === []): ?>
            <p class="emptycol">Aucune compétence</p>
        <?php endif; ?>
        <?php foreach ($column['cards'] as $card): ?>
            <a class="card card--readonly" href="<?= url('/formateur/' . (int) $board['id'] . '?carte=' . (int) $card['id']) ?>">
                <?php if ($card['labels'] !== []): ?>
                <div class="card__labels">
                    <?php foreach ($card['labels'] as $label): ?>
                        <span class="lbl-pill" style="--label: <?= e($label['color']) ?>"><?= e($label['name']) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <h3 class="card__title">
                    <?php if (($card['competence_code'] ?? '') !== ''): ?><span class="card__code"><?= e($card['competence_code']) ?></span><?php endif; ?>
                    <?= e($card['title']) ?>
                </h3>
                <?php if (($card['description'] ?? '') !== ''): ?>
                    <p class="card__desc"><?= e(mb_strimwidth((string) $card['description'], 0, 140, '…')) ?></p>
                <?php endif; ?>
                <div class="card__badges">
                    <span class="card__badge">☑ <?= (int) $card['criteria_green'] ?>/<?= (int) $card['criteria_total'] ?></span>
                    <span class="card__badge">SF <?= (int) $card['savoir_faire_green'] ?>/<?= (int) $card['savoir_faire_total'] ?></span>
                    <span class="card__badge">S <?= (int) $card['savoirs_green'] ?>/<?= (int) $card['savoirs_total'] ?></span>
                    <span class="card__badge card__badge--pct"><?= (int) ($card['pct_valid'] ?? 0) ?> %</span>
                    <?php if (isset($hoursByCard[(int) $card['id']]) && (float) $hoursByCard[(int) $card['id']]['hours'] > 0): ?>
                        <span class="card__badge">🕰 <?= e(rtrim(rtrim(number_format((float) $hoursByCard[(int) $card['id']]['hours'], 1, ',', ' '), '0'), ',')) ?> h</span>
                    <?php endif; ?>
                </div>
                <?php
                $mbTotal = max(1, (int) ($card['cells_total'] ?? 0));
                ?>
                <div class="card__mbar" title="<?= (int) ($card['pct_valid'] ?? 0) ?> % validés, <?= (int) ($card['cells_ok'] ?? 0) ?> sur <?= (int) ($card['cells_total'] ?? 0) ?> cases">
                    <span class="g" style="width:<?= round(100 * (int) ($card['cells_ok'] ?? 0) / $mbTotal, 1) ?>%"></span>
                    <span class="a" style="width:<?= round(100 * (int) ($card['cells_part'] ?? 0) / $mbTotal, 1) ?>%"></span>
                    <span class="r" style="width:<?= round(100 * (int) ($card['cells_ko'] ?? 0) / $mbTotal, 1) ?>%"></span>
                    <span class="b" style="width:<?= round(100 * (int) ($card['cells_empty'] ?? 0) / $mbTotal, 1) ?>%"></span>
                </div>
                <footer class="card__foot">
                    <span class="card__assignees">
                        <?php foreach (array_slice($card['initials'], 0, 3) as $initials): ?>
                            <span class="init"><?= e($initials) ?></span>
                        <?php endforeach; ?>
                    </span>
                </footer>
            </a>
        <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>
</div>

<?php if (!empty($peek)): ?>
<?php
$p = $peek['card'];
$peekUrl = '/formateur/' . (int) $board['id'] . '/carte/' . (int) $p['id'];
?>
<div class="peek" role="dialog" aria-modal="true" aria-labelledby="peek-title">
    <a class="peek__back" href="<?= url('/formateur/' . (int) $board['id']) ?>" aria-label="Fermer la carte"></a>
    <div class="peek__panel">
        <div class="peek__head">
            <div>
                <?php if (($p['competence_code'] ?? '') !== ''): ?><span class="code"><?= e((string) $p['competence_code']) ?></span><?php endif; ?>
                <h2 id="peek-title"><?= e((string) $p['title']) ?></h2>
            </div>
            <a class="close" href="<?= url('/formateur/' . (int) $board['id']) ?>" aria-label="Fermer">×</a>
        </div>
        <?php if (($p['labels'] ?? []) !== []): ?>
            <div class="card__labels" style="margin-top:8px">
                <?php foreach ($p['labels'] as $label): ?>
                    <span class="lbl-pill" style="--label: <?= e((string) $label['color']) ?>"><?= e((string) $label['name']) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (false): ?>
        <p class="meta">
            <?= e((string) ($p['column_title'] ?? '')) ?>
            <?php if (!empty($p['due_date'])): ?> · échéance <?= e((string) $p['due_date']) ?><?php endif; ?>
            <?php if (!empty($p['completed_at'])): ?> · terminée<?php endif; ?>
        </p>
        <ul class="counts">
            <li>Critères <?= count($peek['criteria']) ?></li>
            <li>Savoir-faire <?= count($peek['savoir_faire']) ?></li>
            <li>Savoirs <?= count($peek['savoirs']) ?></li>
            <li>Élèves <?= count($peek['learners']) ?></li>
        </ul>
        <?php endif; ?>
        <?php
        $pkCellTotal = max(1, (int) ($p['cells_total'] ?? 0));
        ?>
        <div class="card__mbar" style="height:10px" title="<?= (int) ($p['pct_valid'] ?? 0) ?> % validés, <?= (int) ($p['cells_ok'] ?? 0) ?> sur <?= (int) ($p['cells_total'] ?? 0) ?> cases">
            <span class="g" style="width:<?= round(100 * (int) ($p['cells_ok'] ?? 0) / $pkCellTotal, 1) ?>%"></span>
            <span class="a" style="width:<?= round(100 * (int) ($p['cells_part'] ?? 0) / $pkCellTotal, 1) ?>%"></span>
            <span class="r" style="width:<?= round(100 * (int) ($p['cells_ko'] ?? 0) / $pkCellTotal, 1) ?>%"></span>
            <span class="b" style="width:<?= round(100 * (int) ($p['cells_empty'] ?? 0) / $pkCellTotal, 1) ?>%"></span>
        </div>
        <p class="pctline muted"><?= (int) ($p['pct_valid'] ?? 0) ?> %</p>
        <?php
        $pkBase = '/formateur/' . (int) $board['id'] . '/carte/' . (int) $p['id'];
        $pkLearners = $peek['learners'] ?? [];
        $pkTotal = count($pkLearners);
        $pkLabels = ['' => 'À venir', 'acquis' => 'Acquis', 'en_cours' => 'En cours', 'non_acquis' => 'Non acquis'];
        $pkCycle = ['', 'en_cours', 'acquis', 'non_acquis'];
        $pkNext = static function (string $s) use ($pkCycle): string {
            $pos = array_search($s, $pkCycle, true);
            return $pkCycle[(($pos === false ? 0 : (int) $pos) + 1) % 4];
        };
        $pkClass = static function (string $s): string {
            return $s === 'acquis' ? 'ok on' : ($s === 'en_cours' ? 'mid on' : ($s === 'non_acquis' ? 'ko on' : 'nil on'));
        };
        $pkSym = static function (string $s): string {
            return $s === 'acquis' ? '✓' : ($s === 'en_cours' ? '~' : ($s === 'non_acquis' ? '✕' : '·'));
        };
        $pkLists = [
            'criteres'     => ['Critères', 'criterion', $peek['criteria']],
            'savoir-faire' => ['Savoir-faire', 'item', $peek['savoir_faire']],
            'savoirs'      => ['Savoirs', 'item', $peek['savoirs']],
        ];
        ?>
        <div class="pk-launch">
            <?php foreach ($pkLists as $pkKey => [$pkTitle, , $pkRows]): ?>
                <a href="#pk-<?= e($pkKey) ?>"><span><?= e($pkTitle) ?></span><b><?= count($pkRows) ?></b></a>
            <?php endforeach; ?>
        </div>

        <?php foreach ($pkLists as $pkKey => [$pkTitle, $pkKind, $pkRows]): ?>
            <div class="pk-sheet" id="pk-<?= e($pkKey) ?>">
                <a class="pk-sheet__back" href="#" aria-label="Fermer"></a>
                <div class="pk-sheet__c">
                    <div class="pk-sheet__h">
                        <span><?= e($pkTitle) ?></span>
                        <a href="#" aria-label="Fermer">✕</a>
                    </div>
                    <div class="pk-sheet__t">
                        <?php foreach ($pkLists as $pkKey2 => [$pkTitle2, , $pkRows2]): ?>
                            <a class="<?= $pkKey2 === $pkKey ? 'on' : '' ?>" href="#pk-<?= e($pkKey2) ?>"><?= e($pkTitle2) ?><span><?= count($pkRows2) ?></span></a>
                        <?php endforeach; ?>
                    </div>
                    <div class="pk-sheet__b">
                        <?php foreach ($pkRows as $pkLine): ?>
                            <?php
                            $pkCur = '';
                            $pkOk = 0;
                            $pkSeen = 0;
                            foreach ($pkLearners as $pkM) {
                                $s = (string) ($pkLine['states'][(int) $pkM['id']] ?? '');
                                if ($s === '') {
                                    continue;
                                }
                                $pkSeen++;
                                if ($s === 'acquis') {
                                    $pkOk++;
                                }
                                $pkCur = $s;
                            }
                            ?>
                            <div class="pki" data-ok="<?= (int) $pkOk ?>" data-total="<?= (int) $pkTotal ?>">
                                <?php if ($pkTotal > 0): ?>
                                    <form class="chk" method="post" action="<?= url($pkBase) ?>" data-ajax="1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="do" value="check_all">
                                        <input type="hidden" name="kind" value="<?= e($pkKind) ?>">
                                        <input type="hidden" name="item" value="<?= (int) $pkLine['id'] ?>">
                                        <input type="hidden" name="tab" value="<?= e($pkKey) ?>">
                                        <input type="hidden" name="etudiant" value="0">
                                        <input type="hidden" name="state" value="<?= e($pkNext($pkCur)) ?>">
                                        <button class="<?= $pkClass($pkCur) ?>" type="submit" data-state="<?= e($pkCur) ?>"><?= $pkSym($pkCur) ?></button>
                                    </form>
                                <?php endif; ?>
                                <details class="pki__d">
                                    <summary>
                                        <span class="pki__l"><?= e((string) $pkLine['label']) ?></span>
                                        <span class="count" data-role="group-count"><?= (int) $pkOk ?>/<?= (int) $pkTotal ?></span>
                                    </summary>
                                    <div class="pki__b">
                                        <?php foreach ($pkLearners as $pkM): ?>
                                            <?php $pkMine = (string) ($pkLine['states'][(int) $pkM['id']] ?? ''); ?>
                                            <div class="pk-row">
                                                <span><?= e($pkM['first_name'] . ' ' . $pkM['last_name']) ?></span>
                                                <form class="chk" method="post" action="<?= url($pkBase) ?>" data-ajax="1">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="do" value="check">
                                                    <input type="hidden" name="kind" value="<?= e($pkKind) ?>">
                                                    <input type="hidden" name="item" value="<?= (int) $pkLine['id'] ?>">
                                                    <input type="hidden" name="member" value="<?= (int) $pkM['id'] ?>">
                                                    <input type="hidden" name="etudiant" value="0">
                                                    <input type="hidden" name="tab" value="<?= e($pkKey) ?>">
                                                    <input type="hidden" name="state" value="<?= e($pkNext($pkMine)) ?>">
                                                    <button class="<?= $pkClass($pkMine) ?>" type="submit" data-state="<?= e($pkMine) ?>"><?= $pkSym($pkMine) ?></button>
                                                </form>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($pkRows === []): ?><p class="pk-vide">Aucun élément enregistré.</p><?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="foot">
            <a class="primary" href="<?= url($peekUrl) ?>">Ouvrir la fiche complète</a>
            <a class="ghost" href="<?= url($peekUrl . '/commentaires') ?>">Commentaires</a>
            <a class="ghost" href="<?= url($peekUrl . '/activites') ?>">Activités</a>
            <a class="ghost" href="<?= url($peekUrl . '/cahier') ?>">Cahier de texte</a>
            <a class="ghost" href="<?= url('/formateur/' . (int) $board['id']) ?>">Fermer</a>
        </div>
    </div>
</div>
<?php endif; ?>
</main>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
<script src="<?= url('/public/js/kompboard-checks.js') ?>?v=<?= e($kbVersion) ?>" defer></script>
<script src="<?= url('/public/js/kompboard-ui.js') ?>?v=<?= e($kbVersion) ?>" defer></script>
</body>
</html>
