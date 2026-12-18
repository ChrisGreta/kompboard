<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Étiquettes · <?= e((string) $board['title']) ?></title>
<style>
<?= \App\Core\View::partial('_navcss') ?>
main{padding:18px 20px 40px;max-width:920px}
h1{margin:0 0 4px;font-size:19px;color:#1B3A4B}
.sub{margin:0 0 14px;font-size:13px;color:#6B7280}
.panel{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:16px;margin:0 0 12px}
.panel h2{margin:0 0 4px;font-size:15px;color:#1B3A4B}
.tag{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11.5px;color:#fff;background:var(--l,#64748b)}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;background:#F9FAFB;color:#4B5563;font-size:10.5px;text-transform:uppercase;letter-spacing:.03em;padding:7px 8px;border-bottom:1px solid #E5E7EB}
td{padding:7px 8px;border-bottom:1px solid #F3F4F6}
input[type=text],input[type=color],select{border:1px solid #E5E7EB;border-radius:8px;padding:7px 9px;font-size:13px}
.cards{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0 10px;max-height:220px;overflow:auto}
.cards label{font-size:12.5px;display:flex;gap:5px;align-items:center;background:#F9FAFB;border-radius:7px;padding:4px 8px}
.btn{border:0;border-radius:8px;padding:8px 14px;background:#4904FD;color:#fff;font-size:13px;font-weight:600;cursor:pointer}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => (string) $board['title'],
    'navSub'    => 'Étiquettes de la session',
    'navActive' => 'dashboard',
    'isAdmin'   => $isAdmin ?? false,
    'canCreate' => $canEdit ?? false,
]) ?>
<main>
<h1>Étiquettes de la session</h1>
<p class="sub">Une étiquette générique décrit un domaine d’intervention ; elle sert à proposer les chargés de formation et à regrouper les compétences.</p>

<section class="panel">
    <h2>Étiquettes utilisées</h2>
    <?php if ($labels === []): ?>
        <p class="sub">Aucune étiquette rattachée pour l’instant.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Étiquette</th><th>Compétences</th></tr></thead>
        <tbody>
        <?php foreach ($labels as $l): ?>
            <tr>
                <td><span class="tag" style="--l: <?= e((string) $l['color']) ?>"><?= e((string) $l['name']) ?></span></td>
                <td><?= (int) $l['cards'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<?php if (!empty($canEdit)): ?>
<section class="panel">
    <h2>Créer et rattacher une étiquette</h2>
    <form method="post" action="<?= url('/formateur/' . (int) $board['id'] . '/etiquettes') ?>">
        <?= csrf_field() ?>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px">
            <input type="text" name="name" placeholder="Informatique, Gestion de projet…" required style="min-width:260px">
            <input type="color" name="color" value="#64748b" aria-label="Couleur">
        </div>
        <p class="sub" style="margin:0 0 4px">Compétences à étiqueter</p>
        <div class="cards">
            <?php foreach ($cards as $c): ?>
                <label><input type="checkbox" name="cards[]" value="<?= (int) $c['id'] ?>"><?= e(trim((string) ($c['competence_code'] ?? '') . ' ' . mb_strimwidth((string) $c['title'], 0, 46, '…'), ' ')) ?></label>
            <?php endforeach; ?>
        </div>
        <button class="btn" type="submit">Enregistrer l’étiquette</button>
    </form>
</section>
<?php endif; ?>
</main>
<footer style="text-align:center;color:#9CA3AF;font-size:11px">KompBoard <?= e($kbVersion) ?></footer>
</body>
</html>
