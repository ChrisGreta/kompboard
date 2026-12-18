<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ma progression · KompBoard</title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>
body{margin:0;background:#F7F7FA;font:15px/1.5 system-ui,-apple-system,Segoe UI,sans-serif;color:#1F2937}
.top{background:#1B3A4B;color:#fff;padding:14px 18px;display:flex;align-items:center;gap:10px;justify-content:space-between}
.top b{font-size:14px;font-weight:600}
.top a{color:#CBD5E1;font-size:12px;text-decoration:none}
.wrap{max-width:760px;margin:0 auto;padding:18px 18px 40px}
.hello{margin:0 0 4px;font-size:20px;color:#1B3A4B}
.where{margin:0 0 16px;font-size:13px;color:#6B7280}
.kpis{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 16px}
.kpi{flex:1;min-width:120px;background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:12px}
.kpi b{display:block;font-size:20px;color:#1B3A4B}
.kpi span{font-size:11px;text-transform:uppercase;letter-spacing:.03em;color:#6B7280}
.rule{background:#EEF2FF;border:1px solid #E0E7FF;color:#3730A3;border-radius:10px;padding:10px 12px;font-size:12px;margin:0 0 16px}
article{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:14px;margin:0 0 10px}
article h2{margin:0;font-size:14px;color:#1B3A4B;display:flex;gap:8px;align-items:center;justify-content:space-between}
.code{font-size:10px;letter-spacing:.05em;text-transform:uppercase;color:#6B7280;display:block;margin:0 0 2px}
.st{font-size:11px;font-weight:600;border-radius:999px;padding:2px 9px;white-space:nowrap}
.st.acquis{background:#E6F4EA;color:#137333}
.st.en_cours{background:#FFF4CC;color:#7A5C00}
.st.a_venir{background:#F3F4F6;color:#6B7280}
.st.a_consolider{background:#FDECEA;color:#B3261E}
.cols{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;align-items:start}
.col{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:10px}
.col h3{margin:0 0 8px;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#6B7280;display:flex;justify-content:space-between}
.col article{border:1px solid #F1F2F6;border-radius:10px;padding:10px;margin:0 0 8px}
.col article h2{margin:0;font-size:13px;color:#1B3A4B;display:block}
.col .code{margin:0 0 2px}
@media(max-width:820px){.cols{grid-template-columns:1fr}}
.bar{height:7px;border-radius:999px;background:#EEF0F4;overflow:hidden;margin:10px 0 6px}
.bar>span{display:block;height:100%;background:#1E8E3E}
.bar--split{display:flex;height:20px;border-radius:6px;overflow:hidden;background:#EEF0F4;margin:8px 0 6px}
.bar--split span.seg{display:flex;align-items:center;justify-content:center;height:100%;font-size:10px;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden}
.seg.g{background:#188038}.seg.a{background:#FBBC04;color:#3C2A00}
.seg.r{background:#D93025;background-image:repeating-linear-gradient(135deg,rgba(255,255,255,.4) 0 4px,rgba(255,255,255,0) 4px 8px)}
.seg.b{background:#1A73E8}
.prog{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:12px 14px;margin:0 0 14px}
.prog h2{margin:0;font-size:14px;color:#1B3A4B}
.prog .n{margin:4px 0 0}
.lgd{display:inline-block;width:9px;height:9px;border-radius:999px;margin:0 3px 0 8px;vertical-align:middle}
.lgd.g{background:#188038}.lgd.a{background:#FBBC04}.lgd.r{background:#D93025}.lgd.b{background:#1A73E8}
.n{font-size:12px;color:#6B7280;margin:0}
details{margin:10px 0 0}
summary{cursor:pointer;font-size:12px;color:#4904FD}
ul{list-style:none;margin:8px 0 0;padding:0}
li{display:flex;gap:8px;align-items:flex-start;font-size:13px;padding:6px 0;border-bottom:1px solid #F1F2F6}
li:last-child{border-bottom:0}
.ic{width:18px;flex:0 0 18px;text-align:center;font-size:13px}
li.s-acquis .ic{color:#1E8E3E}
li.s-en_cours .ic{color:#C79A00}
li.s-non_acquis .ic{color:#D93025}
li.s- .ic{color:#CBD5E1}
.grp{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#9CA3AF;margin:10px 0 2px}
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
    <b><?= e($board !== null ? (string) $board['title'] : 'KompBoard') ?></b>
    <a href="<?= url('/eleve/cahier') ?>">Cahier de texte</a>
        <a href="<?= url('/eleve/sortie') ?>">Quitter</a>
</div>
<div class="wrap">
    <h1 class="hello">Bonjour <?= e((string) $student['first_name']) ?></h1>
    <p class="where"><?= e(($board['code_rncp'] ?? '') !== '' ? 'RNCP' . $board['code_rncp'] : (string) ($board['title'] ?? '')) ?></p>

    <div class="kpis">
        <div class="kpi"><b><?= (int) $acquis ?></b><span>Compétences acquises</span></div>
        <div class="kpi"><b><?= (int) $enCours ?></b><span>En cours</span></div>
        <div class="kpi"><b><?= count($cards) ?></b><span>Compétences au total</span></div>
    </div>

    <?php
    $mp = $prog ?? ['total' => 0, 'filled' => 0, 'green' => 0, 'amber' => 0, 'red' => 0, 'grey' => 0, 'empty' => 0, 'pct' => 0];
    $mpTotal = max(1, (int) $mp['total']);
    $mpEmp = max(0, (int) $mp['total'] - ((int) $mp['green'] + (int) $mp['amber'] + (int) $mp['red'] + (int) $mp['grey']));
    $mpSegments = [
        ['key' => 'b', 'count' => $mpEmp, 'label' => 'non évalué'],
        ['key' => 'g', 'count' => (int) $mp['green'], 'label' => 'acquis'],
        ['key' => 'r', 'count' => (int) $mp['red'], 'label' => 'à revoir'],
        ['key' => 'a', 'count' => (int) $mp['amber'], 'label' => 'en cours'],
    ];
    ?>
    <?php if ((int) $mp['total'] > 0): ?>
    <section class="prog">
        <h2>Ma progression</h2>
        <div class="bar bar--split" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $mp['pct'] ?>" title="<?= (int) $mp['pct'] ?> % de mes contrôles renseignés">
            <?php foreach ($mpSegments as $seg): ?>
                <?php
                $segPct = round(100 * (int) $seg['count'] / $mpTotal, 1);
                if ($segPct <= 0) { continue; }
                ?>
                <span class="seg <?= e($seg['key']) ?>" style="width:<?= $segPct ?>%" title="<?= (int) $seg['count'] ?> <?= e($seg['label']) ?>"><?= $segPct >= 11 ? (int) round($segPct) . '%' : '' ?></span>
            <?php endforeach; ?>
        </div>
        <p class="n"><b><?= (int) $mp['pct'] ?> %</b> de mes contrôles renseignés · <span class="lgd g"></span><?= (int) $mp['green'] ?> <span class="lgd a"></span><?= (int) $mp['amber'] ?> <span class="lgd r"></span><?= (int) $mp['red'] ?> <span class="lgd b"></span><?= $mpEmp ?> sur <?= (int) $mp['total'] ?></p>
    </section>
    <?php endif; ?>

    <p class="rule">Une compétence passe <strong>en cours</strong> dès qu'une de ses listes est renseignée, bascule <strong>à consolider</strong> dès qu'un élément est marqué non acquis, et devient <strong>acquise</strong> quand tous ses critères sont atteints.</p>

    <?php if ($board === null): ?>
        <p>Votre session n est pas encore rattachée à une formation.</p>
    <?php endif; ?>

    <?php
    $groups = ['a_venir' => [], 'en_cours' => [], 'a_consolider' => [], 'acquis' => []];
    foreach ($cards as $card) {
        $groups[in_array($card['status'], array_keys($groups), true) ? $card['status'] : 'a_venir'][] = $card;
    }
    $titles = ['a_venir' => 'À acquérir', 'en_cours' => 'En cours', 'a_consolider' => 'À revoir', 'acquis' => 'Acquis'];
    ?>
    <div class="cols">
    <?php foreach ($groups as $key => $list): ?>
        <section class="col">
            <h3><span><?= e($titles[$key]) ?></span><span><?= count($list) ?></span></h3>
            <?php foreach ($list as $card): ?>
        <article>
            <span class="code"><?= e((string) ($card['competence_code'] ?? '')) ?></span>
            <h2>
                <span><a href="<?= url('/eleve/carte/' . (int) $card['id']) ?>" style="color:inherit;text-decoration:none"><?= e((string) $card['title']) ?></a></span>
                <span class="st <?= e((string) $card['status']) ?>"><?= $card['status'] === 'acquis' ? 'Acquis' : ($card['status'] === 'en_cours' ? 'En cours' : ($card['status'] === 'a_consolider' ? 'À revoir' : 'À acquérir')) ?></span>
            </h2>
            <div class="bar"><span style="width:<?= (int) $card['percent'] ?>%"></span></div>
            <p class="n"><?= (int) $card['crit_acquis'] ?>/<?= (int) $card['crit_total'] ?> critères acquis · <?= (int) $card['items_acquis'] ?>/<?= (int) $card['items_total'] ?> savoir-faire et savoirs validés</p>

            <?php if ($card['criteria'] !== [] || $card['items'] !== []): ?>
                <details>
                    <summary>Voir le détail</summary>
                    <?php if ($card['criteria'] !== []): ?>
                        <div class="grp">Critères d’évaluation</div>
                        <ul>
                            <?php foreach ($card['criteria'] as $line): ?>
                                <?php $s = (string) ($line['state'] ?? ''); ?>
                                <li class="s-<?= e($s) ?>">
                                    <span class="ic"><?= $s === 'acquis' || $s === 'satisfait' ? '✓' : ($s === 'en_cours' || $s === 'partiel' ? '~' : ($s === 'non_acquis' || $s === 'non_satisfait' ? '✕' : '·')) ?></span>
                                    <span><?= e((string) $line['label']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($card['items'] !== []): ?>
                        <div class="grp">Savoir-faire et savoirs</div>
                        <ul>
                            <?php foreach ($card['items'] as $line): ?>
                                <?php $s = (string) ($line['state'] ?? ''); ?>
                                <li class="s-<?= e($s) ?>">
                                    <span class="ic"><?= $s === 'acquis' || $s === 'fait' ? '✓' : ($s === 'en_cours' ? '~' : ($s === 'non_acquis' || $s === 'non_fait' ? '✕' : '·')) ?></span>
                                    <span><?= e((string) $line['label']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </details>
            <?php endif; ?>
        </article>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
    </div>

    <footer>KompBoard <?= e($kbVersion) ?></footer>
</div>
</body>
</html>
