<?php /** Pont vers kompBuffer : favoris et etat de preparation. */ ?>

<section class="panel">
    <header class="panel__head">
        <h2>Base tampon · kompBuffer</h2>
        <p class="panel__sub">Le référentiel se prépare dans kompBuffer ; le tableau de formation se construit ici. Le bouton ouvre kompBuffer déjà connecté, sans ressaisie de la clé.</p>
    </header>
    <p><strong>Adresse :</strong> <code><?= e($bufferUrl) ?></code></p>
    <?php if (!empty($bufferConfigured)): ?>
        <p><span style="display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;background:#E7F6EC;color:#1E8E3E">clé configurée</span>
            L’entrée automatique est active. La clé n’est jamais affichée dans la page : elle est passée par une redirection serveur.</p>
        <p><a class="btn btn--primary" href="<?= url('/admin/basetampon/entrer') ?>">Ouvrir kompBuffer</a></p>
    <?php else: ?>
        <p style="background:#FDECEA;color:#B3261E;border-radius:10px;padding:10px 12px;font-size:13px">
            Pont inactif : la clé de kompBuffer n’est pas renseignée. Ajoutez dans <code>config/config.php</code> :
        </p>
        <pre style="background:#F9FAFB;border:1px solid #E5E7EB;border-radius:10px;padding:12px;overflow:auto;font-size:12px">'buffer' =&gt; [
    'url'    =&gt; 'https://app.skills4ai.eu/certif-buffer/public',
    'secret' =&gt; 'la même valeur que security.secret_key dans certif-buffer',
],</pre>
        <p class="panel__sub">La valeur attendue est celle du fichier <code>config.php</code> de certif-buffer, rubrique <code>security</code>, clé <code>secret_key</code>.</p>
    <?php endif; ?>
</section>

<section class="panel">
    <header class="panel__head">
        <h2>Formations en favori</h2>
        <p class="panel__sub">Aperçu en lecture seule, tiré de kompBuffer. Deux étapes conditionnent la suite : le chargement de la fiche, puis le dépôt du référentiel (REAC pour un titre professionnel, programme pour le collège).</p>
    </header>
    <?php if (!empty($etat['erreur'])): ?>
        <p style="background:#FDECEA;color:#B3261E;border-radius:10px;padding:10px 12px;font-size:13px"><?= e($etat['erreur']) ?></p>
    <?php elseif (empty($etat['fiches'])): ?>
        <p class="panel__sub">Aucune formation en favori pour l’instant. Dans kompBuffer, ouvrez une certification et ajoutez-la aux favoris : elle apparaîtra ici.</p>
    <?php else: ?>
        <p class="panel__sub"><?= (int) ($etat['total'] ?? count($etat['fiches'])) ?> formation(s) · kompBuffer <?= e((string) ($etat['version'] ?? '')) ?> · relevé le <?= e((string) ($etat['genere_le'] ?? '')) ?></p>
        <div style="overflow:auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Fiche</th>
                    <th>Intitulé</th>
                    <th>1 · Chargement</th>
                    <th>2 · Réac ou référentiel</th>
                    <th>Suite</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($etat['fiches'] as $fiche): ?>
                <tr>
                    <td><code><?= e((string) $fiche['numero']) ?></code></td>
                    <td><?= e((string) $fiche['intitule']) ?><br><span class="panel__sub"><?= e((string) $fiche['niveau']) ?></span></td>
                    <td>
                        <?php if (!empty($fiche['etape1'])): ?>
                            <span style="display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;background:#E7F6EC;color:#1E8E3E">chargée</span>
                        <?php else: ?>
                            <span style="display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;background:#F3F4F6;color:#6B7280">à faire</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($fiche['etape2'])): ?>
                            <span style="display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;background:#E7F6EC;color:#1E8E3E">chargé</span>
                        <?php else: ?>
                            <span style="display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;background:#FDECEA;color:#B3261E">manquant</span>
                        <?php endif; ?>
                        <?php if (!empty($fiche['competences'])): ?>
                            <br><span class="panel__sub"><?= (int) $fiche['competences'] ?> compétence(s)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($fiche['volume_valide']) && isset($fiche['volume_heures'])): ?>
                            <?php if ($fiche['volume_heures'] !== null): ?>
                                <span style="display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;background:#E7F6EC;color:#1E8E3E">volume validé · <?= (int) round((float) $fiche['volume_heures']) ?> h</span>
                            <?php else: ?>
                                <span style="display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;background:#F3F4F6;color:#6B7280">volume validé</span>
                            <?php endif; ?>
                        <?php elseif (isset($fiche['volume_heures']) && $fiche['volume_heures'] !== null): ?>
                            <span style="display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;background:#FEF0D9;color:#9A5B00">volume à valider · <?= (int) round((float) $fiche['volume_heures']) ?> h</span>
                        <?php elseif (!empty($fiche['pret'])): ?>
                            prêt pour le volume
                        <?php elseif (!empty($fiche['etape2']) && (int) ($fiche['liens_a_valider'] ?? 0) > 0): ?>
                            <?= (int) $fiche['liens_a_valider'] ?> lien(s) à valider
                        <?php elseif (empty($fiche['etape2'])): ?>
                            déposer le référentiel
                        <?php else: ?>
                            volume à saisir
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>
