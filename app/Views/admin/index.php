<?php $kbVersion = $version ?? trim((string) @file_get_contents(BASE_PATH . '/version.txt')); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Administration · kompBoard</title>
<style>
<?= \App\Core\View::partial('_navcss') ?>
.tabs{display:flex;gap:4px;border-bottom:1px solid var(--bord);margin:0 0 18px;overflow:auto}
.tabs a{padding:9px 14px;text-decoration:none;color:#4B5563;font-size:14px;border-bottom:2px solid transparent;white-space:nowrap}
.tabs a.on{color:var(--violet);border-bottom-color:var(--violet);font-weight:600}
.tabs a.tab-buffer{display:inline-flex;align-items:center;gap:7px}
.tabs a.tab-buffer .dot{width:9px;height:9px;border-radius:50%;background:#14304a;box-shadow:0 0 0 2px #cfe0f0}
.tabs a.tab-buffer.on{color:#14304a;border-bottom-color:#14304a}
.panel{background:#fff;border:1px solid var(--bord);border-radius:12px;padding:16px;margin:0 0 16px}
.panel h2{margin:0 0 4px;font-size:16px;color:var(--marine)}
.panel p.sub2{margin:0 0 14px;font-size:13px;color:#6B7280}
table.t{width:100%;border-collapse:collapse;font-size:13px}
table.t th{text-align:left;background:#F9FAFB;color:#4B5563;font-size:11px;text-transform:uppercase;letter-spacing:.03em;padding:8px;border-bottom:1px solid var(--bord)}
table.t td{padding:8px;border-bottom:1px solid #F3F4F6;vertical-align:middle}
table.t tr:last-child td{border-bottom:0}
input[type=text],input[type=email],input[type=password],select{height:34px;border:1px solid var(--bord);border-radius:8px;padding:0 10px;font-size:13px;background:#fff;max-width:100%}
input:focus,select:focus{outline:none;border-color:var(--violet)}
.btn{height:34px;border:0;border-radius:8px;padding:0 14px;font-size:13px;font-weight:600;cursor:pointer;background:var(--violet);color:#fff}
.btn.ghost{background:#F3F4F6;color:#374151}
.btn.danger{background:#FDECEA;color:#B3261E}
.inline{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.formrow{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 12px}
.grp{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:#6B7280;margin:18px 0 8px}
.bcards{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px}
.bcard{border:1px solid var(--bord);border-radius:10px;padding:12px}
.bcard h4{margin:0 0 4px;font-size:14px;color:var(--marine);line-height:1.3}
.bcard .m{font-size:12px;color:#6B7280;margin:0 0 8px}
.bcard .m b{color:#374151}
.tag{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;background:#EEF2FF;color:#3730A3}
.tag.on{background:#E7F6EC;color:#1E8E3E}
.tag.off{background:#FDECEA;color:#B3261E}
.flash{border-radius:10px;padding:10px 12px;font-size:13px;margin:0 0 14px}
.flash.success{background:#E7F6EC;color:#1E6B33}
.flash.error{background:#FDECEA;color:#B3261E}
.mini summary{cursor:pointer;font-size:12px;color:#4904FD}
.chkline{display:block;font-size:12px;padding:1px 0}
.ms{position:relative;min-width:240px}
.ms>summary{list-style:none;display:flex;gap:4px;flex-wrap:wrap;align-items:center;border:1px solid #D1D5DB;border-radius:8px;padding:5px 8px;cursor:pointer;background:#fff;min-height:34px}
.ms>summary::-webkit-details-marker{display:none}
.ms__ph{color:#9CA3AF;font-size:12px}
.ms__caret{margin-left:auto;color:#6B7280;font-size:11px}
.ms__menu{position:absolute;z-index:20;left:0;right:0;top:calc(100% + 4px);background:#fff;border:1px solid #E5E7EB;border-radius:10px;box-shadow:0 10px 26px rgba(15,23,42,.14);padding:8px;max-height:220px;overflow:auto}
.ms__opt{display:flex;gap:6px;align-items:center;padding:3px 4px;border-radius:6px;cursor:pointer}
.ms__opt:hover{background:#F3F4F6}
.ms__pill{display:inline-block;color:#fff;border-radius:999px;padding:2px 9px;font-size:11px;line-height:1.5;white-space:nowrap}
.vide{color:#6B7280;padding:10px 0;font-size:13px}
.srcacc{border:1px solid var(--bord);border-radius:10px;background:#fff;margin:0 0 12px;overflow:hidden}
.srcacc>summary{display:flex;align-items:center;gap:10px;padding:11px 14px;cursor:pointer;list-style:none;user-select:none;flex-wrap:wrap}
.srcacc>summary::-webkit-details-marker{display:none}
.srcacc>summary::before{content:'▸';color:#6B7280;font-size:14px;transition:transform .15s;flex:0 0 auto}
.srcacc[open]>summary::before{transform:rotate(90deg)}
.srcacc>summary:focus-visible{outline:2px solid var(--violet);outline-offset:-2px}
.srcacc__name{font-size:14px;font-weight:700;color:var(--marine)}
.srcacc__detail{font-size:12px;color:#6B7280}
.srcacc__count{margin-left:auto;background:#EEF2FF;color:#3730A3;border-radius:999px;padding:2px 9px;font-size:12px;font-weight:600;white-space:nowrap}
.srcacc__body{padding:0 14px 14px}
.srcacc__body>.grp:first-child{margin-top:10px}
</style>
</head>
<body>
<?= \App\Core\View::partial('_nav', [
    'navTitle'  => 'Administration',
    'navSub'    => 'Dossiers, formations et comptes',
    'navActive' => 'admin',
    'isAdmin'   => $isAdmin ?? false,
    'canCreate' => $canCreate ?? true,
]) ?>
<main>
<?php foreach (($flashes ?? []) as $flash): ?>
    <div class="flash <?= e($flash['type'] ?? 'success') ?>"><?= e($flash['message'] ?? '') ?></div>
<?php endforeach; ?>

<nav class="tabs">
    <a class="<?= $tab === 'dossiers' ? 'on' : '' ?>" href="<?= url('/admin/dossiers') ?>">Dossiers</a>
    <a class="<?= $tab === 'tableaux' ? 'on' : '' ?>" href="<?= url('/admin/tableaux') ?>">Formations</a>
    <a class="<?= $tab === 'utilisateurs' ? 'on' : '' ?>" href="<?= url('/admin/utilisateurs') ?>">Utilisateurs</a>
    <a class="<?= $tab === 'maintenance' ? 'on' : '' ?>" href="<?= url('/admin/maintenance') ?>">Maintenance</a>
    <?php if (!empty($isAdmin)): ?><a href="<?= url('/admin/deploiement') ?>">Déploiement</a><?php endif; ?>
    <?php if (!empty($isAdmin)): ?><a class="tab-buffer<?= ($tab ?? '') === 'basetampon' ? ' on' : '' ?>" href="<?= url('/admin/basetampon') ?>"><span class="dot" aria-hidden="true"></span>Base tampon</a><?php endif; ?>
</nav>

<?php if ($tab === 'dossiers'): ?>
<section class="panel">
    <h2>Nouveau dossier</h2>
    <p class="sub2">Un dossier regroupe les formations d'un même domaine.</p>
    <form class="formrow" method="post" action="<?= url('/admin/dossiers') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="folder_create">
        <input type="text" name="name" placeholder="Titres professionnels - Tertiaire" required>
        <button class="btn" type="submit">Créer le dossier</button>
    </form>
</section>
<section class="panel">
    <h2>Dossiers existants</h2>
    <p class="sub2"><?= count($folders) ?> dossier(s)</p>
    <?php if ($folders === []): ?>
        <p class="vide">Aucun dossier.</p>
    <?php else: ?>
    <table class="t">
        <thead><tr><th>Nom</th><th>Formations</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($folders as $folder): ?>
            <tr>
                <td>
                    <form class="inline" method="post" action="<?= url('/admin/dossiers') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="folder_rename">
                        <input type="hidden" name="id" value="<?= (int) $folder['id'] ?>">
                        <input type="text" name="name" value="<?= e($folder['name']) ?>" required>
                        <button class="btn ghost" type="submit">Renommer</button>
                    </form>
                </td>
                <td><?= (int) $folder['boards'] ?></td>
                <td>
                    <form method="post" action="<?= url('/admin/dossiers') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="folder_delete">
                        <input type="hidden" name="id" value="<?= (int) $folder['id'] ?>">
                        <button class="btn danger" type="submit" <?= (int) $folder['boards'] > 0 ? 'disabled title="Dossier non vide"' : '' ?>>Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<?php elseif ($tab === 'tableaux'): ?>
<section class="panel">
    <h2>Nouvelle session de formation</h2>
    <p class="sub2">Seuls les titres validés dans kompBuffer apparaissent ici : compétences prêtes et volume validé. Le tableau est généré depuis leurs compétences, critères, savoir-faire et savoirs. Un même titre peut avoir plusieurs sessions.</p>
    <?php if (($certifications ?? []) === []): ?>
        <p class="vide">Aucune formation validée dans kompBuffer : validez d'abord ses compétences et son volume dans certif-buffer.</p>
    <?php else: ?>
    <form method="post" action="<?= url('/admin/tableaux') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="board_create">
        <p><label>Source<br>
        <select id="kb-source-filter" style="min-width:220px">
            <option value="">Toutes les sources</option>
            <option value="rncp">RNCP</option>
            <option value="education_nationale">Éducation nationale</option>
        </select></label></p>
        <p><label>Titre RNCP<br>
        <select id="kb-code-rncp" name="code_rncp" required style="min-width:420px">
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
                <option value="<?= e($cert['numero_fiche']) ?>" data-source="<?= e($src) ?>" data-session-name="<?= e($nomSessionPropose) ?>"><?= e($cert['numero_fiche']) ?> · <?= e(mb_substr((string) $cert['intitule'], 0, 90)) ?> — <?php if ($estProg): ?><?= (int) ($cert['blocs'] ?? 0) ?> thèmes, <?= (int) $cert['competences'] ?> compétences, <?= (int) $cert['criteres'] ?> critères, <?= (int) $cert['savoir_faire'] ?> SF, <?= (int) $cert['savoirs'] ?> savoirs<?php else: ?><?= (int) $cert['competences'] ?> compétences, <?= (int) $cert['criteres'] ?> critères, <?= (int) $cert['savoir_faire'] ?> SF, <?= (int) $cert['savoirs'] ?> savoirs<?php endif; ?><?php if (!empty($cert['volume_valide']) && $cert['volume_heures'] !== null): ?> · volume validé <?= (int) round((float) $cert['volume_heures']) ?> h<?php endif; ?></option>
            <?php endforeach; ?>
        </select></label></p>
        <div class="formrow">
            <label>Début <input type="date" name="start_date"></label>
            <label>Fin <input type="date" name="end_date"></label>
            <label>Dossier
                <select name="folder_id">
                    <option value="0">Sans dossier</option>
                    <?php foreach ($folders as $folder): ?>
                        <option value="<?= (int) $folder['id'] ?>"><?= e($folder['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <p><label>Nom de la session<br>
            <input id="kb-session-label" type="text" name="session_label" placeholder="Nom proposé automatiquement" required style="width:320px" autocomplete="off"></label></p>
        <p id="kb-force-row"><label><input id="kb-force" type="checkbox" name="force" value="1"> Créer malgré des liens REAC non validés</label></p>
        <button class="btn" type="submit">Créer la session</button>
    </form>
    <script>
    (function () {
        var source = document.getElementById('kb-source-filter');
        var titre = document.getElementById('kb-code-rncp');
        var nom = document.getElementById('kb-session-label');
        var forceRangee = document.getElementById('kb-force-row');
        var forceCase = document.getElementById('kb-force');
        if (!source || !titre) { return; }
        var derniereProposition = '';
        function optionChoisie() {
            return titre.selectedOptions && titre.selectedOptions[0] ? titre.selectedOptions[0] : null;
        }
        function proposerNom(forcer) {
            var option = optionChoisie();
            if (!nom || !option) { return; }
            var proposition = option.getAttribute('data-session-name') || '';
            if (forcer || nom.value.trim() === '' || nom.value === derniereProposition) {
                nom.value = proposition;
            }
            derniereProposition = proposition;
        }
        function majForce() {
            var option = optionChoisie();
            var estProgramme = !!option && option.getAttribute('data-source') === 'education_nationale';
            if (forceRangee) {
                forceRangee.hidden = estProgramme;
                forceRangee.style.display = estProgramme ? 'none' : '';
            }
            if (forceCase) {
                forceCase.disabled = estProgramme;
                if (estProgramme) { forceCase.checked = false; }
            }
        }
        function filtrer() {
            var choix = source.value;
            var premier = null;
            for (var i = 0; i < titre.options.length; i++) {
                var option = titre.options[i];
                var ok = !choix || option.getAttribute('data-source') === choix;
                option.hidden = !ok;
                option.disabled = !ok;
                if (ok && !premier) { premier = option; }
            }
            if (optionChoisie() && optionChoisie().disabled && premier) {
                titre.value = premier.value;
            }
            proposerNom(false);
            majForce();
        }
        source.addEventListener('change', filtrer);
        titre.addEventListener('change', function () { proposerNom(false); majForce(); });
        proposerNom(true);
        filtrer();
        majForce();
    })();
    </script>
    <?php endif; ?>
</section>
<section class="panel">
    <h2>Formations</h2>
    <p class="sub2"><?= count($boards) ?> formation(s), <?= count($folders) ?> dossier(s) · regroupées par source</p>
    <?php if ($boards === []): ?>
        <p class="vide">Aucune formation.</p>
    <?php else: ?>
    <?php
    // Accordéons par source ; les dossiers restent rappelés à l intérieur de chaque source.
    $sourceFormation = static function (string $source): array {
        $source = strtolower(trim($source));
        if ($source === 'education_nationale') {
            return ['cle' => 'education_nationale', 'libelle' => 'Éducation nationale', 'detail' => 'Programmes scolaires'];
        }
        if ($source === 'rncp') {
            return ['cle' => 'rncp', 'libelle' => 'RNCP', 'detail' => 'Titres professionnels'];
        }
        return ['cle' => 'autre', 'libelle' => 'Sans source', 'detail' => ''];
    };
    $groupesSource = [];
    foreach ($boards as $board) {
        $src = $sourceFormation((string) ($board['source'] ?? 'rncp'));
        $nomDossier = ($board['folder_name'] ?? '') !== '' ? (string) $board['folder_name'] : 'Sans dossier';
        $groupesSource[$src['cle']]['info'] = $src;
        $groupesSource[$src['cle']]['dossiers'][$nomDossier][] = $board;
    }
    $ordreSource = ['rncp' => 0, 'education_nationale' => 1, 'autre' => 2];
    uksort($groupesSource, static fn (string $a, string $b): int => ($ordreSource[$a] ?? 9) <=> ($ordreSource[$b] ?? 9));
    $premierSource = true;
    ?>
    <?php foreach ($groupesSource as $groupe): ?>
        <?php $nbFormations = array_sum(array_map('count', $groupe['dossiers'])); ?>
        <details class="srcacc"<?= $premierSource ? ' open' : '' ?>>
            <summary>
                <span class="srcacc__name"><?= e($groupe['info']['libelle']) ?></span>
                <?php if ($groupe['info']['detail'] !== ''): ?><span class="srcacc__detail"><?= e($groupe['info']['detail']) ?></span><?php endif; ?>
                <span class="srcacc__count"><?= $nbFormations ?> formation<?= $nbFormations > 1 ? 's' : '' ?></span>
            </summary>
            <div class="srcacc__body">
            <?php foreach ($groupe['dossiers'] as $folderName => $items): ?>
                <div class="grp"><?= e($folderName) ?></div>
                <div class="bcards">
                <?php foreach ($items as $board): ?>
            <article class="bcard">
                <h4><?= e($board['title']) ?></h4>
                <p class="m"><b><?= (int) $board['cards'] ?></b> carte(s) · <b><?= (int) $board['done'] ?></b> terminée(s)<?php if (($board['code_rncp'] ?? '') !== ''): ?> · <?= e($board['code_rncp']) ?><?php endif; ?></p>
                <div class="inline" style="margin-bottom:8px">
                    <a class="btn ghost" href="<?= url('/formateur/' . (int) $board['id']) ?>" style="display:inline-grid;place-items:center;text-decoration:none">Ouvrir</a>
                    <form class="inline" method="post" action="<?= url('/admin/tableaux') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="board_move">
                        <input type="hidden" name="id" value="<?= (int) $board['id'] ?>">
                        <select name="folder_id">
                            <option value="0">Sans dossier</option>
                            <?php foreach ($folders as $folder): ?>
                                <option value="<?= (int) $folder['id'] ?>" <?= (int) $board['folder_id'] === (int) $folder['id'] ? 'selected' : '' ?>><?= e($folder['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn ghost" type="submit">Déplacer</button>
                    </form>
                </div>
                <details>
                    <summary style="font-size:12px;color:#6B7280;cursor:pointer">Renommer ou supprimer</summary>
                    <form class="formrow" method="post" action="<?= url('/admin/tableaux') ?>" style="margin-top:8px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="board_update">
                        <input type="hidden" name="id" value="<?= (int) $board['id'] ?>">
                        <input type="text" name="title" value="<?= e($board['title']) ?>" required style="min-width:200px">
                        <select name="folder_id">
                            <option value="0">Sans dossier</option>
                            <?php foreach ($folders as $folder): ?>
                                <option value="<?= (int) $folder['id'] ?>" <?= (int) $board['folder_id'] === (int) $folder['id'] ? 'selected' : '' ?>><?= e($folder['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn ghost" type="submit">Enregistrer</button>
                    </form>
                    <form method="post" action="<?= url('/admin/tableaux') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="board_delete">
                        <input type="hidden" name="id" value="<?= (int) $board['id'] ?>">
                        <button class="btn danger" type="submit">Supprimer la formation</button>
                    </form>
                </details>
            </article>
                <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            </div>
        </details>
        <?php $premierSource = false; ?>
    <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php elseif ($tab === 'maintenance'): ?>
<?= \App\Core\View::partial('admin/maintenance', [
    'backupDir'     => $backupDir ?? '',
    'schemaStatus'  => $schemaStatus ?? ['files' => [], 'missing' => 0],
    'schemaVersion' => $schemaVersion ?? null,
    'schemaCurrent' => $schemaCurrent ?? null,
]) ?>
<?php elseif ($tab === 'basetampon'): ?>
<?= \App\Core\View::partial('admin/buffer', [
    'bufferUrl'        => $bufferUrl ?? '',
    'bufferConfigured' => $bufferConfigured ?? false,
    'etat'             => $etat ?? [],
]) ?>
<?php elseif ($tab === 'utilisateurs'): ?>
<section class="panel">
    <h2>Ajouter un utilisateur</h2>
    <p class="sub2">Créez un compte administrateur ou chargé de formation, puis rattachez-le à ses sessions et à ses étiquettes dans la liste.</p>
    <form class="formrow" method="post" action="<?= url('/admin/utilisateurs') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="user_create">
        <input type="text" name="first_name" placeholder="Prénom" required style="width:130px">
        <input type="text" name="last_name" placeholder="Nom" required style="width:130px">
        <input type="email" name="email" placeholder="prenom.nom@example.org" required style="min-width:220px">
        <select name="role"><option value="professeur">Chargé de formation</option><option value="admin">Administrateur</option></select>
        <input type="password" name="password" placeholder="Mot de passe (6 min.)" required style="width:170px">
        <button class="btn" type="submit">Créer le compte</button>
    </form>
</section>
<section class="panel">
    <h2>Utilisateurs</h2>
    <p class="sub2"><?= count($users) ?> compte(s) · étiquettes et sessions rattachées</p>
    <?php if ($users === []): ?>
        <p class="vide">Aucun compte.</p>
    <?php else: ?>
    <table class="t">
        <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>État</th><th>Dernière connexion</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= $u['role'] === 'admin' ? 'Administrateur' : 'Chargé de formation' ?></td>
                <td><span class="tag <?= (int) $u['active'] === 1 ? 'on' : 'off' ?>"><?= (int) $u['active'] === 1 ? 'actif' : 'inactif' ?></span></td>
                <td><?= e((string) ($u['last_login_at'] ?? '—')) ?></td>
                <td>
                    <form method="post" action="<?= url('/admin/utilisateurs') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="user_toggle">
                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <button class="btn ghost" type="submit" <?= (int) $u['id'] === (int) ($currentUser ?? 0) ? 'disabled' : '' ?>><?= (int) $u['active'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Étiquettes et sessions</h2>
    <p class="sub2">Une étiquette générique sert à proposer le formateur sur les compétences qui la portent. Sélectionnez-en plusieurs avec Ctrl ou Maj. Un chargé de formation peut suivre plusieurs sessions.</p>
    <?php if ($users === []): ?>
        <p class="vide">Aucun compte.</p>
    <?php else: ?>
    <table class="t">
        <thead><tr><th>Chargé de formation</th><th>Étiquettes génériques</th><th>Sessions rattachées</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td style="white-space:nowrap"><?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))) ?></td>
                <td>
                    <?php $mySessions = $trainerSessions[(int) $u['id']] ?? []; ?>
                    <?php if ($mySessions === []): ?>
                        <span class="muted" style="font-size:12px">Rattachez d’abord une session : les étiquettes en découlent.</span>
                    <?php else: ?>
                    <?php
                    $mineLabels = $trainerLabels[(int) $u['id']] ?? [];
                    $offered = [];
                    foreach ($mySessions as $sessionId) {
                        foreach (($boardLabels[$sessionId] ?? []) as $n => $c) {
                            $offered[$n] = $c;
                        }
                    }
                    foreach ($mineLabels as $n) {
                        if (!isset($offered[$n])) {
                            $offered[$n] = '#64748b';
                        }
                    }
                    ksort($offered);
                    ?>
                    <form method="post" action="<?= url('/admin/utilisateurs') ?>" style="margin:0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="user_labels">
                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <details class="ms">
                            <summary>
                                <?php if ($mineLabels === []): ?>
                                    <span class="ms__ph">Sélectionner des étiquettes</span>
                                <?php else: ?>
                                    <?php foreach ($mineLabels as $n): ?>
                                        <span class="ms__pill" style="background:<?= e($offered[$n] ?? '#64748b') ?>"><?= e($n) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <span class="ms__caret">▾</span>
                            </summary>
                            <div class="ms__menu">
                                <?php foreach ($offered as $n => $c): ?>
                                    <label class="ms__opt">
                                        <input type="checkbox" name="labels[]" value="<?= e($n) ?>" <?= in_array($n, $mineLabels, true) ? 'checked' : '' ?>>
                                        <span class="ms__pill" style="background:<?= e($c) ?>"><?= e($n) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <button class="btn ghost" type="submit" style="margin-top:6px;padding:6px 10px;font-size:12px">Enregistrer</button>
                        </details>
                    </form>
                    <p class="muted" style="font-size:11px;margin:4px 0 0">Étiquettes des compétences de ses sessions.</p>
                    <?php endif; ?>                        <button class="btn ghost" type="submit">Enregistrer</button>
                    </form>
                </td>
                <td>
                    <?php $mine = $trainerSessions[(int) $u['id']] ?? []; ?>
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <?php foreach ($allBoards as $b): ?>
                        <?php $on = in_array((int) $b['id'], $mine, true); ?>
                        <form method="post" action="<?= url('/admin/utilisateurs') ?>" style="margin:0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="user_session_toggle">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="board" value="<?= (int) $b['id'] ?>">
                            <input type="hidden" name="mode" value="<?= $on ? 'remove' : 'add' ?>">
                            <button class="btn ghost" type="submit" style="font-size:12px;padding:6px 10px;<?= $on ? 'background:#E7F6EC;color:#1E8E3E;border-color:#BFE3C9' : '' ?>">
                                <?= $on ? '✓ ' : '+ ' ?><?= e(mb_strimwidth((string) $b['title'], 0, 30, '…')) ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                    <?php if ($allBoards === []): ?><span class="muted" style="font-size:12px">Aucune session.</span><?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Nouvelle étiquette</h2>
    <p class="sub2">Si aucune étiquette existante ne correspond, créez-la ici : elle sera ensuite proposée pour tous les formateurs et rattachable aux compétences.</p>
    <form method="post" action="<?= url('/admin/utilisateurs') ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="label_create">
        <input type="text" name="name" placeholder="Nom de l’étiquette" required style="min-width:220px">
        <select name="family">
            <option value="domaine">Domaine</option>
            <option value="transverse">Transverse</option>
            <option value="vigilance">Vigilance</option>
            <option value="langue">Langue</option>
            <option value="bloc">Bloc</option>
        </select>
        <input type="color" name="color" value="#64748b" style="width:44px;height:34px;border:0;background:none">
        <button class="btn" type="submit">Créer l’étiquette</button>
    </form>
</section>

<?php else: ?>
<section class="panel">
    <h2>Maintenance</h2>
    <p class="sub2">Version installée : <?= e($kbVersion !== '' ? $kbVersion : 'inconnue') ?></p>
    <div class="inline">
        <a class="btn" href="<?= url('/admin/deploiement') ?>" style="display:inline-grid;place-items:center;text-decoration:none">Déploiement</a>
        <a class="btn ghost" href="<?= url('/public/install.php') ?>" style="display:inline-grid;place-items:center;text-decoration:none">Installateur du schéma</a>
        <a class="btn ghost" href="<?= url('/admin/backup') ?>" style="display:inline-grid;place-items:center;text-decoration:none">Télécharger une sauvegarde</a>
    </div>
    <?php if (($schemaStatus['files'] ?? []) !== []): ?>
        <div class="grp">Schéma</div>
        <table class="t">
            <thead><tr><th>Fichier</th><th>Objets</th><th>État</th></tr></thead>
            <tbody>
            <?php foreach ($schemaStatus['files'] as $file): ?>
                <tr>
                    <td><?= e((string) ($file['file'] ?? '')) ?></td>
                    <td><?= (int) ($file['objects'] ?? 0) ?></td>
                    <td><span class="tag <?= ($file['missing'] ?? []) === [] ? 'on' : 'off' ?>"><?= ($file['missing'] ?? []) === [] ? 'à jour' : 'manquant' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php endif; ?>
</main>
<footer>kompBoard <?= e($kbVersion !== '' ? $kbVersion : 'version inconnue') ?></footer>
</body>
</html>
