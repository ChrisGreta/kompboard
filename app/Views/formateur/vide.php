<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>KompBoard</title>
<style>body{font:15px/1.5 system-ui,sans-serif;background:#F7F7FA;color:#1F2937;padding:40px}
h1{font-size:20px;color:#1B3A4B}a{color:#4904FD}footer{margin-top:32px;font-size:12px;color:#6B7280}</style>
</head><body>
<h1>Aucun tableau pédagogique</h1>
<p>La base ne contient pas encore de tableau. Chargez le jeu de démonstration :</p>
<p><code>php bin/board.php demo</code></p>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body></html>
