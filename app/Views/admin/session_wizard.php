<?php $kbVersion = trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nouvelle session · kompBoard</title>
<style>
<?= \App\Core\View::partial('_navcss') ?>
main{padding:18px 20px 40px;max-width:1000px}
h1{margin:0 0 4px;font-size:19px;color:#1B3A4B}
.sub{margin:0 0 16px;font-size:13px;color:#6B7280}
.steps{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 16px;padding:0;list-style:none}
.steps li{flex:1;min-width:150px;background:#F3F4F6;color:#6B7280;border-radius:9px;padding:9px 11px;font-size:12px}
.steps li b{display:block;font-size:10.5px;letter-spacing:.04em;text-transform:uppercase}
.steps li.done{background:#E8F5E9;color:#137333}
.steps li.cur{background:#EDE8FF;color:#4904FD}
.panel{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:16px;margin:0 0 12px}
.panel h2{margin:0 0 4px;font-size:15px;color:#1B3A4B}
.panel p.hint{margin:0 0 12px;font-size:12.5px;color:#6B7280}
label.f{display:block;font-size:12.5px;color:#374151;margin:0 0 10px}
input[type=text],input[type=date],input[type=number],select,textarea{width:100%;max-width:520px;border:1px solid #E5E7EB;border-radius:8px;padding:8px 10px;font-size:13px;font-family:inherit;background:#fff}
textarea{min-height:120px;max-width:none}
.btn{border:0;border-radius:8px;padding:9px 15px;background:#4904FD;color:#fff;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
.btn.ghost{background:#F3F4F6;color:#374151}
.err{background:#FDECEA;color:#B3261E;border-radius:8px;padding:9px 11px;font-size:12.5px;margin:0 0 12px}
table{width:100%;border-collapse:collapse;font-size:12.5px}
th{text-align:left;background:#F9FAFB;color:#4B5563;font-size:10.5px;text-transform:uppercase;letter-spacing:.03em;padding:7px 8px;border-bottom:1px solid #E5E7EB}
td{padding:7px 8px;border-bottom:1px solid #F3F4F6;vertical-align:top}
.tag{display:inline-block;background:#EEF2FF;color:#3730A3;border-radius:999px;padding:1px 7px;font-size:10.5px;margin:1px 3px 1px 0}
.prop{color:#137333;font-size:11px}
.actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:6px}
@media(max-width:700px){main{padding:14px}}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => 'kompBoard',
    'navSub'    => 'Nouvelle session de formation',
    'navActive' => 'dashboard',
    'isAdmin'   => true,
    'canCreate' => true,
]) ?>
<main>
<h1>Nouvelle session de formation</h1>
<p class="sub">Quatre étapes : le titre, le volume de formation, les apprenants, puis les formateurs.</p>

<ol class="steps">
    <?php foreach ([1 => 'Titre RNCP', 2 => 'Volume de formation', 3 => 'Apprenants', 4 => 'Formateurs'] as $n => $titre): ?>
        <li class="<?= $etape > $n ? 'done' : ($etape === $n ? 'cur' : '') ?>"><b>Étape <?= $n ?></b><?= e($titre) ?><?= $etape > $n ? ' ✓' : '' ?></li>
    <?php endforeach; ?>
</ol>

<?php if (($error ?? '') !== ''): ?><p class="err"><?= e($error) ?></p><?php endif; ?>

<?php if ($etape === 1): ?>
<section class="panel">
    <h2>Choisir la formation</h2>
    <p class="hint">Seuls les titres validés dans kompBuffer apparaissent ici : compétences prêtes et volume validé.</p>
    <form method="post" action="<?= url('/admin/session/nouvelle?etape=1') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="etape" value="1">
        <label class="f">Source
            <select id="kb-source-filter">
                <option value="">Toutes les sources</option>
                <option value="rncp">RNCP</option>
                <option value="education_nationale">Éducation nationale</option>
            </select>
        </label>
        <label class="f">Titre RNCP
            <select id="kb-code-rncp" name="code_rncp" required>
                <option value="">— choisir —</option>
                <?php foreach ($certifications as $cert): ?>
                    <?php
                    $src = (string) ($cert['source'] ?? 'rncp');
                    $estProg = $src === 'education_nationale';
                    $niveauCode = strtoupper((string) ($cert['niveau_code'] ?? ''));
                    $niveauxCollege = ['6E' => '6ème', '5E' => '5ème', '4E' => '4ème', '3E' => '3ème'];
                    $niveauCollege = $niveauxCollege[$niveauCode] ?? $niveauCode;
                    $discipline = trim(explode(' - ', (string) $cert['intitule'])[0]);
                    if (strcasecmp($discipline, 'Technologie') === 0) {
                        $discipline = 'Technologies';
                    }
                    $nomSessionPropose = $estProg
                        ? trim('Collège - ' . $niveauCollege . ($discipline !== '' ? ' - ' . $discipline : ''))
                        : 'RNCP - ' . mb_substr((string) $cert['intitule'], 0, 80);
                    ?>
                    <option value="<?= e((string) $cert['numero_fiche']) ?>" data-source="<?= e($src) ?>" data-session-name="<?= e($nomSessionPropose) ?>" <?= (string) ($wizard['code_rncp'] ?? '') === (string) $cert['numero_fiche'] ? 'selected' : '' ?>><?= e((string) $cert['numero_fiche']) ?> · <?= e(mb_substr((string) $cert['intitule'], 0, 90)) ?> — <?php if ($estProg): ?><?= (int) ($cert['blocs'] ?? 0) ?> thèmes, <?= (int) $cert['competences'] ?> compétences, <?= (int) $cert['criteres'] ?> critères, <?= (int) $cert['savoir_faire'] ?> SF, <?= (int) $cert['savoirs'] ?> savoirs<?php else: ?><?= (int) $cert['competences'] ?> compétences, <?= (int) $cert['criteres'] ?> critères, <?= (int) $cert['savoir_faire'] ?> SF, <?= (int) $cert['savoirs'] ?> savoirs<?php endif; ?><?php if (!empty($cert['volume_valide']) && $cert['volume_heures'] !== null): ?> · volume validé <?= (int) round((float) $cert['volume_heures']) ?> h<?php endif; ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="actions">
            <label class="f" style="margin:0">Début <input type="date" name="start_date" value="<?= e((string) ($wizard['start_date'] ?? '')) ?>"></label>
            <label class="f" style="margin:0">Fin <input type="date" name="end_date" value="<?= e((string) ($wizard['end_date'] ?? '')) ?>"></label>
        </div>
        <label class="f">Dossier
            <select name="folder_id">
                <option value="0">Sans dossier</option>
                <?php foreach ($folders as $folder): ?>
                    <option value="<?= (int) $folder['id'] ?>" <?= (int) ($wizard['folder_id'] ?? 0) === (int) $folder['id'] ? 'selected' : '' ?>><?= e((string) $folder['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="f">Nom de la session
            <input id="kb-session-label" type="text" name="session_label" placeholder="Nom proposé automatiquement" required value="<?= e((string) ($wizard['label'] ?? '')) ?>" autocomplete="off">
        </label>
        <div class="actions"><button class="btn" type="submit">Continuer</button></div>
    </form>
</section>

<?php elseif ($etape === 2): ?>
<section class="panel">
    <h2>Évaluer le temps de formation</h2>
    <p class="hint">Le volume total est proposé à 600 h ; s'il a été validé dans kompBuffer, il est repris automatiquement. Il peut être abaissé, par exemple à 450 h : chaque compétence est alors recalculée au prorata de son poids.</p>
    <form method="post" action="<?= url('/admin/session/nouvelle?etape=2') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="etape" value="2">
        <label class="f">Volume de la session (heures)
            <input type="number" step="0.5" min="0" max="9999" name="volume" placeholder="600" value="<?= isset($wizard['volume']) && $wizard['volume'] !== null ? e((string) (float) $wizard['volume']) : '' ?>">
        </label>
        <div class="actions"><button class="btn" type="submit">Continuer</button><a class="btn ghost" href="<?= url('/admin/session/nouvelle?etape=1') ?>">Retour</a></div>
    </form>
</section>
<section class="panel">
    <h2>Répartition prévisionnelle</h2>
    <p class="hint">Poids = nombre de critères, de savoir-faire et de savoirs. Les heures suivent le volume saisi ; sans volume, la simulation est faite sur 600 h.</p>
    <?php
    $base = isset($wizard['volume']) && $wizard['volume'] !== null ? (float) $wizard['volume'] : 600.0;
    ?>
    <table>
        <thead><tr><th>Compétence</th><th>Critères</th><th>SF</th><th>Savoirs</th><th>Poids</th><th>Part</th><th>Heures</th><th>Étiquettes</th></tr></thead>
        <tbody>
        <?php foreach ($plan as $item): ?>
            <tr>
                <td><b><?= e((string) $item['code']) ?></b> <?= e(mb_substr((string) $item['label'], 0, 90)) ?></td>
                <td><?= (int) $item['criteria'] ?></td>
                <td><?= (int) $item['sf'] ?></td>
                <td><?= (int) $item['savoirs'] ?></td>
                <td><?= (int) $item['weight'] ?></td>
                <td><?= e(number_format((float) $item['part'] * 100, 1, ',', ' ')) ?> %</td>
                <td><b><?= e(number_format($base * (float) $item['part'], 1, ',', ' ')) ?> h</b></td>
                <td><?php foreach ((array) $item['labels'] as $lab): ?><span class="tag"><?= e($lab) ?></span><?php endforeach; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php elseif ($etape === 3): ?>
<section class="panel">
    <h2>Charger les apprenants</h2>
    <p class="hint">Facultatif. Un apprenant par ligne, au format Prénom Nom. Ils peuvent aussi être ajoutés plus tard depuis l’onglet Étudiants.</p>
    <form method="post" action="<?= url('/admin/session/nouvelle?etape=3') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="etape" value="3">
        <label class="f">Liste des apprenants
            <textarea name="learners" placeholder="Camille Perrin&#10;Yanis Bouchard&#10;Sofia Nguyen"><?= e((string) ($wizard['learners'] ?? '')) ?></textarea>
        </label>
        <div class="actions"><button class="btn" type="submit">Continuer</button><a class="btn ghost" href="<?= url('/admin/session/nouvelle?etape=2') ?>">Retour</a></div>
    </form>
</section>

<?php else: ?>
<section class="panel">
    <h2>Affecter les formateurs</h2>
    <p class="hint">Chaque compétence reçoit un formateur. Les formateurs marqués « proposé » portent déjà l’étiquette générique de la compétence ; l’affectation enregistre ce rattachement pour les prochaines sessions.</p>
    <form method="post" action="<?= url('/admin/session/nouvelle?etape=4') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="etape" value="4">
        <table>
            <thead><tr><th>Compétence</th><th>Étiquette</th><th>Formateur</th><th>Rôle</th></tr></thead>
            <tbody>
            <?php foreach ($plan as $item): ?>
                <?php
                $numero = (int) $item['numero'];
                $selected = (int) ($wizard['trainers'][$numero]['user_id'] ?? 0);
                $etiquettes = array_map('mb_strtolower', (array) $item['labels']);
                ?>
                <tr>
                    <td><b><?= e((string) $item['code']) ?></b> <?= e(mb_substr((string) $item['label'], 0, 70)) ?></td>
                    <td><?php foreach ((array) $item['labels'] as $lab): ?><span class="tag"><?= e($lab) ?></span><?php endforeach; ?></td>
                    <td>
                        <select name="trainer[<?= $numero ?>]">
                            <option value="0">Non affecté</option>
                            <?php foreach ($trainers as $t): ?>
                                <?php
                                $match = false;
                                foreach ((array) $t['labels'] as $tl) {
                                    if (in_array(mb_strtolower((string) $tl), $etiquettes, true)) {
                                        $match = true;
                                    }
                                }
                                ?>
                                <option value="<?= (int) $t['id'] ?>" <?= $selected === (int) $t['id'] ? 'selected' : '' ?>><?= e(trim((string) $t['first_name'] . ' ' . (string) $t['last_name'])) ?><?= $match ? ' · proposé' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select name="role[<?= $numero ?>]">
                            <option value="intervenant" <?= (string) ($wizard['trainers'][$numero]['role'] ?? '') === 'intervenant' ? 'selected' : '' ?>>Intervenant</option>
                            <option value="responsable" <?= (string) ($wizard['trainers'][$numero]['role'] ?? '') === 'responsable' ? 'selected' : '' ?>>Responsable</option>
                        </select>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="actions" style="margin-top:12px">
            <button class="btn" type="submit">Créer la session</button>
            <a class="btn ghost" href="<?= url('/admin/session/nouvelle?etape=3') ?>">Retour</a>
        </div>
    </form>
</section>
<?php endif; ?>
</main>
<footer style="text-align:center;color:#9CA3AF;font-size:11px">kompBoard <?= e($kbVersion) ?></footer>
<script>
(function () {
    var source = document.getElementById('kb-source-filter');
    var titre = document.getElementById('kb-code-rncp');
    var nom = document.getElementById('kb-session-label');
    if (!source || !titre) { return; }
    var derniereProposition = '';
    function optionChoisie() {
        return titre.selectedOptions && titre.selectedOptions[0] ? titre.selectedOptions[0] : null;
    }
    function proposerNom(forcer) {
        var option = optionChoisie();
        if (!nom || !option || !option.value) { return; }
        var proposition = option.getAttribute('data-session-name') || '';
        if (forcer || nom.value.trim() === '' || nom.value === derniereProposition) {
            nom.value = proposition;
        }
        derniereProposition = proposition;
    }
    function filtrer() {
        var choix = source.value;
        for (var i = 0; i < titre.options.length; i++) {
            var option = titre.options[i];
            if (!option.value) { continue; }
            var ok = !choix || option.getAttribute('data-source') === choix;
            option.hidden = !ok;
            option.disabled = !ok;
        }
        if (optionChoisie() && optionChoisie().disabled) {
            titre.value = '';
        }
        proposerNom(false);
    }
    source.addEventListener('change', filtrer);
    titre.addEventListener('change', function () { proposerNom(false); });
    proposerNom(nom && nom.value.trim() === '');
    filtrer();
})();
</script>
</body>
</html>
