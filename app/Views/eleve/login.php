<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Espace élève · kompBoard</title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>
body{margin:0;background:#F7F7FA;font:15px/1.5 system-ui,-apple-system,Segoe UI,sans-serif;color:#1F2937}
.wrap{max-width:420px;margin:0 auto;padding:48px 20px}
.logo{display:flex;align-items:center;gap:10px;margin:0 0 22px;color:#1B3A4B;font-weight:700;font-size:17px}
.logo span{width:32px;height:32px;border-radius:9px;background:#4904FD;color:#fff;display:grid;place-items:center;font-size:15px}
.card{background:#fff;border:1px solid #E5E7EB;border-radius:14px;padding:20px}
h1{margin:0 0 4px;font-size:18px;color:#1B3A4B}
p.sub{margin:0 0 16px;font-size:13px;color:#6B7280}
label{display:block;font-size:12px;color:#6B7280;margin:10px 0 4px}
input{width:100%;border:1px solid #E5E7EB;border-radius:8px;padding:10px;font-size:15px;font-family:inherit}
button{margin-top:16px;width:100%;border:0;border-radius:8px;padding:12px;background:#4904FD;color:#fff;font-size:15px;font-weight:600}
.err{background:#FDECEA;color:#B3261E;border-radius:8px;padding:10px;font-size:13px;margin:0 0 12px}
.pick{display:grid;gap:8px;margin:12px 0 0}
.pick button{background:#F3F4F6;color:#1F2937;text-align:left;font-weight:500}
footer{text-align:center;color:#9CA3AF;font-size:11px;margin-top:18px}
</style>
</head>
<body>
<div class="wrap">
    <div class="logo"><span>K</span> kompBoard</div>
    <div class="card">
        <h1>Espace élève</h1>
        <p class="sub">Entrez votre nom pour retrouver votre progression.</p>
        <?php if (($error ?? null) !== null): ?><p class="err"><?= e((string) $error) ?></p><?php endif; ?>
        <form method="post" action="<?= url('/eleve') ?>">
            <?= csrf_field() ?>
            <label for="last_name">Nom</label>
            <input id="last_name" type="text" name="last_name" autocomplete="family-name" required>
            <label for="first_name">Prénom (facultatif)</label>
            <input id="first_name" type="text" name="first_name" autocomplete="given-name">
            <button type="submit">Voir ma progression</button>
        </form>

        <?php if (($matches ?? []) !== []): ?>
            <p class="sub" style="margin-top:16px">Plusieurs élèves portent ce nom : choisissez le vôtre.</p>
            <form class="pick" method="post" action="<?= url('/eleve') ?>">
                <?= csrf_field() ?>
                <?php foreach ($matches as $m): ?>
                    <button type="submit" name="student" value="<?= (int) $m['id'] ?>"><?= e($m['first_name'] . ' ' . $m['last_name']) ?></button>
                <?php endforeach; ?>
            </form>
        <?php endif; ?>
    </div>
    <footer>kompBoard <?= e($kbVersion !== '' ? $kbVersion : '') ?></footer>
</div>
</body>
</html>
