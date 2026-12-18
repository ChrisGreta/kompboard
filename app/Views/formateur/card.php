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
<title><?= e($card['title']) ?> · KompBoard</title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>
<?= \App\Core\View::partial('_navcss') ?>
main.cardmain{max-width:900px;padding:18px 20px 40px}
.back{display:inline-block;margin:0 0 12px;font-size:13px;color:#4904FD;text-decoration:none}
.panelc{background:#fff;border:1px solid #E5E7EB;border-radius:14px;padding:18px}
.panelc h1{margin:0;font-size:19px;color:#1B3A4B;line-height:1.3}
.code{display:inline-block;margin-bottom:6px;font-size:11px;letter-spacing:.04em;text-transform:uppercase;color:#6B7280}
.tags{margin:8px 0 0}
.lbl-pill{display:inline-block;padding:2px 9px;border-radius:999px;font-size:10px;font-weight:600;color:#fff;background:var(--label,#64748b);margin:0 4px 4px 0}
.desc{margin:12px 0 0;color:#374151;font-size:14px;white-space:pre-wrap}
.meta{display:grid;grid-template-columns:140px 1fr;gap:8px;margin:14px 0 0;font-size:13px}
.meta dt{color:#6B7280}
.meta dd{margin:0;color:#1F2937}
.due-late{color:#B3261E;font-weight:600}
.due-soon{color:#9A7B00;font-weight:600}
.tabs{display:flex;gap:4px;border-bottom:1px solid #E5E7EB;margin:18px 0 14px;overflow:auto}
.eleves{margin:6px 0 0 0}
.eleves summary{cursor:pointer;font-size:12px;color:#4904FD;padding:4px 0}
.eleves .line{padding:2px 0 2px 10px;border-bottom:1px dotted #EEF0F4}
.tabs--bottom{margin:22px 0 0;padding-top:8px;border-bottom:0;border-top:1px solid #E5E7EB;position:sticky;bottom:0;background:#fff;z-index:5}
.tabs a{padding:9px 12px;text-decoration:none;color:#4B5563;font-size:14px;border-bottom:2px solid transparent;white-space:nowrap}
.tabs a.on{color:#4904FD;border-bottom-color:#4904FD;font-weight:600}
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
    <?php if (($card['competence_code'] ?? '') !== ''): ?><span class="code"><?= e($card['competence_code']) ?></span><?php endif; ?>
    <h1><?= e($card['title']) ?></h1>
    <?php if ($card['labels'] !== []): ?>
        <div class="tags">
            <?php foreach ($card['labels'] as $label): ?>
                <span class="lbl-pill" style="--label: <?= e($label['color']) ?>"><?= e($label['name']) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($canEdit): ?>
        <form class="stack" method="post" action="<?= url($base) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="do" value="description">
            <input type="hidden" name="etudiant" value="<?= $studentId ?>">
            <label class="muted" for="desc">Description</label>
            <textarea id="desc" name="description" placeholder="Ce que couvre cette compétence, le contexte, la preuve attendue…"><?= e((string) ($card['description'] ?? '')) ?></textarea>
            <div><button class="btn" type="submit">Enregistrer la description</button></div>
        </form>
    <?php elseif (($card['description'] ?? '') !== ''): ?>
        <p class="desc"><?= e($card['description']) ?></p>
    <?php endif; ?>

    <dl class="meta">
        <dt>Étape</dt><dd><?= e((string) ($card['column_title'] ?? '—')) ?></dd>
        <dt>Bloc</dt><dd><?= e((string) ($card['bloc_code'] ?? '—')) ?></dd>
        <dt>Domaine</dt><dd><?= e((string) ($card['domain_code'] ?? '—')) ?></dd>
        <dt>Échéance</dt>
        <dd>
            <?php if ($canEdit): ?>
                <form method="post" action="<?= url($base) ?>" class="row">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do" value="due">
                    <input type="hidden" name="etudiant" value="<?= $studentId ?>">
                    <input type="date" name="due_date" value="<?= e($due) ?>" style="max-width:180px">
                    <button class="btn ghost" type="submit">Fixer</button>
                </form>
            <?php else: ?>
                <?= e($due !== '' ? $due : 'non fixée') ?>
            <?php endif; ?>
        </dd>
        <dt>Formateurs</dt><dd><?= count($trainers) ?> affecté(s)</dd>
    </dl>
</section>



<?php if (!empty($isProfesseur) && !$canEdit): ?>
    <p class="muted" style="background:#FEF7E0;border-radius:8px;padding:8px 10px">Vous consultez cette compétence sans y être rattaché : la saisie est réservée aux chargés de formation affectés à la session.</p>
<?php endif; ?>

<section class="sect">
    <h2>Équipe de la compétence</h2>
    <p class="sub">Seuls les chargés de formation rattachés à la session peuvent être affectés à cette compétence.</p>
    <?php if ($trainers === []): ?>
        <p class="muted">Aucun formateur affecté pour l’instant.</p>
    <?php endif; ?>
    <?php foreach ($trainers as $t): ?>
        <div class="line">
            <span class="txt"><?= e(trim((string) ($t['first_name'] ?? '') . ' ' . (string) ($t['last_name'] ?? ''))) ?></span>
            <span class="count"><?= (string) ($t['role'] ?? 'intervenant') === 'responsable' ? 'Responsable' : 'Intervenant' ?></span>
            <?php if ($canEdit && ((int) ($t['user_id'] ?? 0) === (int) ($currentUser ?? 0) || !empty($isAdmin))): ?>
                <form class="chk" method="post" action="<?= url($base) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do" value="unassign_trainer">
                    <input type="hidden" name="user_id" value="<?= (int) ($t['user_id'] ?? 0) ?>">
                    <input type="hidden" name="tab" value="competence">
                    <input type="hidden" name="etudiant" value="<?= $studentId ?>">
                    <button class="nil" type="submit" title="Retirer" aria-label="Retirer">✕</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php if ($canEdit): ?>
        <form method="post" action="<?= url($base) ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:10px">
            <?= csrf_field() ?>
            <input type="hidden" name="do" value="assign_trainer">
            <input type="hidden" name="tab" value="competence">
            <input type="hidden" name="etudiant" value="<?= $studentId ?>">
            <?php if (!empty($isAdmin) || ($role ?? '') === 'cfc'): ?>
                <select name="user_id" required>
                    <option value="">Choisir un chargé de formation</option>
                    <?php foreach ($sessionTrainers as $st): ?>
                        <option value="<?= (int) $st['id'] ?>"><?= e(trim((string) $st['first_name'] . ' ' . (string) $st['last_name'])) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="role"><option value="intervenant">Intervenant</option><option value="responsable">Responsable</option></select>
                <button class="btn" type="submit">Affecter</button>
            <?php else: ?>
                <input type="hidden" name="user_id" value="<?= (int) ($currentUser ?? 0) ?>">
                <button class="btn" type="submit">M’affecter à cette compétence</button>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</section>

<?php
$lists = [
    'criteres'     => ['Critères d’évaluation', 'criterion', $detail['criteria']],
    'savoir-faire' => ['Savoir-faire', 'item', $detail['savoir_faire']],
    'savoirs'      => ['Savoirs', 'item', $detail['savoirs']],
];
$current = $lists[$tab] ?? $lists['criteres'];
[$listTitle, $listKind, $lines] = $current;
?>
<?php if ($tab !== '' && isset($lists[$tab])): ?>

    <h2 style="margin:0 0 4px;font-size:16px;color:#1B3A4B"><?= e($listTitle) ?> <span class="count">(<?= count($lines) ?>)</span></h2>
    <p class="sub">Cochez pour tout le groupe, puis ajustez élève par élève dans l’accordéon.</p>

    <?php if ($learners === []): ?>
        <p class="muted" style="background:#FEF7E0;border-radius:8px;padding:8px 10px">
            Aucun élève n’est inscrit à cette session : les coches individuelles sont impossibles.
            <a href="<?= url('/formateur/' . (int) $board['id'] . '/etudiants') ?>">Inscrire des élèves</a>.
        </p>
    <?php endif; ?>

    <div class="legend">
        <span class="ok"><b>✓</b> Acquis</span>
        <span class="mid"><b>~</b> En cours</span>
        <span class="ko"><b>✕</b> Non acquis</span>
        <span><b>·</b> À venir</span>
    </div>

    <?php foreach ($lines as $line): ?>
        <?php
        [$ok, $seen] = $ratio($line);
        $cur = $stateOf($line);
        $total = count($learners);
        ?>
        <section class="sect">
            <div class="line" style="align-items:flex-start">
                <span class="txt"><?= e((string) $line['label']) ?></span>
                <span class="count"><?= (int) $ok ?>/<?= $total ?></span>
                <?php if ($canEdit && $total > 0): ?>
                    <form class="chk" method="post" action="<?= url($base) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="do" value="check_all">
                        <input type="hidden" name="kind" value="<?= e($listKind) ?>">
                        <input type="hidden" name="item" value="<?= (int) $line['id'] ?>">
                        <input type="hidden" name="tab" value="<?= e($tab) ?>">
                        <button class="ok <?= $cur === 'acquis' ? 'on' : '' ?>" type="submit" name="state" value="acquis" title="Acquis pour tout le groupe" aria-label="Acquis pour tout le groupe">✓</button>
                        <button class="mid <?= $cur === 'en_cours' ? 'on' : '' ?>" type="submit" name="state" value="en_cours" title="En cours pour tout le groupe" aria-label="En cours pour tout le groupe">~</button>
                        <button class="ko <?= $cur === 'non_acquis' ? 'on' : '' ?>" type="submit" name="state" value="non_acquis" title="Non acquis pour tout le groupe" aria-label="Non acquis pour tout le groupe">✕</button>
                        <button class="nil" type="submit" name="state" value="" title="À venir pour tout le groupe" aria-label="À venir pour tout le groupe">·</button>
                    </form>
                <?php else: ?>
                    <span class="count"><?= e($statesLabel[$cur] ?? 'À venir') ?></span>
                <?php endif; ?>
            </div>

            <?php if ($canEdit && $total > 0): ?>
            <details class="eleves">
                <summary>Élèves (<?= $total ?>)</summary>
                <?php foreach ($learners as $m): ?>
                    <?php
                    $state = 'acquis';
                    $mine = '';
                    foreach (($line['states'] ?? []) as $sid => $st) {
                        if ((int) $sid === (int) $m['id']) {
                            $mine = (string) $st;
                        }
                    }
                    ?>
                    <div class="line">
                        <span class="txt"><?= e($m['first_name'] . ' ' . $m['last_name']) ?></span>
                        <form class="chk" method="post" action="<?= url($base) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="do" value="check">
                            <input type="hidden" name="kind" value="<?= e($listKind) ?>">
                            <input type="hidden" name="item" value="<?= (int) $line['id'] ?>">
                            <input type="hidden" name="member" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="etudiant" value="<?= $studentId ?>">
                            <input type="hidden" name="tab" value="<?= e($tab) ?>">
                            <button class="ok <?= $mine === 'acquis' ? 'on' : '' ?>" type="submit" name="state" value="acquis" title="Acquis" aria-label="Acquis">✓</button>
                            <button class="mid <?= $mine === 'en_cours' ? 'on' : '' ?>" type="submit" name="state" value="en_cours" title="En cours" aria-label="En cours">~</button>
                            <button class="ko <?= $mine === 'non_acquis' ? 'on' : '' ?>" type="submit" name="state" value="non_acquis" title="Non acquis" aria-label="Non acquis">✕</button>
                            <button class="nil <?= $mine === '' ? 'on' : '' ?>" type="submit" name="state" value="" title="À venir" aria-label="À venir">·</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </details>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    <?php if ($lines === []): ?><p class="muted">Aucun élément enregistré.</p><?php endif; ?>

<?php elseif (in_array($tab, ['commentaires', 'echanges'], true)): ?>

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

    <?php if ($canEdit): ?>
        <section class="panelc">
            <h2 style="margin:0 0 8px;font-size:14px;color:#1B3A4B">Nouvelle activité</h2>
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
        </section>
    <?php endif; ?>

    <?php if (($activities ?? []) === []): ?>
        <p class="muted">Aucune activité rattachée.</p>
    <?php endif; ?>
    <?php foreach (($activities ?? []) as $ac): ?>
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

<?php else: ?>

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
<nav class="tabs tabs--bottom">
    <a class="<?= $tab === 'criteres' ? 'on' : '' ?>" href="<?= url($base . '/criteres') . $q ?>">Critères (<?= count($detail['criteria']) ?>)</a>
    <a class="<?= $tab === 'savoir-faire' ? 'on' : '' ?>" href="<?= url($base . '/savoir-faire') . $q ?>">Savoir-faire (<?= count($detail['savoir_faire']) ?>)</a>
    <a class="<?= $tab === 'savoirs' ? 'on' : '' ?>" href="<?= url($base . '/savoirs') . $q ?>">Savoirs (<?= count($detail['savoirs']) ?>)</a>
    <a class="<?= $tab === 'commentaires' ? 'on' : '' ?>" href="<?= url($base . '/commentaires') . $q ?>">Commentaires équipe (<?= (int) ($teamCount ?? 0) ?>)</a>
    <a class="<?= $tab === 'echanges' ? 'on' : '' ?>" href="<?= url($base . '/echanges') . $q ?>">Élève (<?= (int) ($learnerCount ?? 0) ?>)</a>
    <a class="<?= $tab === 'activites' ? 'on' : '' ?>" href="<?= url($base . '/activites') . $q ?>">Activités (<?= count($activities ?? []) ?>)</a>
    <a class="<?= $tab === 'cahier' ? 'on' : '' ?>" href="<?= url($base . '/cahier') . $q ?>">Cahier de texte (<?= count($notebook ?? []) ?>)</a>
</nav>
</main>
<footer>KompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body>
</html>
