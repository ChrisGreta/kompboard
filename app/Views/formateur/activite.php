<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Suivi de l’activité · <?= e((string) $board['title']) ?></title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>
<?= \App\Core\View::partial('_navcss') ?>
main{padding:18px 20px 40px;max-width:1000px}
h1{margin:0 0 4px;font-size:19px;color:#1B3A4B}
.sub{margin:0 0 14px;font-size:13px;color:#6B7280}
.filters{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 14px}
select{height:34px;border:1px solid #E5E7EB;border-radius:8px;padding:0 10px;font-size:13px;background:#fff}
.btn{display:inline-block;border:0;border-radius:8px;padding:8px 13px;background:#4904FD;color:#fff;font-size:13px;font-weight:600;text-decoration:none;cursor:pointer}
.btn.ghost{background:#F3F4F6;color:#374151}
table{width:100%;border-collapse:collapse;font-size:13px;background:#fff;border:1px solid #E5E7EB;border-radius:12px;overflow:hidden}
th{background:#F9FAFB;text-align:left;padding:8px;font-size:10.5px;text-transform:uppercase;letter-spacing:.03em;color:#4B5563;border-bottom:1px solid #E5E7EB}
td{padding:8px;border-bottom:1px solid #F3F4F6;vertical-align:top}
tr:last-child td{border-bottom:0}
.st{font-weight:600}
.st-acquis{color:#137333}
.st-en_cours{color:#8A6D00}
.st-non_acquis{color:#B3261E}
.st-none{color:#9CA3AF}
.when{font-variant-numeric:tabular-nums;color:#6B7280;white-space:nowrap}
@media(max-width:720px){td,th{font-size:12px}}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => (string) $board['title'],
    'navSub'    => 'Suivi de l’activité',
    'navActive' => 'dashboard',
    'isAdmin'   => true,
    'canCreate' => true,
]) ?>
<main>
<h1>Suivi de l’activité</h1>
<p class="sub">Chaque validation d’un critère ou d’un savoir-faire, avec son auteur, l’élève concerné et l’état précédent.</p>

<form class="filters" method="get" action="<?= url('/formateur/' . (int) $board['id'] . '/activite') ?>">
    <select name="etudiant" aria-label="Élève">
        <option value="0">Tous les élèves</option>
        <?php foreach ($learners as $l): ?>
            <option value="<?= (int) $l['id'] ?>" <?= (int) $l['id'] === $memberId ? 'selected' : '' ?>><?= e($l['first_name'] . ' ' . $l['last_name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="carte" aria-label="Compétence">
        <option value="0">Toutes les compétences</option>
        <?php foreach ($cards as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $cardId ? 'selected' : '' ?>><?= e(trim((string) ($c['competence_code'] ?? '') . ' · ' . (string) $c['title'], ' ·')) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filtrer</button>
    <a class="btn ghost" href="<?= url('/formateur/' . (int) $board['id'] . '/activite') ?>">Réinitialiser</a>
</form>

<?php if (($rows ?? []) === []): ?>
    <p class="sub">Aucune validation enregistrée pour ces filtres. Le journal démarre avec la version 0.17.0 : les états saisis auparavant restent visibles sur les cartes mais n’ont pas d’historique.</p>
<?php else: ?>
<table>
    <thead>
    <tr><th>Quand</th><th>Élève</th><th>Compétence</th><th>Élément</th><th>Avant</th><th>Après</th><th>Validé par</th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
        <tr>
            <td class="when"><?= e((string) $row['created_at']) ?></td>
            <td><?= e(trim((string) ($row['student_first'] ?? '') . ' ' . (string) ($row['student_last'] ?? ''))) ?></td>
            <td><?= e(trim((string) ($row['competence_code'] ?? '') . ' · ' . (string) ($row['card_title'] ?? ''), ' ·')) ?></td>
            <td><?= e((string) ($row['label'] ?? '')) ?><span class="sub"> <?= ($row['target_kind'] ?? '') === 'criterion' ? 'critère' : 'savoir-faire / savoir' ?></span></td>
            <td class="st-<?= ($row['old_state'] ?? '') === '' ? 'none' : e((string) $row['old_state']) ?>"><?= e((string) ($row['old_state'] ?? '') !== '' ? (string) $row['old_state'] : 'à venir') ?></td>
            <td class="st-<?= e((string) ($row['new_state'] ?? '')) ?>"><?= e((string) ($row['new_state'] ?? '')) ?></td>
            <td><?= e(trim((string) ($row['trainer_first'] ?? '') . ' ' . (string) ($row['trainer_last'] ?? ''))) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="sub" style="margin-top:10px">Les trois cents dernières validations sont affichées ; affinez par élève ou par compétence pour remonter plus loin.</p>
<?php endif; ?>
</main>
<footer style="text-align:center;color:#9CA3AF;font-size:11px">KompBoard <?= e($kbVersion) ?></footer>
</body>
</html>
