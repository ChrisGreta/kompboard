<?php
$kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt'));
$boardId = (int) $board['id'];
$base = '/formateur/' . $boardId . '/livret';
$student = (int) ($studentId ?? 0);
$learnersById = [];
foreach (($learners ?? []) as $m) {
    $learnersById[(int) $m['id']] = $m;
}
$studentRow = $student > 0 ? ($learnersById[$student] ?? null) : null;
$labels = ['' => 'Non abordée', 'ok' => 'Acquise', 'mid' => 'En cours', 'ko' => 'Abordée, non acquise'];
$pct = (int) ($total ?? 0) > 0 ? (int) round(100 * (int) $covered / (int) $total) : 0;
$statut = static function (string $code): string {
    return $code === 'ok' ? 'ok' : ($code === 'mid' ? 'mid' : ($code === 'ko' ? 'ko' : 'nil'));
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Livret ECF · <?= e($board['title']) ?></title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>
<?= \App\Core\View::partial('_navcss') ?>
main.ecf{max-width:960px;padding:18px 20px 40px}
.back{display:inline-block;margin:0 0 12px;font-size:13px;color:#4904FD;text-decoration:none}
.panelc{background:#fff;border:1px solid #E5E7EB;border-radius:14px;padding:16px}
.panelc h1{margin:0;font-size:19px;color:#1B3A4B;line-height:1.3}
.panelc .sub{margin:4px 0 0;font-size:13px;color:#6B7280}
.bar{height:8px;border-radius:999px;background:#EEF0F4;overflow:hidden;margin:12px 0 6px}
.bar>span{display:block;height:100%;background:#1E8E3E}
.kpi{display:flex;gap:16px;flex-wrap:wrap;font-size:12px;color:#6B7280}
.kpi b{color:#1B3A4B}
.list{margin:14px 0 0;display:grid;gap:8px}
.lrow{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #E5E7EB;border-radius:10px;padding:10px 12px;text-decoration:none;color:inherit}
.lrow__n{flex:1;min-width:0;font-size:14px;color:#111827;font-weight:600}
.lrow__m{font-size:12px;color:#6B7280;font-weight:400;display:block}
.lrow__c{font-size:12px;color:#374151;white-space:nowrap}
.lrow__c b{font-size:13px}
.sheetp{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:16px;margin:14px 0 0}
.sheetp__h{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;border-bottom:2px solid #4904FD;padding:0 0 8px}
.sheetp__h h2{margin:0;font-size:15px;color:#1B3A4B;line-height:1.35}
.sheetp__h span{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#6B7280;white-space:nowrap}
.sheetp h3{margin:14px 0 6px;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#6B7280}
table.k{width:100%;border-collapse:collapse;font-size:13px}
table.k th{text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.03em;color:#6B7280;padding:6px 8px;border-bottom:1px solid #E5E7EB}
table.k td{padding:7px 8px;border-bottom:1px solid #F1F2F6;vertical-align:top;color:#111827}
table.k td.code{white-space:nowrap;color:#4904FD;font-weight:600;font-size:12px}
.st{display:inline-block;padding:1px 8px;border-radius:999px;font-size:11px;font-weight:600}
.st.ok{background:#E6F4EA;color:#137333}
.st.mid{background:#FEF7E0;color:#8A6D00}
.st.ko{background:#FDECEA;color:#B3261E}
.st.nil{background:#F3F4F6;color:#6B7280}
.seances{margin:0;padding:0;list-style:none;font-size:13px;color:#374151}
.seances li{padding:5px 0;border-bottom:1px dotted #EEF0F4;display:flex;gap:8px}
.seances li:last-child{border-bottom:0}
.seances time{flex:0 0 88px;color:#6B7280;font-size:12px}
.verdict{display:grid;gap:8px;margin:10px 0 0}
.verdict label{display:flex;align-items:center;gap:8px;font-size:13px;color:#111827;border:1px solid #E5E7EB;border-radius:8px;padding:8px 10px;background:#fff}
.verdict input{margin:0}
.verdict label.on{border-color:#4904FD;background:#F5F2FF}
.vgrid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.visas{margin:8px 0 0;padding:0;list-style:none;font-size:12px;color:#374151}
.visas li{padding:4px 0;border-bottom:1px dotted #EEF0F4;display:flex;gap:8px;align-items:center}
.visas li:last-child{border-bottom:0}
.visas b{color:#1B3A4B}
.jury{margin:12px 0 0;border:1px solid #E5E7EB;border-radius:10px;padding:10px 12px;background:#FAFAFF}
.jury__t{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#6B7280;margin:0 0 6px}
.jury__v{font-size:13px;color:#111827}
.jury__v b.bad{color:#B3261E}
.jury__v b.good{color:#137333}
.sig{display:inline-block;border-bottom:1px solid #9CA3AF;min-width:120px}
.legal{margin:14px 0 0;padding:10px 12px;border:1px dashed #CBD5E1;border-radius:10px;font-size:12px;color:#475569;line-height:1.5}
form.stack{display:grid;gap:8px;margin:10px 0 0}
input[type=text],input[type=date],textarea,select{width:100%;border:1px solid #E5E7EB;border-radius:8px;padding:8px 10px;font-size:13px;background:#fff;font-family:inherit}
textarea{min-height:60px;resize:vertical}
.btn{display:inline-block;border:0;border-radius:8px;padding:9px 14px;background:#4904FD;color:#fff;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none}
.btn.ghost{background:#F3F4F6;color:#374151}
.btn.danger{background:#FDECEA;color:#B3261E}
.btn.sm{padding:6px 10px;font-size:12px}
.flash{padding:10px 12px;border-radius:8px;font-size:13px;margin:0 0 12px}
.flash.success{background:#E6F4EA;color:#137333}
.flash.error{background:#FDECEA;color:#B3261E}
.row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.muted{font-size:12px;color:#6B7280}
.hint{font-size:12px;color:#6B7280;margin:6px 0 0}
details.pick{margin:10px 0 0;border:1px solid #E5E7EB;border-radius:10px;background:#fff}
details.pick>summary{list-style:none;cursor:pointer;padding:9px 12px;font-size:13px;font-weight:600;color:#374151}
details.pick>summary::-webkit-details-marker{display:none}
details.pick>summary::before{content:"▸";color:#9CA3AF;margin-right:6px}
details.pick[open]>summary::before{content:"▾"}
.pick__b{padding:0 12px 12px;display:grid;gap:6px;max-height:320px;overflow:auto}
.pick__b label{display:flex;gap:8px;align-items:flex-start;font-size:13px;color:#111827}
.missing{margin:12px 0 0;padding:12px;border-radius:10px;background:#FEF7E0;color:#6B4E00;font-size:13px}
@media(max-width:680px){main.ecf{padding:14px}.vgrid{grid-template-columns:1fr}.sheetp{padding:12px}}
@media print{
  body{background:#fff}
  .noprint{display:none !important}
  main.ecf{max-width:none;padding:0}
  .sheetp{border:0;border-radius:0;margin:0;padding:0 0 8mm;page-break-after:always}
  .sheetp:last-child{page-break-after:auto}
  .st{border:1px solid #CBD5E1}
  .verdict label{border:0;padding:2px 0}
}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => (string) $board['title'],
    'navSub'    => 'Livret ECF',
    'navActive' => 'dashboard',
    'isAdmin'   => $isAdmin ?? false,
    'canCreate' => false,
]) ?>
<main class="ecf">
<a class="back noprint" href="<?= url('/formateur/' . $boardId) ?>">← Retour au plateau</a>

<?php foreach (($flashes ?? []) as $f): ?>
    <p class="flash <?= e((string) ($f['type'] ?? 'success')) ?> noprint"><?= e((string) ($f['message'] ?? '')) ?></p>
<?php endforeach; ?>

<?php if (!empty($missing)): ?>
    <p class="missing">La fonction livret n est pas encore installee sur cette base : ouvrez l onglet Maintenance puis « Appliquer les scripts » (schéma 013).</p>
<?php endif; ?>

<?php if ($studentRow === null): ?>
<section class="panelc noprint">
    <h1>Livret d évaluations passées en cours de formation</h1>
    <p class="sub">Une fiche par activité type, pour chaque candidat : compétences mobilisées, séances du cahier de texte, verdict de l équipe et avis du jury.</p>
    <?php if (!empty($activities)): ?>
        <div class="bar"><span style="width: <?= $pct ?>%"></span></div>
        <div class="kpi">
            <span><b><?= count($activities) ?></b> activité(s) type</span>
            <span><b><?= count($cards) ?></b> compétence(s) rattachée(s)</span>
            <span><b><?= count($learners) ?></b> candidat(s)</span>
        </div>
    <?php endif; ?>
    <div class="list">
        <?php if ($learners === []): ?>
            <p class="muted">Aucun apprenant rattaché à cette formation.</p>
        <?php endif; ?>
        <?php foreach ($learners as $m): ?>
            <?php
            $mid = (int) $m['id'];
            $ok = 0;
            $seen = 0;
            foreach ($cards as $cid => $c) {
                [$code] = $stateOfCard((int) $cid, $mid);
                if ($code !== '') { $seen++; }
                if ($code === 'ok') { $ok++; }
            }
            ?>
            <a class="lrow" href="<?= url($base . '/' . $mid) ?>">
                <span class="lrow__n"><?= e(trim((string) $m['last_name'] . ' ' . (string) $m['first_name'])) ?>
                    <span class="lrow__m"><?= e((string) ($m['email'] ?? '')) ?></span>
                </span>
                <span class="lrow__c"><b><?= $seen ?></b>/<?= count($cards) ?> abordées · <?= $ok ?> acquises</span>
                <span aria-hidden="true">→</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php if (!empty($isAdmin)): ?>
<section class="panelc noprint" style="margin-top:14px">
    <h2 style="margin:0;font-size:15px;color:#1B3A4B">Activités types</h2>
    <p class="hint">L unité du livret est l activité type : elle regroupe les compétences évaluées au cours de la même situation professionnelle.</p>
    <?php foreach ($activities as $a): ?>
        <?php $nb = count($links[(int) $a['id']] ?? []); ?>
        <div class="row" style="justify-content:space-between;border-bottom:1px solid #F1F2F6;padding:7px 0">
            <span style="font-size:13px;color:#111827"><b><?= e((string) ($a['code'] ?? '')) ?></b> <?= e((string) $a['title']) ?> <span class="muted">· <?= $nb ?> compétence(s)</span></span>
            <form method="post" action="<?= url($base) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="ecf_activity_delete">
                <input type="hidden" name="activity" value="<?= (int) $a['id'] ?>">
                <button class="btn danger sm" type="submit">Supprimer</button>
            </form>
        </div>
    <?php endforeach; ?>
    <details class="pick">
        <summary>Ajouter une activité type</summary>
        <div class="pick__b">
            <form method="post" action="<?= url($base) ?>" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="ecf_activity_create">
                <input type="text" name="code" placeholder="Code (ex. AT1)">
                <input type="text" name="title" placeholder="Intitulé de l activité type" required>
                <div style="font-size:12px;color:#6B7280">Compétences évaluées</div>
                <div style="display:grid;gap:6px;max-height:300px;overflow:auto">
                    <?php foreach ($cards as $cid => $c): ?>
                        <label style="display:flex;gap:8px;align-items:flex-start;font-size:13px">
                            <input type="checkbox" name="cards[]" value="<?= (int) $cid ?>" style="margin-top:2px">
                            <span><b style="color:#4904FD"><?= e((string) ($c['competence_code'] ?? '')) ?></b> <?= e((string) $c['title']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button class="btn" type="submit">Créer l activité type</button>
            </form>
        </div>
    </details>
</section>
<?php endif; ?>

<?php else: ?>
<?php
$nom = trim((string) $studentRow['last_name'] . ' ' . (string) $studentRow['first_name']);
$signataire = [];
$myVisas = [];
?>
<section class="panelc">
    <div class="row noprint" style="justify-content:space-between">
        <span class="muted">Candidat</span>
        <a class="btn ghost sm" href="<?= url($base) ?>">Changer de candidat</a>
    </div>
    <h1><?= e($nom) ?></h1>
    <p class="sub"><?= e((string) $board['title']) ?> · livret d évaluations passées en cours de formation</p>
    <div class="bar"><span style="width: <?= $pct ?>%"></span></div>
    <div class="kpi">
        <span><b><?= (int) $covered ?></b>/<?= (int) $total ?> compétences abordées</span>
        <span><?= $pct ?> % du référentiel</span>
        <?php if (!empty($activities)): ?>
            <span><b><?= count($activities) ?></b> activité(s) type</span>
        <?php endif; ?>
    </div>
    <p class="legal">Le jury vérifie que les huit compétences du titre sont abordées par les évaluations conduites en cours de formation. Chaque fiche ci-dessous porte les compétences mobilisées, les séances réalisées, le verdict de l équipe pédagogique et son visa.</p>
    <div class="row noprint" style="margin-top:12px">
        <button class="btn" type="button" data-print>Imprimer le livret</button>
    </div>
</section>

<?php if ($activities === []): ?>
    <section class="sheetp"><p class="muted">Aucune activité type déclarée. <?= !empty($isAdmin) ? 'Créez-les depuis la liste des candidats.' : 'L administrateur doit les créer.' ?></p></section>
<?php endif; ?>

<?php $n = 0; foreach ($activities as $a): $n++; ?>
    <?php
    $activityId = (int) $a['id'];
    $acards = $links[$activityId] ?? [];
    $lv = $livrets[$activityId][$student] ?? null;
    $activityVisas = $lv !== null ? ($visas[(int) $lv['id']] ?? []) : [];
    $rows = [];
    $seancesAct = [];
    $activityTrainers = [];
    foreach ($acards as $cid) {
        $cid = (int) $cid;
        if (!isset($cards[$cid])) { continue; }
        [$code, $label] = $stateOfCard($cid, $student);
        $rows[] = ['code' => $code, 'label' => $label, 'cp' => (string) ($cards[$cid]['competence_code'] ?? ''), 'title' => (string) $cards[$cid]['title']];
        foreach ($seances[$cid] ?? [] as $s) { $seancesAct[] = $s; }
        foreach ($trainersByCard[$cid] ?? [] as $t) {
            $activityTrainers[(int) $t['id']] = trim((string) $t['first_name'] . ' ' . (string) $t['last_name']);
        }
    }
    usort($seancesAct, static function ($x, $y) { return strcmp((string) ($x['session_date'] ?? ''), (string) ($y['session_date'] ?? '')); });
    $actCovered = 0;
    foreach ($rows as $r) { if ($r['code'] !== '') { $actCovered++; } }
    $verdict = (string) ($lv['verdict'] ?? '');
    ?>
    <section class="sheetp">
        <div class="sheetp__h">
            <h2>Activité type <?= $n ?><?= (string) ($a['code'] ?? '') !== '' ? ' · ' . e((string) $a['code']) : '' ?> — <?= e((string) $a['title']) ?></h2>
            <span><?= $actCovered ?>/<?= count($rows) ?> compétence(s)</span>
        </div>

        <h3>Compétences évaluées</h3>
        <table class="k">
            <thead><tr><th style="width:86px">Code</th><th>Compétence professionnelle</th><th style="width:130px">État du candidat</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="code"><?= e($r['cp']) ?></td>
                    <td><?= e($r['title']) ?></td>
                    <td><span class="st <?= $statut($r['code']) ?>"><?= e($r['label']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($rows === []): ?>
                <tr><td colspan="3" class="muted">Aucune compétence rattachée à cette activité.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

        <h3>Séances réalisées</h3>
        <?php if ($seancesAct === []): ?>
            <p class="muted">Aucune séance au cahier de texte pour ces compétences.</p>
        <?php else: ?>
            <ul class="seances">
                <?php foreach ($seancesAct as $s): ?>
                    <li>
                        <time><?= $s['session_date'] ? e(date('d/m/Y', strtotime((string) $s['session_date']))) : '—' ?></time>
                        <span style="flex:1;min-width:0"><?= e((string) ($s['title'] !== '' && $s['title'] !== null ? $s['title'] : (string) ($s['file_name'] ?? ''))) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h3>Verdict de l équipe pédagogique</h3>
        <?php if ($canEdit): ?>
            <form method="post" action="<?= url($base . '/' . $student) ?>" class="noprint">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="ecf_verdict">
                <input type="hidden" name="activity" value="<?= $activityId ?>">
                <div class="verdict">
                    <label class="<?= $verdict === 'satisfait' ? 'on' : '' ?>"><input type="radio" name="verdict" value="satisfait" <?= $verdict === 'satisfait' ? 'checked' : '' ?>> Avoir satisfait aux évaluations</label>
                    <label class="<?= $verdict === 'non_satisfait' ? 'on' : '' ?>"><input type="radio" name="verdict" value="non_satisfait" <?= $verdict === 'non_satisfait' ? 'checked' : '' ?>> Ne pas avoir satisfait aux évaluations</label>
                </div>
                <div class="vgrid" style="margin-top:8px">
                    <textarea name="attention" placeholder="Points d attention"><?= e((string) ($lv['attention'] ?? '')) ?></textarea>
                    <textarea name="reevaluer" placeholder="Compétences à réévaluer"><?= e((string) ($lv['reevaluer'] ?? '')) ?></textarea>
                </div>
                <button class="btn sm" type="submit" style="margin-top:8px">Enregistrer le verdict</button>
            </form>
        <?php endif; ?>
        <p class="jury__v noprint" style="display:<?= $canEdit ? 'none' : 'block' ?>"><?= $verdict === 'satisfait' ? 'Avoir satisfait' : ($verdict === 'non_satisfait' ? 'Ne pas avoir satisfait' : 'En attente') ?></p>
        <p class="jury__v" style="display:<?= $canEdit ? 'block' : 'none' ?>">
            <?= $verdict === 'satisfait' ? 'Avoir satisfait aux évaluations' : ($verdict === 'non_satisfait' ? 'Ne pas avoir satisfait aux évaluations' : 'Verdict non renseigné') ?>
            <?php if ((string) ($lv['attention'] ?? '') !== ''): ?><br><span class="muted">Points d attention : </span><?= e((string) $lv['attention']) ?><?php endif; ?>
            <?php if ((string) ($lv['reevaluer'] ?? '') !== ''): ?><br><span class="muted">À réévaluer : </span><?= e((string) $lv['reevaluer']) ?><?php endif; ?>
        </p>

        <h3>Formateur(s) évaluateur(s) et visa</h3>
        <ul class="visas">
            <?php foreach ($activityVisas as $v): ?>
                <li><b><?= e(trim((string) ($v['first_name'] ?? '') . ' ' . (string) ($v['last_name'] ?? ''))) ?></b> <span class="muted">visa apposé le <?= e(date('d/m/Y', strtotime((string) $v['signed_at']))) ?></span></li>
            <?php endforeach; ?>
            <?php if ($activityVisas === []): ?>
                <li class="muted">Aucun visa.</li>
            <?php endif; ?>
        </ul>
        <?php if ($activityTrainers !== []): ?>
            <p class="muted" style="margin:6px 0 0">Évaluateurs de cette activité : <?= e(implode(', ', $activityTrainers)) ?></p>
        <?php endif; ?>
        <?php if ($canEdit): ?>
            <form method="post" action="<?= url($base . '/' . $student) ?>" class="noprint" style="margin-top:8px">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="ecf_visa">
                <input type="hidden" name="activity" value="<?= $activityId ?>">
                <button class="btn ghost sm" type="submit">Apposer mon visa</button>
            </form>
        <?php endif; ?>

        <?php if (!empty($isAdmin)): ?>
            <div class="jury noprint">
                <p class="jury__t">Avis du jury</p>
                <form method="post" action="<?= url($base . '/' . $student) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do" value="ecf_jury">
                    <input type="hidden" name="activity" value="<?= $activityId ?>">
                    <div class="row" style="gap:14px">
                        <label style="font-size:13px"><input type="radio" name="jury" value="valide" <?= (string) ($lv['jury_verdict'] ?? '') === 'valide' ? 'checked' : '' ?>> Validé</label>
                        <label style="font-size:13px"><input type="radio" name="jury" value="refuse" <?= (string) ($lv['jury_verdict'] ?? '') === 'refuse' ? 'checked' : '' ?>> Refusé</label>
                        <input type="radio" name="jury" value="" <?= (string) ($lv['jury_verdict'] ?? '') === '' ? 'checked' : '' ?> style="display:none">
                    </div>
                    <textarea name="observations" placeholder="Observations du jury" style="margin-top:8px"><?= e((string) ($lv['observations'] ?? '')) ?></textarea>
                    <button class="btn sm" type="submit" style="margin-top:8px">Enregistrer l avis</button>
                </form>
            </div>
        <?php elseif ((string) ($lv['jury_verdict'] ?? '') !== ''): ?>
            <div class="jury">
                <p class="jury__t">Avis du jury</p>
                <p class="jury__v"><b class="<?= (string) $lv['jury_verdict'] === 'valide' ? 'good' : 'bad' ?>"><?= (string) $lv['jury_verdict'] === 'valide' ? 'Validé' : 'Refusé' ?></b>
                <?php if ((string) ($lv['observations'] ?? '') !== ''): ?> · <?= e((string) $lv['observations']) ?><?php endif; ?></p>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
<?php endif; ?>
</main>
<script src="<?= url('/public/js/kompboard-print.js') ?>?v=<?= e($kbVersion) ?>"></script>
</body>
</html>
