<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dossier auditeur · <?= e((string) $board['title']) ?></title>
<style>
@page{size:A4;margin:16mm}
body{font:12px/1.45 "Liberation Serif",Georgia,serif;color:#111827;margin:0;background:#fff}
.sheet{max-width:190mm;margin:0 auto;padding:10mm 0}
header{border-bottom:2px solid #1B3A4B;padding-bottom:8px;margin-bottom:14px}
header .brand{font:600 10px/1.2 system-ui,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#4904FD}
h1{font-size:19px;margin:4px 0 2px;color:#1B3A4B}
.meta{font:11px/1.5 system-ui,sans-serif;color:#4B5563}
h2{font-size:13px;margin:18px 0 6px;color:#1B3A4B;border-bottom:1px solid #D1D5DB;padding-bottom:3px}
h3{font-size:12px;margin:12px 0 4px;color:#374151}
table{width:100%;border-collapse:collapse;font:10.5px/1.35 system-ui,sans-serif;margin:0 0 8px}
th{background:#F3F4F6;text-align:left;padding:5px 6px;border-bottom:1px solid #D1D5DB;font-size:9.5px;text-transform:uppercase;letter-spacing:.03em;color:#4B5563}
td{padding:5px 6px;border-bottom:1px solid #E5E7EB;vertical-align:top}
tfoot td{font-weight:600;background:#FAFAFB}
.kpi{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 4px}
.kpi div{flex:1;min-width:90px;border:1px solid #D1D5DB;border-radius:4px;padding:6px 8px}
.kpi b{display:block;font:600 15px/1.2 system-ui,sans-serif;color:#1B3A4B}
.kpi span{font:9.5px/1.3 system-ui,sans-serif;text-transform:uppercase;letter-spacing:.03em;color:#6B7280}
.note{font:10px/1.5 system-ui,sans-serif;color:#6B7280;margin:6px 0 0}
.st-acquis{color:#137333;font-weight:600}
.st-en_cours{color:#8A6D00}
.st-a_consolider{color:#B3261E;font-weight:600}
.st-a_venir{color:#6B7280}
.bar{font:10px/1.3 system-ui,sans-serif;color:#4B5563}
footer{margin-top:16px;border-top:1px solid #D1D5DB;padding-top:6px;font:9.5px/1.4 system-ui,sans-serif;color:#6B7280}
.print{font:12px/1.4 system-ui,sans-serif;margin:0 0 12px;padding:8px 10px;background:#EEF2FF;border:1px solid #E0E7FF;border-radius:6px;color:#3730A3}
@media print{.print{display:none}body{font-size:11px}.sheet{padding:0}tr{page-break-inside:avoid}}
</style>
</head>
<body>
<div class="sheet">
<p class="print">Pour enregistrer en PDF : Ctrl+P, puis « Enregistrer au format PDF ». Le bloc bleu ne sera pas imprimé.</p>

<header>
    <div class="brand">kompBoard · dossier auditeur</div>
    <h1><?= e((string) $board['title']) ?></h1>
    <p class="meta">
        <?php if ((string) ($board['code_rncp'] ?? '') !== ''): ?>Titre RNCP <?= e((string) $board['code_rncp']) ?> · <?php endif; ?>
        <?php if ($session !== null && (string) ($session['label'] ?? '') !== ''): ?>Session <?= e((string) $session['label']) ?> · <?php endif; ?>
        <?php if ($session !== null && (string) ($session['start_date'] ?? '') !== ''): ?>du <?= e(substr((string) $session['start_date'], 0, 10)) ?><?php endif; ?>
        <?php if ($session !== null && (string) ($session['end_date'] ?? '') !== ''): ?> au <?= e(substr((string) $session['end_date'], 0, 10)) ?><?php endif; ?>
    </p>
    <p class="meta">Dossier généré le <?= e($generatedAt) ?> · <?= count($learners) ?> apprenant(s) · <?= count($cards) ?> compétence(s)</p>
</header>

<h2>1. Synthèse</h2>
<div class="kpi">
    <div><b><?= count($learners) ?></b><span>Apprenants</span></div>
    <div><b><?= count($cards) ?></b><span>Compétences</span></div>
    <div><b><?= (int) $critCoverage ?> %</b><span>Critères acquis</span></div>
    <div><b><?= (int) $itemCoverage ?> %</b><span>Savoir-faire et savoirs</span></div>
    <div><b><?= count($notebook) ?></b><span>Séances tracées</span></div>
    <div><b><?= count($checks) ?></b><span>Évaluations récentes</span></div>
    <div><b><?= (int) $teamComments ?></b><span>Notes internes</span></div>
    <div><b><?= (int) $learnerComments ?></b><span>Échanges élèves</span></div>
</div>

<h2>2. Couverture des compétences</h2>
<table>
    <thead><tr><th>Code</th><th>Compétence</th><th>Critères</th><th>Acquise</th><th>En cours</th><th>À consolider</th><th>SF et savoirs</th></tr></thead>
    <tbody>
    <?php foreach ($cards as $card): ?>
        <tr>
            <td><?= e((string) ($card['competence_code'] ?? '')) ?></td>
            <td><?= e((string) $card['title']) ?></td>
            <td><?= (int) $card['criteria_total'] ?></td>
            <td class="st-acquis"><?= (int) $card['acquis'] ?>/<?= (int) $card['learner_count'] ?></td>
            <td class="st-en_cours"><?= (int) $card['started'] ?></td>
            <td class="st-a_consolider"><?= (int) $card['consolidate'] ?></td>
            <td><?= (int) $card['items_total'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="note">Une compétence est comptée acquise pour un apprenant lorsque tous ses critères sont acquis, et à consolider dès qu'un élément est marqué non acquis.</p>

<h2>3. Situation par apprenant</h2>
<table>
    <thead><tr><th>Apprenant</th><th>Acquises</th><th>En cours</th><th>À consolider</th><th>À venir</th></tr></thead>
    <tbody>
    <?php foreach ($learnerRows as $learner): ?>
        <tr>
            <td><?= e(trim((string) $learner['first_name'] . ' ' . (string) $learner['last_name'])) ?></td>
            <td class="st-acquis"><?= (int) $learner['counts']['acquis'] ?></td>
            <td class="st-en_cours"><?= (int) $learner['counts']['en_cours'] ?></td>
            <td class="st-a_consolider"><?= (int) $learner['counts']['a_consolider'] ?></td>
            <td class="st-a_venir"><?= (int) $learner['counts']['a_venir'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<h2>4. Cahier de texte et supports</h2>
<?php if ($notebook === []): ?>
    <p class="note">Aucune séance enregistrée sur cette session.</p>
<?php else: ?>
<table>
    <thead><tr><th>Date</th><th>Contenu</th><th>Compétence</th><th>Formateur</th><th>Support</th></tr></thead>
    <tbody>
    <?php foreach ($notebook as $note): ?>
        <tr>
            <td><?= e((string) ($note['session_date'] ?? '')) ?></td>
            <td><?= e((string) $note['title']) ?></td>
            <td><?= e((string) ($note['competence_code'] ?? '')) ?></td>
            <td><?= e(trim((string) ($note['first_name'] ?? '') . ' ' . (string) ($note['last_name'] ?? ''))) ?></td>
            <td><?= e((string) ($note['file_name'] ?? '—')) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<h2>5. Journal des évaluations</h2>
<?php if ($checks === []): ?>
    <p class="note">Aucune évaluation enregistrée.</p>
<?php else: ?>
<table>
    <thead><tr><th>Date</th><th>Apprenant</th><th>Compétence</th><th>Critère</th><th>État</th><th>Évaluateur</th></tr></thead>
    <tbody>
    <?php foreach ($checks as $check): ?>
        <tr>
            <td><?= e((string) $check['checked_at']) ?></td>
            <td><?= e(trim((string) ($check['student_first'] ?? '') . ' ' . (string) ($check['student_last'] ?? ''))) ?></td>
            <td><?= e((string) ($check['competence_code'] ?? '')) ?></td>
            <td><?= e((string) $check['criterion']) ?></td>
            <td class="st-<?= e((string) $check['state']) ?>"><?= e((string) $check['state']) ?></td>
            <td><?= e(trim((string) ($check['trainer_first'] ?? '') . ' ' . (string) ($check['trainer_last'] ?? ''))) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="note">Les cent vingt évaluations les plus récentes sont listées ; l'ensemble des états reste consultable dans l'application, compétence par compétence.</p>
<?php endif; ?>

<footer>
    Dossier produit automatiquement par kompBoard <?= e($kbVersion) ?> à partir des évaluations, séances et échanges saisis par l'équipe pédagogique.
    Il atteste du suivi des compétences de la session ; il ne remplace pas les pièces administratives et pédagogiques exigées par ailleurs.
</footer>
</div>
</body>
</html>
