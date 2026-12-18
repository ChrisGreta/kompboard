<?php
$kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt'));
$card = $detail['card'];
$learners = $detail['learners'] ?? [];
$trainers = $detail['trainers'] ?? [];
$members = $members ?? ($detail['learners'] ?? []);
$totalMembers = max(1, count($members));

$pill = static function (array $states) use ($learners): array {
    $green = 0;
    $seen = 0;
    foreach ($learners as $member) {
        $state = $states[(int) $member['id']] ?? null;
        if ($state === null) {
            continue;
        }
        $seen++;
        if (in_array($state, ['satisfait', 'fait'], true)) {
            $green++;
        }
    }
    $count = count($learners);
    if ($seen === 0) {
        return ['vide', $green, $count];
    }
    return [$green === $count ? 'ok' : 'partiel', $green, $count];
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($card['title']) ?> · KompBoard</title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>
<?= \App\Core\View::partial('_navcss') ?>
main.cardmain{max-width:820px;padding:18px 20px 40px}
.back{display:inline-block;margin:0 0 12px;font-size:13px;color:#4904FD;text-decoration:none}
.panelc{background:#fff;border:1px solid #E5E7EB;border-radius:14px;padding:20px}
.panelc h1{margin:0;font-size:20px;color:#1B3A4B;line-height:1.3}
.code{display:inline-block;margin-bottom:6px;font-size:11px;letter-spacing:.04em;text-transform:uppercase;color:#6B7280}
.tags{margin:10px 0 0}
.lbl-pill{display:inline-block;padding:2px 9px;border-radius:999px;font-size:10px;font-weight:600;color:#fff;background:var(--label,#64748b);margin:0 4px 4px 0}
.desc{margin:14px 0 0;color:#374151;font-size:14px}
.meta{display:grid;grid-template-columns:150px 1fr;gap:8px;margin:16px 0 0;font-size:13px}
.meta dt{color:#6B7280}
.meta dd{margin:0;color:#1F2937}
.sect{margin:22px 0 0}
.sect h2{margin:0 0 4px;font-size:14px;color:#1B3A4B;display:flex;align-items:center;gap:8px}
.sect .sub{font-size:12px;color:#6B7280;margin:0 0 10px}
.bar{height:8px;border-radius:999px;background:#EEF0F4;overflow:hidden;margin:0 0 10px}
.bar>span{display:block;height:100%;background:#1E8E3E}
.line{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #F1F2F6;font-size:13px}
.line:last-child{border-bottom:0}
.line .txt{flex:1}
.state{min-width:26px;height:22px;border-radius:999px;display:inline-grid;place-items:center;font-size:10px;color:#fff;background:#E5E7EB;color:#6B7280;padding:0 8px}
.state.ok{background:#1E8E3E;color:#fff}
.state.partiel{background:#9A7B00;color:#fff}
.count{font-size:12px;color:#6B7280;font-variant-numeric:tabular-nums;white-space:nowrap}
.vide{color:#6B7280;font-size:13px;padding:6px 0}
.avatar{width:26px;height:26px;border-radius:50%;background:#EDE9FE;color:#4904FD;display:inline-grid;place-items:center;font-size:10px;font-weight:700}
.role{font-size:11px;color:#4904FD;background:#F3EFFF;border-radius:999px;padding:2px 9px}
.obs{margin:8px 0 0;padding:12px;border:1px dashed #CBD5E1;border-radius:10px;color:#6B7280;font-size:13px}
@media(max-width:680px){main.cardmain{padding:14px}.meta{grid-template-columns:1fr}}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => (string) $board['title'],
    'navSub'    => 'Carte · ' . (string) ($card['column_title'] ?? ''),
    'navActive' => 'dashboard',
    'isAdmin'   => $isAdmin ?? false,
    'canCreate' => $canCreate ?? ($isAdmin ?? false),
]) ?>
<main class="cardmain">
<a class="back" href="<?= url('/formateur/' . (int) $board['id']) ?>">← Retour au plateau</a>

<section class="panelc">
    <?php if (($card['competence_code'] ?? '') !== ''): ?><span class="code"><?= e($card['competence_code']) ?></span><?php endif; ?>
    <h1><?= e($card['title']) ?></h1>
    <?php if ($card['labels'] !== []): ?>
        <div class="tags">
            <?php foreach ($card['labels'] as $label): ?>
                <span class="lbl-pill" style="--label: <?= e($label['color']) ?>"><?= e($label['name']) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (($card['description'] ?? '') !== ''): ?>
        <p class="desc"><?= e($card['description']) ?></p>
    <?php endif; ?>
    <dl class="meta">
        <dt>Étape</dt><dd><?= e((string) ($card['column_title'] ?? '—')) ?></dd>
        <dt>Bloc</dt><dd><?= e((string) ($card['bloc_code'] ?? '—')) ?></dd>
        <dt>Domaine</dt><dd><?= e((string) ($card['domain_code'] ?? '—')) ?></dd>
        <dt>Formateurs</dt><dd><?= count($trainers) ?> affecté(s)</dd>
    </dl>
</section>

<?php if ($trainers !== []): ?>
<section class="sect">
    <h2>Formateurs affectés</h2>
    <p class="sub">Qui porte cette compétence dans l'équipe pédagogique.</p>
    <?php foreach ($trainers as $trainer): ?>
        <div class="line">
            <span class="avatar"><?= e((string) $trainer['initials']) ?></span>
            <span class="txt"><?= e($trainer['first_name'] . ' ' . $trainer['last_name']) ?></span>
            <span class="role"><?= $trainer['role'] === 'responsable' ? 'Responsable' : 'Intervenant' ?></span>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php foreach ([
    ['Critères d’évaluation', $detail['criteria']],
    ['Savoir-faire', $detail['savoir_faire']],
    ['Savoirs', $detail['savoirs']],
] as [$title, $lines]): ?>
<section class="sect">
    <?php
    $green = 0;
    foreach ($lines as $line) {
        [$class] = $pill($line['states']);
        if ($class === 'ok') {
            $green++;
        }
    }
    $pct = count($lines) > 0 ? (int) round(100 * $green / count($lines)) : 0;
    ?>
    <h2><?= e($title) ?></h2>
    <p class="sub"><?= $green ?>/<?= count($lines) ?> validés par les apprenants (<?= $pct ?> %)</p>
    <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
    <?php if ($lines === []): ?>
        <p class="vide">Aucun élément enregistré.</p>
    <?php endif; ?>
    <?php foreach ($lines as $line): ?>
        <?php [$class, $ok, $total] = $pill($line['states']); ?>
        <div class="line">
            <span class="state <?= e($class) ?>"><?= $class === 'ok' ? '✓' : ($class === 'partiel' ? '~' : '·') ?></span>
            <span class="txt"><?= e($line['label']) ?></span>
            <span class="count"><?= (int) $ok ?>/<?= (int) $total ?></span>
        </div>
    <?php endforeach; ?>
</section>
<?php endforeach; ?>

<section class="sect">
    <h2>Observations</h2>
    <p class="obs">Aucune observation pour cette compétence.</p>
</section>
</main>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body>
</html>
