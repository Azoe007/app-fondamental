<?php
/**
 * Fiche d'un utilisateur (U-01) : infos, rôle, activation, emprunts, livres (si auteur), historique du compte.
 *
 * @var array $utilisateur
 * @var array $emprunts    10 derniers emprunts (EmpruntModel::filtrer, avec 'statut' calculé)
 * @var int   $nbEmprunts  total des emprunts
 * @var int   $nbEnCours   emprunts non rendus (retards compris)
 * @var array $livres      10 derniers livres (auteur / admin)
 * @var int   $nbLivres
 * @var array $historique  Journal::pour('utilisateur', id)
 * @var bool  $estSoiMeme
 */

use app\models\UtilisateurAdminModel;

$id = (int) $utilisateur['id'];
$actif = (int) $utilisateur['actif'] === 1;
?>
<p><a href="/admin/utilisateurs" class="lien-retour">‹ <?= e(t('admin.utilisateurs.retour')) ?></a></p>

<div class="disposition-detail">
    <div class="detail-cote">
    <dl class="fiche-infos">
        <dt><?= e(t('admin.utilisateurs.col_email')) ?></dt>
        <dd>
            <?= e($utilisateur['email']) ?>
            <?php if ($utilisateur['email_verifie_le'] === null): ?>
                <span class="badge badge-attention"><?= e(t('admin.utilisateurs.email_non_verifie')) ?></span>
            <?php endif; ?>
        </dd>
        <dt><?= e(t('admin.utilisateurs.col_role')) ?></dt>
        <dd><?= e(t('commun.role.' . $utilisateur['role'])) ?></dd>
        <dt><?= e(t('admin.utilisateurs.col_etat')) ?></dt>
        <dd>
            <?php if ($actif): ?>
                <span class="badge badge-succes"><?= e(t('admin.utilisateurs.actif')) ?></span>
            <?php else: ?>
                <span class="badge badge-attention"><?= e(t('admin.utilisateurs.desactive')) ?></span>
            <?php endif; ?>
        </dd>
        <dt><?= e(t('admin.utilisateurs.inscrit_le')) ?></dt>
        <dd><?= e(date_courte($utilisateur['cree_le'])) ?></dd>
    </dl>

    <section aria-labelledby="titre-gestion">
        <h2 id="titre-gestion"><?= e(t('admin.utilisateurs.gestion')) ?></h2>

        <?php if ($estSoiMeme): ?>
            <p class="aide"><?= e(t('admin.utilisateurs.soi_meme')) ?></p>
        <?php else: ?>
            <form method="post" action="/admin/utilisateurs/<?= $id ?>/role" class="formulaire-ligne form-anti-double">
                <?= csrf_field() ?>
                <label for="role"><?= e(t('admin.utilisateurs.changer_role')) ?></label>
                <select id="role" name="role">
                    <?php foreach (UtilisateurAdminModel::ROLES as $role): ?>
                        <option value="<?= $role ?>"<?= $utilisateur['role'] === $role ? ' selected' : '' ?>><?= e(t('commun.role.' . $role)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="bouton"><?= e(t('admin.utilisateurs.enregistrer_role')) ?></button>
            </form>

            <form method="post" action="/admin/utilisateurs/<?= $id ?>/actif" class="form-anti-double">
                <?= csrf_field() ?>
                <?php if ($actif): ?>
                    <p class="aide"><?= e(t('admin.utilisateurs.aide_desactiver')) ?></p>
                    <button type="submit" class="bouton bouton-danger"><?= e(t('admin.utilisateurs.desactiver')) ?></button>
                <?php else: ?>
                    <button type="submit" class="bouton"><?= e(t('admin.utilisateurs.reactiver')) ?></button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </section>
    </div>

    <div class="detail-principal">
    <section aria-labelledby="titre-emprunts">
        <h2 id="titre-emprunts"><?= e(t('admin.utilisateurs.emprunts', ['n' => $nbEmprunts])) ?></h2>
        <?php if ($emprunts === []): ?>
            <?php Flight::render('partials/etat_vide', ['titre' => t('admin.utilisateurs.aucun_emprunt'), 'texte' => '']); ?>
        <?php else: ?>
            <p><?= e(t('admin.utilisateurs.emprunts_en_cours', ['n' => $nbEnCours])) ?></p>
            <table class="tableau tableau-cartes">
                <caption class="visuellement-cache"><?= e(t('admin.utilisateurs.emprunts_legende')) ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?= e(t('livres.col.titre')) ?></th>
                        <th scope="col"><?= e(t('admin.emprunt.emprunte_le')) ?></th>
                        <th scope="col"><?= e(t('admin.emprunt.retour_prevu_le')) ?></th>
                        <th scope="col"><?= e(t('admin.emprunt.rendu_le')) ?></th>
                        <th scope="col"><?= e(t('admin.emprunt.statut')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprunts as $emprunt): ?>
                        <tr>
                            <td data-label="<?= e(t('livres.col.titre')) ?>"><a href="/livres/<?= (int) $emprunt['livre_id'] ?>"><?= e($emprunt['livre_titre']) ?></a></td>
                            <td data-label="<?= e(t('admin.emprunt.emprunte_le')) ?>"><?= e(date_courte($emprunt['emprunte_le'])) ?></td>
                            <td data-label="<?= e(t('admin.emprunt.retour_prevu_le')) ?>"><?= e(date_courte($emprunt['retour_prevu_le'])) ?></td>
                            <td data-label="<?= e(t('admin.emprunt.rendu_le')) ?>"><?= e(date_courte($emprunt['rendu_le'])) ?></td>
                            <td data-label="<?= e(t('admin.emprunt.statut')) ?>">
                                <span class="badge <?= $emprunt['statut'] === 'en_retard' ? 'badge-attention' : ($emprunt['statut'] === 'rendu' ? 'badge-neutre' : 'badge-succes') ?>">
                                    <?= e(t('admin.emprunt.statut_' . $emprunt['statut'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($nbEmprunts > count($emprunts)): ?>
                <p><a href="/admin/emprunts?<?= e(http_build_query(['q' => $utilisateur['email']])) ?>"><?= e(t('admin.utilisateurs.tous_ses_emprunts')) ?></a></p>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <?php if ($utilisateur['role'] !== 'lecteur'): ?>
        <section aria-labelledby="titre-livres">
            <h2 id="titre-livres"><?= e(t('admin.utilisateurs.livres', ['n' => $nbLivres])) ?></h2>
            <?php if ($livres === []): ?>
                <?php Flight::render('partials/etat_vide', ['titre' => t('admin.utilisateurs.aucun_livre'), 'texte' => '']); ?>
            <?php else: ?>
                <ul>
                    <?php foreach ($livres as $livre): ?>
                        <li>
                            <a href="/livres/<?= (int) $livre['id'] ?>"><?= e($livre['titre']) ?></a>
                            <?php if ($livre['statut'] === 'brouillon'): ?>
                                <span class="badge badge-brouillon"><?= e(t('livres.statut.brouillon')) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($nbLivres > count($livres)): ?>
                    <p><a href="/livres?auteur=<?= $id ?>"><?= e(t('admin.utilisateurs.tous_ses_livres')) ?></a></p>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section aria-labelledby="titre-historique">
        <h2 id="titre-historique"><?= e(t('admin.utilisateurs.historique')) ?></h2>
        <?php if ($historique === []): ?>
            <?php Flight::render('partials/etat_vide', ['titre' => t('livres.fiche.historique_vide'), 'texte' => '']); ?>
        <?php else: ?>
            <ol class="historique-liste">
                <?php foreach ($historique as $ligne): ?>
                    <li>
                        <time datetime="<?= e(str_replace(' ', 'T', $ligne['cree_le']) . 'Z') ?>"><?= e(date_courte($ligne['cree_le'], true)) ?></time>
                        <?php
                        // Libellé propre à la fiche (avec détails) s'il existe, sinon celui du journal : jamais de clé brute
                        $cleAction = in_array($ligne['action'], ['changer_role', 'desactiver', 'reactiver'], true)
                            ? 'admin.action.' . $ligne['action']
                            : 'admin.journal.action.' . $ligne['action'];
                        ?>
                        — <?= e(t($cleAction, [
                            'avant' => isset($ligne['details']['avant']) ? t('commun.role.' . $ligne['details']['avant']) : '',
                            'apres' => isset($ligne['details']['apres']) ? t('commun.role.' . $ligne['details']['apres']) : '',
                        ])) ?>
                        <?php if ($ligne['utilisateur'] !== null): ?>
                            <?= e(t('livres.fiche.par', ['nom' => $ligne['utilisateur']])) ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
    </div>
</div>
