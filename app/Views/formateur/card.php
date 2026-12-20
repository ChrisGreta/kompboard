<?php
$kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt'));
$card = $detail['card'];
$learners = $learners ?? ($detail['learners'] ?? []);
$trainers = $detail['trainers'] ?? [];
$studentId = (int) ($studentId ?? 0);
$tab = $tab ?? 'competence';
$canEdit = $canEdit ?? false;
$sessionTrainers = $sessionTrainers ?? [];
$sessionTrainer = $sessionTrainer ?? false;
$base = '/formateur/' . (int) $board['id'] . '/carte/' . (int) $card['id'];
$q = $studentId > 0 ? '?etudiant=' . $studentId : '';
$statesLabel = ['acquis' => 'Acquis', 'en_cours' => 'En cours', 'non_acquis' => 'Non acquis', '' => 'À venir'];
$stateOf = static function (array $line) use ($studentId): string {
    $s = (string) ($line['states'][$studentId] ?? '');
    return in_array($s, ['acquis', 'en_cours', 'non_acquis'], true) ? $s : '';
};
$cycle = ['', 'en_cours', 'acquis', 'non_acquis'];
$nextState = static function (string $s) use ($cycle): string {
    $pos = array_search($s, $cycle, true);
    return $cycle[(($pos === false ? 0 : (int) $pos) + 1) % 4];
};
$stateClass = static function (string $s): string {
    return $s === 'acquis' ? 'ok on' : ($s === 'en_cours' ? 'mid on' : ($s === 'non_acquis' ? 'ko on' : 'nil on'));
};
$stateSymbol = static function (string $s): string {
    return $s === 'acquis' ? '✓' : ($s === 'en_cours' ? '~' : ($s === 'non_acquis' ? '✕' : '·'));
};
$ratio = static function (array $line) use ($learners): array {
    $ok = 0;
    $total = 0;
    foreach ($learners as $m) {
        $s = (string) ($line['states'][(int) $m['id']] ?? '');
        if ($s === '') {
            continue;
        }
        $total++;
        if ($s === 'acquis') {
            $ok++;
        }
    }
    return [$ok, $total];
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($card['title']) ?> · kompBoard</title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>
<?= \App\Core\View::partial('_navcss') ?>
main.cardmain{max-width:900px;padding:18px 20px 40px}
.back{display:inline-block;margin:0 0 12px;font-size:13px;color:#4904FD;text-decoration:none}
.panelc{background:#fff;border:1px solid #E5E7EB;border-radius:14px;padding:18px}
.panelc h1{margin:0;font-size:19px;color:#1B3A4B;line-height:1.3}
.code{display:inline-block;margin-bottom:6px;font-size:11px;letter-spacing:.04em;text-transform:uppercase;color:#6B7280}
.tags{margin:8px 0 0}
.tags{display:flex;flex-wrap:wrap;gap:4px;margin:2px 0 0}
.lbl-pill{display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:999px;font-size:10px;font-weight:600;color:#fff;background:var(--label,#64748b);margin:0 4px 4px 0}
.lbl-pill form{display:inline;margin:0}
.lbl-x{border:0;background:transparent;color:#fff;font-size:11px;line-height:1;padding:0;cursor:pointer;opacity:.85}
.lbl-add{margin:8px 0 0}
.lbl-add summary{font-size:12px;font-weight:600;color:#4904FD;cursor:pointer;list-style:none}
.lbl-add__b{display:grid;gap:6px;margin-top:6px}
.lbl-add__b select,.lbl-add__b input[type=text]{min-width:0;flex:1 1 auto}
.desc{margin:12px 0 0;color:#374151;font-size:14px;white-space:pre-wrap}
.meta2{display:flex;gap:8px 18px;flex-wrap:wrap;align-items:center;margin-top:12px;font-size:13px;color:#374151}
.meta2__i b{color:#6B7280;font-weight:500;margin-right:4px}
.acc{margin-top:12px;border:1px solid #E5E7EB;border-radius:10px;background:#fff}
.acc>summary{list-style:none;cursor:pointer;padding:9px 12px;font-size:12px;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.03em;display:flex;align-items:center;gap:6px}
.acc>summary::-webkit-details-marker{display:none}
.acc>summary::before{content:"▸";color:#9CA3AF;font-size:11px}
.acc[open]>summary::before{content:"▾"}
.acc__b{padding:0 12px 12px}
.launch{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
.launch__b{flex:1 1 30%;min-width:150px;display:flex;justify-content:space-between;align-items:center;gap:8px;background:#fff;border:1px solid #E5E7EB;border-radius:10px;padding:10px 12px;font-size:13px;font-weight:600;color:#1B3A4B;text-decoration:none;box-shadow:0 1px 2px rgba(15,23,42,.04)}
.launch__b b{background:#EEF2FF;color:#3730A3;border-radius:999px;padding:1px 8px;font-size:12px}
.sheet{display:none;position:fixed;inset:0;z-index:60}
.sheet:target{display:block}
.sheet__back{position:absolute;inset:0;background:rgba(15,23,42,.45)}
.sheet__c{position:absolute;left:0;right:0;bottom:0;top:5%;background:#F8FAFC;border-radius:14px 14px 0 0;display:flex;flex-direction:column;overflow:hidden}
.sheet__h{display:flex;align-items:center;justify-content:space-between;padding:12px 14px;background:#fff;border-bottom:1px solid #E5E7EB}
.sheet__t{font-size:15px;font-weight:700;color:#1B3A4B}
.sheet__x{text-decoration:none;color:#6B7280;font-size:17px;line-height:1;padding:2px 6px}
.sheet__tabs{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;padding:8px 10px;background:#fff;border-bottom:1px solid #E5E7EB}
.sheet__tabs a b{font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.sheet__tabs a{display:flex;align-items:center;justify-content:center;gap:5px;min-width:0;text-decoration:none;font-size:12.5px;font-weight:600;color:#475569;background:#F1F5F9;border:1px solid transparent;border-radius:999px;padding:7px 6px}
.sheet__tabs a span{font-size:11px;font-weight:700;color:#64748B;background:#fff;border-radius:999px;padding:0 6px;line-height:1.6}
.sheet__tabs a.on{background:#4904FD;color:#fff;box-shadow:0 4px 10px rgba(73,4,253,.25)}
.sheet__tabs a.on span{color:#4904FD;background:#fff}
.sheet__b{overflow:auto;-webkit-overflow-scrolling:touch;padding:12px 14px 30px}
.item{display:flex;gap:8px;align-items:flex-start;background:#fff;border:1px solid #E5E7EB;border-radius:10px;padding:6px 8px;margin-bottom:6px}
.item .chk{margin:0;flex:0 0 auto;padding-top:2px}
.item__d{flex:1;min-width:0}
.item__d>summary{list-style:none;display:flex;gap:10px;align-items:baseline;cursor:pointer;padding:2px 0}
.item__d>summary::-webkit-details-marker{display:none}
.item__l{flex:1;font-size:13px;color:#111827;line-height:1.35}
.item__d .count{flex:0 0 auto;font-size:12px;color:#6B7280}
.item__b{padding:6px 0 2px;border-top:1px dashed #EEF2F7;margin-top:4px}
.evt{display:flex;gap:10px;align-items:flex-start;background:#fff;border:1px solid #E5E7EB;border-left:3px solid #CBD5E1;border-radius:10px;padding:8px 10px;margin-bottom:6px}
.evt--check{border-left-color:#16A34A}
.evt--cahier{border-left-color:#4904FD}
.evt--commentaire{border-left-color:#F59E0B}
.evt--activite{border-left-color:#0EA5E9}
.evt__d{flex:0 0 92px;font-size:11px;color:#6B7280;padding-top:2px}
.evt__b{flex:1;min-width:0;display:flex;flex-direction:column;gap:2px}
.evt__b b{font-size:13px;color:#111827;font-weight:600;line-height:1.35}
.evt__b span{font-size:12px;color:#6B7280}
.meta{display:grid;grid-template-columns:140px 1fr;gap:8px;margin:14px 0 0;font-size:13px}
.meta dt{color:#6B7280}
.meta dd{margin:0;color:#1F2937}
.due-late{color:#B3261E;font-weight:600}
.due-soon{color:#9A7B00;font-weight:600}
.tabs{display:flex;gap:6px;margin:18px 0 14px;overflow:auto;padding-bottom:2px}
.eleves{margin:6px 0 0 0}
.eleves summary{cursor:pointer;font-size:12px;color:#4904FD;padding:4px 0}
.eleves .line{padding:2px 0 2px 10px;border-bottom:1px dotted #EEF0F4}
.tabs--top{margin:2px 0 14px;padding-top:2px}
.tabs--bottom{margin:22px 0 0;padding-top:8px;border-bottom:0;border-top:1px solid #E5E7EB;position:sticky;bottom:0;background:#fff;z-index:5}
.tabs a{display:inline-flex;align-items:center;gap:6px;padding:8px 12px;text-decoration:none;color:#475569;font-size:13.5px;font-weight:600;background:#F1F5F9;border-radius:999px;white-space:nowrap}
.tabs a.on{color:#fff;background:#4904FD;box-shadow:0 4px 10px rgba(73,4,253,.25)}
.tabs a b{font-size:11px;font-weight:700;color:#64748B;background:#fff;border-radius:999px;padding:1px 7px;min-width:20px;text-align:center;line-height:1.6}
.tabs a.on b{color:#4904FD}
.sect{margin:18px 0 0}
.sect h2{margin:0 0 4px;font-size:14px;color:#1B3A4B}
.sect .sub{font-size:12px;color:#6B7280;margin:0 0 10px}
.bar{height:8px;border-radius:999px;background:#EEF0F4;overflow:hidden;margin:0 0 10px}
.bar>span{display:block;height:100%;background:#1E8E3E}
.line{display:flex;align-items:center;gap:8px;padding:7px 0;border-bottom:1px solid #F1F2F6;font-size:13px;flex-wrap:wrap}
.line:last-child{border-bottom:0}
.line .txt{flex:1;min-width:180px}
.count{font-size:12px;color:#6B7280;white-space:nowrap}
form.chk{display:flex;gap:4px;margin:0}
form.chk button{width:30px;height:28px;border-radius:8px;border:1px solid #E5E7EB;background:#fff;cursor:pointer;font-size:13px;line-height:1;color:#9CA3AF}
form.chk button.ok.on{background:#1E8E3E;border-color:#1E8E3E;color:#fff}
form.chk button.mid.on{background:#F2C200;border-color:#F2C200;color:#3B2F00}
form.chk button.ko.on{background:#D93025;border-color:#D93025;color:#fff}
form.chk button.nil.on{background:#F3F4F6;border-color:#CBD5E1;color:#374151}
.legend{display:flex;gap:14px;flex-wrap:wrap;font-size:12px;color:#6B7280;margin:0 0 12px}
.legend span b{font-size:13px}
.legend .ok{color:#1E8E3E}.legend .mid{color:#B58900}.legend .ko{color:#D93025}
.pick{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 8px}
.pick a{padding:5px 10px;border-radius:999px;border:1px solid #E5E7EB;background:#fff;color:#374151;font-size:12px;text-decoration:none}
.pick a.on{background:#4904FD;border-color:#4904FD;color:#fff}
.card2{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:14px;margin:0 0 12px}
.card2 h3{margin:0 0 6px;font-size:14px;color:#1B3A4B}
.card2 .who{font-size:11px;color:#6B7280;margin:0 0 6px}
.card2 p{margin:0;font-size:13px;color:#374151;white-space:pre-wrap}
.badge{display:inline-block;padding:1px 8px;border-radius:999px;font-size:10px;font-weight:600;margin-left:6px}
.badge.team{background:#EDE9FE;color:#4C1D95}
.badge.learner{background:#E0F2FE;color:#075985}
form.stack{display:grid;gap:8px;margin:10px 0 0}
input[type=text],input[type=date],textarea,select{width:100%;border:1px solid #E5E7EB;border-radius:8px;padding:8px 10px;font-size:13px;background:#fff;font-family:inherit}
textarea{min-height:76px;resize:vertical}
.btn{display:inline-block;border:0;border-radius:8px;padding:9px 14px;background:#4904FD;color:#fff;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none}
.btn.ghost{background:#F3F4F6;color:#374151}
.btn.danger{background:#FDECEA;color:#B3261E}
.flash{padding:10px 12px;border-radius:8px;font-size:13px;margin:0 0 12px}
.flash.success{background:#E6F4EA;color:#137333}
.flash.error{background:#FDECEA;color:#B3261E}
.row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.muted{font-size:12px;color:#6B7280}
.avat{display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap}
.ava{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:999px;background:#1B3A4B;color:#fff;font-size:11px;font-weight:700;letter-spacing:.02em}
.ava img{width:100%;height:100%;border-radius:999px;object-fit:cover}
.ava-add{position:relative;display:inline-block}
.ava-add>summary{list-style:none;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:999px;border:1px dashed #9CA3AF;color:#4B5563;font-size:15px;font-weight:700}
.ava-add>summary::-webkit-details-marker{display:none}
.ava-add form{position:absolute;z-index:20;top:34px;left:0;background:#fff;border:1px solid #E5E7EB;border-radius:10px;padding:10px;box-shadow:0 8px 24px rgba(15,23,42,.12);display:grid;gap:6px;min-width:230px}
.ava-add select,.ava-add button{font-size:12px;padding:5px 7px;border-radius:7px;border:1px solid #D1D5DB;background:#fff}
.ava-add button{background:#1B3A4B;color:#fff;border:0;font-weight:600}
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

<?php foreach (($flashes ?? []) as $f): ?>
    <p class="flash <?= e((string) ($f['type'] ?? 'success')) ?>"><?= e((string) ($f['message'] ?? '')) ?></p>
<?php endforeach; ?>

<section class="panelc">
    <?php
    $ccode = (string) ($card['competence_code'] ?? '');
    $ctitle = trim((string) $card['title']);
    if ($ccode !== '' && strpos($ctitle, $ccode) === 0) {
        $ctitle = ltrim((string) substr($ctitle, strlen($ccode)), " \t-–—·:|");
    }
    if ($ctitle === '') {
        $ctitle = (string) $card['title'];
    }
    $ownedIds = array_map(static fn ($l) => (int) ($l['id'] ?? 0), $card['labels']);
    $availableLabels = array_values(array_filter($allLabels ?? [], static fn ($l) => !in_array((int) $l['id'], $ownedIds, true)));
    ?>
    <?php if ($ccode !== ''): ?><span class="code"><?= e($ccode) ?></span><?php endif; ?>
    <h1><?= e($ctitle) ?></h1>
    <div class="tags">
        <?php foreach ($card['labels'] as $label): ?>
            <span class="lbl-pill" style="--label: <?= e((string) $label['color']) ?>">
                <?= e((string) $label['name']) ?>
                <?php if ($canEdit && (int) ($label['id'] ?? 0) > 0): ?>
                    <form method="post" action="<?= url($base) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="do" value="label_remove">
                        <input type="hidden" name="tab" value="<?= e($tab) ?>">
                        <input type="hidden" name="label_id" value="<?= (int) $label['id'] ?>">
                        <button class="lbl-x" type="submit" title="Retirer l’étiquette" aria-label="Retirer <?= e((string) $label['name']) ?>">✕</button>
                    </form>
                <?php endif; ?>
            </span>
        <?php endforeach; ?>
        <?php if ($card['labels'] === [] && !$canEdit): ?><span class="muted" style="font-size:12px">Aucune étiquette.</span><?php endif; ?>
    </div>
    <?php if ($canEdit): ?>
        <details class="lbl-add">
            <summary>＋ Étiquette</summary>
            <div class="lbl-add__b">
                <?php if ($availableLabels !== []): ?>
                    <form method="post" action="<?= url($base) ?>" class="row">
                        <?= csrf_field() ?>
                        <input type="hidden" name="do" value="label_add">
                        <input type="hidden" name="tab" value="<?= e($tab) ?>">
                        <select name="label_id" aria-label="Étiquette existante">
                            <?php foreach ($availableLabels as $al): ?>
                                <option value="<?= (int) $al['id'] ?>"><?= e((string) $al['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn small" type="submit">Ajouter</button>
                    </form>
                <?php endif; ?>
                <form method="post" action="<?= url($base) ?>" class="row">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do" value="label_add">
                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                    <input type="text" name="new_label" placeholder="Nouvelle étiquette" maxlength="60" required>
                    <input type="color" name="new_color" value="#4904FD" aria-label="Couleur">
                    <button class="btn ghost small" type="submit">Créer</button>
                </form>
            </div>
        </details>
    <?php endif; ?>

    <div class="meta2">
        <?php /* Échéance masquée pour le moment, à réintégrer plus tard. */ ?>
        <?php if (false): ?>
        <span class="meta2__i"><b>Échéance</b>
            <?php if ($canEdit): ?>
                <form method="post" action="<?= url($base) ?>" class="row" style="display:inline-flex">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do" value="due">
                    <input type="hidden" name="etudiant" value="<?= $studentId ?>">
                    <input type="date" name="due_date" value="<?= e($due) ?>" style="max-width:150px;padding:4px 6px;font-size:12px">
                    <button class="btn ghost" type="submit" style="padding:4px 8px;font-size:12px">Fixer</button>
                </form>
            <?php else: ?>
                <span><?= e($due !== '' ? $due : 'non fixée') ?></span>
            <?php endif; ?>
        </span>
        <?php endif; ?>
        <span class="meta2__i"><b>Formateurs</b>
            <span class="avat">
                <?php foreach ($trainers as $t): ?>
                    <?php
                    $tFirst = (string) ($t['first_name'] ?? '');
                    $tLast = (string) ($t['last_name'] ?? '');
                    $tInitials = mb_strtoupper(mb_substr($tFirst, 0, 1) . mb_substr($tLast, 0, 1));
                    $tName = trim($tFirst . ' ' . $tLast);
                    $tAvatar = (string) ($t['avatar'] ?? '');
                    ?>
                    <span class="ava" title="<?= e($tName !== '' ? $tName : 'Formateur') ?>"><?php if ($tAvatar !== ''): ?><img src="<?= e($tAvatar) ?>" alt="<?= e($tName) ?>"><?php else: ?><?= e($tInitials !== '' ? $tInitials : '?') ?><?php endif; ?></span>
                <?php endforeach; ?>
                <?php if (!empty($canCreate) && $sessionTrainers !== []): ?>
                <details class="ava-add">
                    <summary title="Affecter un formateur" aria-label="Affecter un formateur">+</summary>
                    <form method="post" action="<?= url($base) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="do" value="assign_trainer">
                        <input type="hidden" name="etudiant" value="<?= $studentId ?>">
                        <select name="user_id" aria-label="Formateur">
                            <?php foreach ($sessionTrainers as $st): ?>
                                <option value="<?= (int) $st['id'] ?>"><?= e(trim((string) ($st['first_name'] ?? '') . ' ' . (string) ($st['last_name'] ?? ''))) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="role" aria-label="Rôle">
                            <option value="intervenant">Intervenant</option>
                            <option value="responsable">Responsable</option>
                        </select>
                        <button type="submit">Affecter</button>
                    </form>
                </details>
                <?php endif; ?>
            </span>
        </span>
    </div>
</section>



<?php if (!empty($isProfesseur) && !$canEdit): ?>
    <p class="muted" style="background:#FEF7E0;border-radius:8px;padding:8px 10px">Vous consultez cette compétence sans y être rattaché : la saisie est réservée aux chargés de formation affectés à la session.</p>
<?php endif; ?>

<?php
$lists = [
    'criteres'     => ['Critères d’évaluation', 'criterion', $detail['criteria']],
    'savoir-faire' => ['Savoir-faire', 'item', $detail['savoir_faire']],
    'savoirs'      => ['Savoirs', 'item', $detail['savoirs']],
];
?>
<div class="launch">
    <?php foreach ($lists as $lk => [$lt, , $lr]): ?>
        <a class="launch__b" href="#liste-<?= e($lk) ?>"><span><?= e($lt) ?></span><b><?= count($lr) ?></b></a>
    <?php endforeach; ?>
</div>

<?php foreach ($lists as $key => [$title, $kind, $lines]): ?>
<div class="sheet" id="liste-<?= e($key) ?>">
    <a class="sheet__back" href="#" aria-label="Fermer"></a>
    <div class="sheet__c">
        <div class="sheet__h">
            <span class="sheet__t"><?= e($title) ?></span>
            <a class="sheet__x" href="#" aria-label="Fermer">✕</a>
        </div>
        <div class="sheet__tabs">
            <?php foreach ($lists as $k2 => [$t2, , $r2]): ?>
                <a class="<?= $k2 === $key ? 'on' : '' ?>" href="#liste-<?= e($k2) ?>"><b><?= e($k2 === 'criteres' ? 'Critères' : $t2) ?></b><span><?= count($r2) ?></span></a>
            <?php endforeach; ?>
        </div>
        <div class="sheet__b">
            <?php if ($learners === []): ?>
                <p class="muted" style="background:#FEF7E0;border-radius:8px;padding:8px 10px">
                    Aucun élève n’est inscrit à cette session.
                    <a href="<?= url('/formateur/' . (int) $board['id'] . '/etudiants') ?>">Inscrire des élèves</a>.
                </p>
            <?php endif; ?>
            <div class="legend">
                <span class="ok"><b>✓</b> Acquis</span>
                <span class="mid"><b>~</b> En cours</span>
                <span class="ko"><b>✕</b> Non acquis</span>
                <span><b>·</b> À venir</span>
            </div>
            <p class="muted" style="margin:0 0 10px">La pastille de gauche applique l’état à tout le groupe ; ouvrez ensuite la ligne pour traiter un élève seul.</p>

            <?php foreach ($lines as $line): ?>
                <?php
                [$ok, $seen] = $ratio($line);
                $cur = $stateOf($line);
                $total = count($learners);
                ?>
                <div class="item" data-ok="<?= (int) $ok ?>" data-total="<?= (int) $total ?>">
                    <?php if ($canEdit && $total > 0): ?>
                        <form class="chk" method="post" action="<?= url($base) ?>" data-ajax="1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="do" value="check_all">
                            <input type="hidden" name="kind" value="<?= e($kind) ?>">
                            <input type="hidden" name="item" value="<?= (int) $line['id'] ?>">
                            <input type="hidden" name="tab" value="<?= e($key) ?>">
                            <input type="hidden" name="etudiant" value="<?= $studentId ?>">
                            <input type="hidden" name="state" value="<?= e($nextState($cur)) ?>">
                            <button class="<?= $stateClass($cur) ?>" type="submit" data-state="<?= e($cur) ?>" title="Groupe : cliquez pour changer l’état de tous les élèves" aria-label="État du groupe : <?= e($statesLabel[$cur] ?? 'À venir') ?>"><?= $stateSymbol($cur) ?></button>
                        </form>
                    <?php endif; ?>
                    <details class="item__d">
                        <summary>
                            <span class="item__l"><?= e((string) $line['label']) ?></span>
                            <span class="count" data-role="group-count"><?= (int) $ok ?>/<?= $total ?></span>
                        </summary>
                        <div class="item__b">
                            <?php if ($total === 0): ?>
                                <p class="muted" style="margin:0">Aucun élève inscrit : rien à cocher.</p>
                            <?php endif; ?>
                            <?php foreach ($learners as $m): ?>
                                <?php
                                $mine = '';
                                foreach (($line['states'] ?? []) as $sid => $st) {
                                    if ((int) $sid === (int) $m['id']) {
                                        $mine = (string) $st;
                                    }
                                }
                                ?>
                                <div class="line">
                                    <span class="txt"><?= e($m['first_name'] . ' ' . $m['last_name']) ?></span>
                                    <?php if ($canEdit): ?>
                                        <form class="chk" method="post" action="<?= url($base) ?>" data-ajax="1">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="do" value="check">
                                            <input type="hidden" name="kind" value="<?= e($kind) ?>">
                                            <input type="hidden" name="item" value="<?= (int) $line['id'] ?>">
                                            <input type="hidden" name="member" value="<?= (int) $m['id'] ?>">
                                            <input type="hidden" name="etudiant" value="<?= $studentId ?>">
                                            <input type="hidden" name="tab" value="<?= e($key) ?>">
                                            <input type="hidden" name="state" value="<?= e($nextState($mine)) ?>">
                                            <button class="<?= $stateClass($mine) ?>" type="submit" data-state="<?= e($mine) ?>" title="Cliquez pour changer l’état" aria-label="État actuel : <?= e($statesLabel[$mine] ?? 'À venir') ?>"><?= $stateSymbol($mine) ?></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="count"><?= e($statesLabel[$mine] ?? 'À venir') ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>
                </div>
            <?php endforeach; ?>
            <?php if ($lines === []): ?><p class="muted">Aucun élément enregistré.</p><?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>

<nav class="tabs tabs--top">
    <a class="<?= $tab === 'commentaires' ? 'on' : '' ?>" href="<?= url($base . '/commentaires') . $q ?>">Commentaires <b><?= (int) ($teamCount ?? 0) ?></b></a>
    <a class="<?= $tab === 'activites' ? 'on' : '' ?>" href="<?= url($base . '/activites') . $q ?>">Activités <b><?= count($activities ?? []) ?></b></a>
    <a class="<?= $tab === 'cahier' ? 'on' : '' ?>" href="<?= url($base . '/cahier') . $q ?>">Cahier de texte <b><?= count($notebook ?? []) ?></b></a>
</nav>

<?php if (in_array($tab, ['commentaires', 'echanges'], true)): ?>

    <?php if ($canEdit): ?>
        <section class="panelc">
            <h2 style="margin:0 0 4px;font-size:14px;color:#1B3A4B"><?= $tab === 'echanges' ? 'Écrire à l’élève' : 'Note interne à l’équipe' ?></h2>
            <p class="muted" style="margin:0 0 6px"><?= $tab === 'echanges' ? 'Ce message est visible par l’élève sur sa carte.' : 'Visible seulement par les formateurs, le CFC et l’administration.' ?></p>
            <form class="stack" method="post" action="<?= url($base . '/' . $tab) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="comment">
                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                <textarea name="body" placeholder="<?= $tab === 'echanges' ? 'Réponse à l’élève, consigne, encouragement…' : 'Observation, conseil, point de vigilance…' ?>"></textarea>
                <div><button class="btn" type="submit">Publier</button></div>
            </form>
        </section>
    <?php endif; ?>

    <?php if (($comments ?? []) === []): ?>
        <p class="muted"><?= $tab === 'echanges' ? 'Aucun échange avec l’élève pour cette compétence.' : 'Aucune note interne pour cette compétence.' ?></p>
    <?php endif; ?>
    <?php foreach (($comments ?? []) as $cm): ?>
        <article class="card2">
            <h3><?php if ((int) ($cm['student_id'] ?? 0) > 0): ?>Élève <?= e(trim((string) ($cm['student_first'] ?? '') . ' ' . (string) ($cm['student_last'] ?? ''))) ?><?php else: ?><?= e(trim((string) ($cm['first_name'] ?? '') . ' ' . (string) ($cm['last_name'] ?? '')) ?: 'Compte supprimé') ?><?php endif; ?>
                <span class="badge <?= ($cm['audience'] ?? '') === 'apprenant' ? 'learner' : 'team' ?>"><?= ($cm['audience'] ?? '') === 'apprenant' ? 'Élève' : 'Interne' ?></span>
            </h3>
            <p class="who"><?= e((string) ($cm['created_at'] ?? '')) ?></p>
            <p><?= e((string) $cm['body']) ?></p>
            <?php if ($canEdit && ((int) ($cm['user_id'] ?? 0) === $currentUser || $isAdmin)): ?>
                <form method="post" action="<?= url($base . '/' . $tab) ?>" style="margin-top:8px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do" value="comment_delete">
                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                    <input type="hidden" name="id" value="<?= (int) $cm['id'] ?>">
                    <button class="btn danger" type="submit">Supprimer</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>

<?php elseif ($tab === 'activites'): ?>

    <h2 style="margin:0 0 4px;font-size:16px;color:#1B3A4B">Derniers événements</h2>
    <p class="sub">Coches, séances, notes et activités, du plus récent au plus ancien.</p>

    <?php if (($evenements ?? []) === []): ?>
        <p class="muted">Aucun événement enregistré sur cette compétence.</p>
    <?php endif; ?>
    <?php foreach (($evenements ?? []) as $ev): ?>
        <div class="evt evt--<?= e((string) ($ev['type'] ?? 'autre')) ?>">
            <span class="evt__d"><?= e(substr((string) ($ev['date'] ?? ''), 0, 16)) ?></span>
            <span class="evt__b">
                <b><?= e((string) ($ev['titre'] ?? '')) ?></b>
                <span><?= e((string) ($ev['detail'] ?? '')) ?><?php if ((string) ($ev['auteur'] ?? '') !== ''): ?> · <?= e((string) $ev['auteur']) ?><?php endif; ?></span>
            </span>
        </div>
    <?php endforeach; ?>

    <?php if ($canEdit): ?>
        <details class="acc">
            <summary>Ajouter une activité</summary>
            <div class="acc__b">
                <form class="stack" method="post" action="<?= url($base . '/activites') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do" value="activity">
                    <input type="hidden" name="tab" value="activites">
                    <input type="text" name="title" placeholder="Intitulé de l’activité">
                    <div class="row">
                        <input type="date" name="activity_date" style="max-width:180px">
                        <select name="kind" style="max-width:220px">
                            <option value="">Type…</option>
                            <option value="cours">Cours</option>
                            <option value="atelier">Atelier</option>
                            <option value="evaluation">Évaluation</option>
                            <option value="visite">Visite / terrain</option>
                        </select>
                    </div>
                    <textarea name="notes" placeholder="Déroulé, consignes, attendus…"></textarea>
                    <div><button class="btn" type="submit">Ajouter</button></div>
                </form>
            </div>
        </details>
    <?php endif; ?>

    <?php if (($activities ?? []) !== []): ?>
        <details class="acc">
            <summary>Activités planifiées (<?= count($activities ?? []) ?>)</summary>
            <div class="acc__b">
                <?php foreach ($activities as $ac): ?>
                    <article class="card2">
                        <h3><?= e((string) $ac['title']) ?><?php if (($ac['kind'] ?? '') !== ''): ?> <span class="badge team"><?= e((string) $ac['kind']) ?></span><?php endif; ?></h3>
                        <p class="who"><?= e((string) ($ac['activity_date'] ?? 'date libre')) ?></p>
                        <?php if (($ac['notes'] ?? '') !== ''): ?><p><?= e((string) $ac['notes']) ?></p><?php endif; ?>
                        <?php if ($canEdit): ?>
                            <form method="post" action="<?= url($base . '/activites') ?>" style="margin-top:8px">
                                <?= csrf_field() ?>
                                <input type="hidden" name="do" value="activity_delete">
                                <input type="hidden" name="tab" value="activites">
                                <input type="hidden" name="id" value="<?= (int) $ac['id'] ?>">
                                <button class="btn danger" type="submit">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endif; ?>

<?php elseif ($tab === 'cahier'): ?>

    <?php if ($canEdit): ?>
        <section class="panelc">
            <h2 style="margin:0 0 8px;font-size:14px;color:#1B3A4B">Ajouter une séance</h2>
            <form class="stack" method="post" action="<?= url($base . '/cahier') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="notebook">
                <input type="hidden" name="tab" value="cahier">
                <div class="row">
                    <input type="date" name="session_date" style="max-width:180px">
                    <input type="text" name="title" placeholder="Ce qui a été abordé" style="flex:1;min-width:200px">
                </div>
                <textarea name="body" placeholder="Contenu de la séance, consignes, points traités…"></textarea>
                <label class="muted" for="support">Support (PDF, Word, image, zip — 20 Mo max)</label>
                <input id="support" type="file" name="support" accept=".pdf,.doc,.docx,.odt,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.zip">
                <div><button class="btn" type="submit">Enregistrer la séance</button></div>
            </form>
        </section>
    <?php endif; ?>

    <?php if (($notebook ?? []) === []): ?>
        <p class="muted">Le cahier de texte de cette compétence est vide.</p>
    <?php endif; ?>
    <?php foreach (($notebook ?? []) as $note): ?>
        <article class="card2">
            <h3><?= e((string) $note['title']) ?></h3>
            <p class="who"><?= e((string) ($note['session_date'] ?? '')) ?>
                <?php if ((int) ($note['trainer_id'] ?? 0) > 0): ?>· <?= e(trim((string) ($note['first_name'] ?? '') . ' ' . (string) ($note['last_name'] ?? ''))) ?><?php endif; ?>
            </p>
            <?php if (($note['body'] ?? '') !== ''): ?><p><?= e((string) $note['body']) ?></p><?php endif; ?>
            <div class="row" style="margin-top:8px">
                <?php if (($note['file_path'] ?? '') !== ''): ?>
                    <a class="btn ghost" href="<?= url('/' . ltrim((string) $note['file_path'], '/')) ?>" target="_blank" rel="noopener"><?= e((string) ($note['file_name'] ?? 'Support')) ?></a>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                    <form method="post" action="<?= url($base . '/cahier') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="do" value="notebook_delete">
                        <input type="hidden" name="tab" value="cahier">
                        <input type="hidden" name="id" value="<?= (int) $note['id'] ?>">
                        <button class="btn danger" type="submit">Supprimer</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>

<?php endif; ?>
</main>
<footer>kompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
<script src="<?= url('/public/js/kompboard-checks.js') ?>?v=<?= e($kbVersion) ?>" defer></script>
</body>
</html>
