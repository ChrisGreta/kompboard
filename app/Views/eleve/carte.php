<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e((string) $card['title']) ?> · kompBoard</title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>
body{margin:0;background:#F7F7FA;font:15px/1.5 system-ui,-apple-system,Segoe UI,sans-serif;color:#1F2937}
.top{background:#1B3A4B;color:#fff;padding:12px 16px;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.top b{font-size:14px;font-weight:600}
.top nav{display:flex;gap:12px}
.top nav a{color:#CBD5E1;font-size:12px;text-decoration:none}
.wrap{max-width:760px;margin:0 auto;padding:18px 18px 40px}
.back{display:inline-block;margin:0 0 10px;font-size:13px;color:#4904FD;text-decoration:none}
h1{margin:0;font-size:19px;color:#1B3A4B}
.code{font-size:11px;letter-spacing:.04em;text-transform:uppercase;color:#6B7280}
.desc{margin:10px 0 0;font-size:14px;color:#374151;white-space:pre-wrap}
.card2{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:14px;margin:0 0 10px}
.card2 h2{margin:0 0 8px;font-size:14px;color:#1B3A4B}
ul.lines{list-style:none;margin:0;padding:0}
ul.lines li{display:flex;gap:8px;font-size:13px;padding:6px 0;border-bottom:1px solid #F1F2F6}
ul.lines li:last-child{border-bottom:0}
.ic{width:18px;flex:0 0 18px;text-align:center}
li.s-acquis .ic{color:#1E8E3E}
li.s-en_cours .ic{color:#C79A00}
li.s-non_acquis .ic{color:#D93025}
li.s- .ic{color:#CBD5E1}
.msg{border-left:3px solid #E5E7EB;padding:8px 0 8px 10px;margin:0 0 8px}
.msg.me{border-color:#4904FD}
.who{font-size:11px;color:#6B7280;margin:0 0 2px}
.msg p{margin:0;font-size:13px;white-space:pre-wrap}
textarea{width:100%;min-height:80px;border:1px solid #E5E7EB;border-radius:8px;padding:8px 10px;font:inherit;font-size:13px}
.btn{display:inline-block;border:0;border-radius:8px;padding:8px 13px;background:#4904FD;color:#fff;font-size:13px;font-weight:600;cursor:pointer;margin-top:8px}
.flash{padding:10px 12px;border-radius:8px;font-size:13px;margin:0 0 12px}
.flash.success{background:#E6F4EA;color:#137333}
footer{text-align:center;color:#9CA3AF;font-size:11px;margin:18px 0 0}
</style>
</head>
<body>
<?php if ((int) \App\Core\Session::get('student_preview', 0) === 1): ?>
<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 14px;background:#4904FD;color:#fff;font:600 13px/1.35 system-ui,sans-serif">
    <span>Aperçu — vue apprenant</span>
    <a href="<?= url('/eleve/apercu/sortie') ?>" style="color:#fff;font-weight:700;text-decoration:underline">Quitter l’aperçu</a>
</div>
<?php endif; ?>

<div class="top">
    <b><?= e((string) $student['first_name'] . ' ' . (string) $student['last_name']) ?></b>
    <nav>
        <a href="<?= url('/eleve/tableau') ?>">Ma progression</a>
        <a href="<?= url('/eleve/cahier') ?>">Cahier de texte</a>
        <a href="<?= url('/eleve/sortie') ?>">Quitter</a>
    </nav>
</div>
<div class="wrap">
<a class="back" href="<?= url('/eleve/tableau') ?>">← Ma progression</a>

<?php foreach (($flashes ?? []) as $f): ?>
    <p class="flash <?= e((string) ($f['type'] ?? 'success')) ?>"><?= e((string) ($f['message'] ?? '')) ?></p>
<?php endforeach; ?>

<section class="card2">
    <span class="code"><?= e((string) ($card['competence_code'] ?? '')) ?></span>
    <h1><?= e((string) $card['title']) ?></h1>
    <?php if ((string) ($card['description'] ?? '') !== ''): ?><p class="desc"><?= e((string) $card['description']) ?></p><?php endif; ?>
    <?php if ((string) ($card['due_date'] ?? '') !== ''): ?><p class="who" style="margin-top:8px">Échéance : <?= e(substr((string) $card['due_date'], 0, 10)) ?></p><?php endif; ?>
</section>

<?php if ($criteria !== []): ?>
<section class="card2">
    <h2>Critères d’évaluation</h2>
    <ul class="lines">
        <?php foreach ($criteria as $line): $s = (string) ($line['state'] ?? ''); ?>
            <li class="s-<?= e($s) ?>">
                <span class="ic"><?= $s === 'acquis' || $s === 'satisfait' ? '✓' : ($s === 'en_cours' || $s === 'partiel' ? '~' : ($s === 'non_acquis' || $s === 'non_satisfait' ? '✕' : '·')) ?></span>
                <span><?= e((string) $line['label']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if ($items !== []): ?>
<section class="card2">
    <h2>Savoir-faire et savoirs</h2>
    <ul class="lines">
        <?php foreach ($items as $line): $s = (string) ($line['state'] ?? ''); ?>
            <li class="s-<?= e($s) ?>">
                <span class="ic"><?= $s === 'acquis' || $s === 'fait' ? '✓' : ($s === 'en_cours' ? '~' : ($s === 'non_acquis' || $s === 'non_fait' ? '✕' : '·')) ?></span>
                <span><?= e((string) $line['label']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="card2">
    <h2>Échange avec le formateur</h2>
    <?php if ($comments === []): ?><p class="who">Aucun message pour cette compétence.</p><?php endif; ?>
    <?php foreach ($comments as $cm): ?>
        <?php $fromStudent = (int) ($cm['student_id'] ?? 0) > 0; ?>
        <div class="msg <?= $fromStudent ? 'me' : '' ?>">
            <p class="who"><?= $fromStudent ? 'Vous' : e(trim((string) ($cm['first_name'] ?? '') . ' ' . (string) ($cm['last_name'] ?? '')) ?: 'Formateur') ?> · <?= e((string) ($cm['created_at'] ?? '')) ?></p>
            <p><?= e((string) $cm['body']) ?></p>
        </div>
    <?php endforeach; ?>
    <form method="post" action="<?= url('/eleve/carte/' . (int) $card['id']) ?>">
        <?= csrf_field() ?>
        <textarea name="body" placeholder="Poser une question sur cette compétence…"></textarea>
        <button class="btn" type="submit">Envoyer au formateur</button>
    </form>
</section>

<footer>kompBoard <?= e($kbVersion) ?></footer>
</div>
</body>
</html>
