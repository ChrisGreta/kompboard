<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>kompBoard</title>
<style>body{font:15px/1.5 system-ui,sans-serif;background:#F7F7FA;color:#1F2937;padding:32px 20px;max-width:560px;margin:0 auto}
h1{font-size:19px;color:#1B3A4B}a{color:#4904FD}code{background:#EEF0F4;padding:2px 5px;border-radius:4px}
footer{margin-top:28px;font-size:12px;color:#6B7280}</style>
</head><body>
<h1>Tableau indisponible</h1>
<p><?= e($message ?? 'Aucun tableau pedagogique en base. Chargez la demonstration depuis l installateur.') ?></p>
<p><a href="<?= url('/install') ?>">Ouvrir l’installateur</a> · <a href="<?= url('/login') ?>">Se reconnecter</a></p>
<footer>kompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body></html>
