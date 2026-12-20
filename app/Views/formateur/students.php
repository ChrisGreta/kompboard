<?php $kbVersion = $version ?? trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Étudiants · <?= e($board['title']) ?></title>
<style>
<?= \App\Core\View::partial('_navcss') ?>
.panel{background:#fff;border:1px solid var(--bord);border-radius:12px;padding:16px;margin:0 0 16px}
.panel h2{margin:0 0 4px;font-size:16px;color:var(--marine)}
.panel p.sub2{margin:0 0 14px;font-size:13px;color:#6B7280}
table.t{width:100%;border-collapse:collapse;font-size:13px}
table.t th{text-align:left;background:#F9FAFB;color:#4B5563;font-size:11px;text-transform:uppercase;padding:8px;border-bottom:1px solid var(--bord)}
table.t td{padding:8px;border-bottom:1px solid #F3F4F6}
input[type=text],input[type=email]{height:34px;border:1px solid var(--bord);border-radius:8px;padding:0 10px;font-size:13px}
.btn{height:34px;border:0;border-radius:8px;padding:0 14px;font-size:13px;font-weight:600;cursor:pointer;background:var(--violet);color:#fff}
.btn.ghost{background:#F3F4F6;color:#374151}
.btn.danger{background:#FDECEA;color:#B3261E}
.formrow{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.flash{border-radius:10px;padding:10px 12px;font-size:13px;margin:0 0 14px}
.flash.success{background:#E7F6EC;color:#1E6B33}
.flash.error{background:#FDECEA;color:#B3261E}
.tag{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;background:#EEF2FF;color:#3730A3}
.tag.off{background:#F3F4F6;color:#6B7280}
.vide{color:#6B7280;font-size:13px}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => (string) $board['title'],
    'navSub'    => ($session['label'] ?? '') !== '' ? ('Session ' . $session['label']) : 'Étudiants de la session',
    'navActive' => 'dashboard',
    'isAdmin'   => $isAdmin ?? false,
]) ?>
<main>
<p><a href="<?= url('/formateur/' . (int) $board['id']) ?>" style="color:var(--violet);text-decoration:none;font-size:13px">← Retour au plateau</a></p>
<?php foreach (($flashes ?? []) as $flash): ?>
    <div class="flash <?= e($flash['type'] ?? 'success') ?>"><?= e($flash['message'] ?? '') ?></div>
<?php endforeach; ?>

<section class="panel">
    <h2>Étudiants de la session</h2>
    <p class="sub2"><?= count($students) ?> étudiant(s) rattaché(s) à ce tableau. Un étudiant n appartient qu à une session.</p>
    <?php if ($students === []): ?>
        <p class="vide">Aucun étudiant pour l instant.</p>
    <?php else: ?>
    <table class="t">
        <thead><tr><th>Nom</th><th>Prénom</th><th>Email</th><th>État</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($students as $student): ?>
            <tr>
                <td><?= e((string) $student['last_name']) ?></td>
                <td><?= e((string) $student['first_name']) ?></td>
                <td><?= e((string) ($student['email'] ?? '')) ?></td>
                <td><span class="tag <?= (int) $student['active'] === 1 ? '' : 'off' ?>"><?= (int) $student['active'] === 1 ? 'actif' : 'inactif' ?></span></td>
                <td>
                    <?php if (!empty($isAdmin)): ?>
                        <a class="btn ghost" href="<?= url('/eleve/apercu/' . (int) $student['id']) ?>">Vue apprenant</a>
                    <?php endif; ?>
                    <form method="post" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                        <button class="btn ghost" type="submit"><?= (int) $student['active'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                    </form>
                    <form method="post" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                        <button class="btn danger" type="submit">Retirer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Ajouter un étudiant</h2>
    <form class="formrow" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="text" name="first_name" placeholder="Prénom" required>
        <input type="text" name="last_name" placeholder="Nom" required>
        <input type="email" name="email" placeholder="Email (facultatif)">
        <button class="btn" type="submit">Ajouter</button>
    </form>
</section>

<section class="panel">
    <h2>Importer un CSV</h2>
    <p class="sub2">Colonnes attendues : prénom ; nom ; email. Séparateur point-virgule ou virgule, en-tête facultative.</p>
    <form class="formrow" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="import">
        <input type="file" name="csv" accept=".csv,text/csv" required>
        <button class="btn" type="submit">Importer dans cette session</button>
    </form>
</section>
</main>
<footer>kompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body>
</html>
