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
.bhead{display:flex;justify-content:space-between;align-items:flex-end;gap:14px;flex-wrap:wrap;padding:18px 20px 4px}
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
.init{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:50%;background:#4904FD;color:#fff;font-size:10px;font-weight:600;margin-left:-4px;border:2px solid #fff}
.card__assignees{display:flex;align-items:center}
.emptycol{padding:14px;color:#94a3b8;font-size:13px;text-align:center}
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
    <div>
        <h1>Plateau de la formation</h1>
        <p class="meta"><?= (int) $totals['cards'] ?> compétence(s) · <?= (int) $totals['criteria'] ?> critères · <?= (int) $totals['savoir_faire'] ?> savoir-faire · <?= (int) $totals['savoirs'] ?> savoirs</p>
    </div>
    <div class="kpis">
        <span class="kpi">Critères <b><?= (int) $totals['green'] ?>/<?= (int) $totals['criteria'] ?></b> au vert</span>
        <span class="kpi">Savoir-faire <b><?= (int) $totals['savoir_faire_green'] ?>/<?= (int) $totals['savoir_faire'] ?></b></span>
        <span class="kpi">Savoirs <b><?= (int) $totals['savoirs_green'] ?>/<?= (int) $totals['savoirs'] ?></b></span>
        <a class="kpi" href="<?= url('/formateur/' . (int) $board['id'] . '/etudiants') ?>" style="text-decoration:none">Étudiants <b><?= count($members) ?></b></a>
        <a class="kpi" href="<?= url('/formateur/' . (int) $board['id'] . '/dossier') ?>" style="text-decoration:none">Dossier auditeur</a>
        <a class="kpi" href="<?= url('/formateur/' . (int) $board['id'] . '/activite') ?>" style="text-decoration:none">Suivi de l’activité</a>
    </div>
</section>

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
            <a class="card card--readonly" href="<?= url('/formateur/' . (int) $board['id'] . '/carte/' . (int) $card['id']) ?>">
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
</main>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body>
</html>
