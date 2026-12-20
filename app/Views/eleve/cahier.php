<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cahier de texte · kompBoard</title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>
body{margin:0;background:#F7F7FA;font:15px/1.5 system-ui,-apple-system,Segoe UI,sans-serif;color:#1F2937}
.top{background:#1B3A4B;color:#fff;padding:12px 16px;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.top b{font-size:14px;font-weight:600}
.top nav{display:flex;gap:12px}
.top nav a{color:#CBD5E1;font-size:12px;text-decoration:none}
.top nav a.on{color:#fff;font-weight:600}
.wrap{max-width:760px;margin:0 auto;padding:18px 18px 40px}
h1{margin:0 0 4px;font-size:19px;color:#1B3A4B}
.sub{margin:0 0 14px;font-size:13px;color:#6B7280}
.card2{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:14px;margin:0 0 10px}
.card2 h2{margin:0 0 2px;font-size:14px;color:#1B3A4B}
.who{font-size:11px;color:#6B7280;margin:0 0 6px}
.card2 p{margin:0;font-size:13px;color:#374151;white-space:pre-wrap}
.btn{display:inline-block;border:0;border-radius:8px;padding:8px 13px;background:#4904FD;color:#fff;font-size:13px;font-weight:600;text-decoration:none;cursor:pointer}
.btn.ghost{background:#F3F4F6;color:#374151}
.row{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:8px}
textarea{width:100%;min-height:80px;border:1px solid #E5E7EB;border-radius:8px;padding:8px 10px;font:inherit;font-size:13px}
.flash{padding:10px 12px;border-radius:8px;font-size:13px;margin:0 0 12px}
.flash.success{background:#E6F4EA;color:#137333}
.flash.error{background:#FDECEA;color:#B3261E}
ul.lines{list-style:none;margin:10px 0 0;padding:0}
ul.lines li{display:flex;gap:8px;font-size:13px;padding:6px 0;border-bottom:1px solid #F1F2F6}
ul.lines li:last-child{border-bottom:0}
.ic{width:18px;flex:0 0 18px;text-align:center}
li.s-acquis .ic{color:#1E8E3E}
li.s-en_cours .ic{color:#C79A00}
li.s-non_acquis .ic{color:#D93025}
li.s- .ic{color:#CBD5E1}
.msg{border-left:3px solid #E5E7EB;padding:8px 0 8px 10px;margin:0 0 8px}
.msg.me{border-color:#4904FD}
.msg .who{margin:0 0 2px}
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
        <a class="on" href="<?= url('/eleve/cahier') ?>">Cahier de texte</a>
        <a href="<?= url('/eleve/sortie') ?>">Quitter</a>
    </nav>
</div>
<div class="wrap">
<h1>Cahier de texte</h1>
<p class="sub">Toutes les séances de votre formation et leurs supports.</p>

<?php if (($entries ?? []) === []): ?>
    <p class="sub">Aucune séance n a encore été saisie.</p>
<?php endif; ?>

<?php foreach (($entries ?? []) as $entry): ?>
    <article class="card2">
        <h2><?= e((string) $entry['title']) ?></h2>
        <p class="who">
            <?= e((string) ($entry['session_date'] ?? '')) ?>
            <?php if ((string) ($entry['competence_code'] ?? '') !== ''): ?>· <?= e((string) $entry['competence_code']) ?><?php endif; ?>
            <?php if (trim((string) ($entry['first_name'] ?? '') . (string) ($entry['last_name'] ?? '')) !== ''): ?>· <?= e(trim((string) $entry['first_name'] . ' ' . (string) $entry['last_name'])) ?><?php endif; ?>
        </p>
        <?php if ((string) ($entry['body'] ?? '') !== ''): ?><p><?= e((string) $entry['body']) ?></p><?php endif; ?>
        <?php if ((string) ($entry['file_path'] ?? '') !== ''): ?>
            <div class="row">
                <a class="btn" href="<?= url('/' . ltrim((string) $entry['file_path'], '/')) ?>" target="_blank" rel="noopener">Télécharger le support</a>
                <span class="who" style="margin:0"><?= e((string) ($entry['file_name'] ?? '')) ?></span>
            </div>
        <?php endif; ?>
    </article>
<?php endforeach; ?>

<footer>kompBoard <?= e($kbVersion) ?></footer>
</div>
</body>
</html>
