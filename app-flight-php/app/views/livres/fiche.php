<?php
/**
 * Fiche d'un livre (D-01). Les boutons suivent Policy ; le serveur revérifie chaque action.
 *
 * @var array       $livre          ligne de LivreModel::trouver()
 * @var array       $historique     lignes de Journal::pour()
 * @var bool        $voitHistorique admin ou auteur du livre
 * @var true|string $peutEmprunter  true, ou la raison du refus
 * @var bool        $dansPanier     déjà dans la sélection du lecteur
 * @var string      $urlRetour      catalogue avec les filtres d'origine
 */

use app\services\Auth;
use app\services\Policy;

$disponibles = (int) $livre['disponibles'];
?>
<p><a href="<?= e($urlRetour) ?>" class="lien-retour">‹ <?= e(t('livres.fiche.retour')) ?></a></p>

<?php if ($livre['supprime_le'] !== null): ?>
    <p class="alerte alerte-attention" role="status">
        <?= e(t('livres.fiche.dans_corbeille', ['date' => date_courte($livre['supprime_le'])])) ?>
        <a href="/admin/corbeille"><?= e(t('commun.menu.corbeille')) ?></a>
    </p>
<?php elseif ($livre['statut'] === 'brouillon'): ?>
    <p class="alerte alerte-info" role="status"><?= e(t('livres.fiche.brouillon')) ?></p>
<?php endif; ?>

<div class="fiche disposition-detail">
    <div class="detail-cote">
        <dl class="fiche-infos">
            <dt><?= e(t('livres.champ.auteur')) ?></dt>
            <dd><a href="/livres?auteur=<?= (int) $livre['auteur_id'] ?>"><?= e($livre['auteur_nom']) ?></a></dd>

            <dt><?= e(t('livres.champ.categorie')) ?></dt>
            <dd><a href="/livres?categorie=<?= (int) $livre['categorie_id'] ?>"><?= e($livre['categorie']) ?></a></dd>

            <?php if ($livre['annee'] !== null): ?>
                <dt><?= e(t('livres.champ.annee')) ?></dt>
                <dd><?= e($livre['annee']) ?></dd>
            <?php endif; ?>

            <?php if ($livre['isbn'] !== null): ?>
                <dt><?= e(t('livres.champ.isbn')) ?></dt>
                <dd><?= e($livre['isbn']) ?></dd>
            <?php endif; ?>

            <dt><?= e(t('livres.col.disponibilite')) ?></dt>
            <dd>
                <?php if ($disponibles > 0): ?>
                    <span class="badge badge-succes"><?= e(t('livres.dispo.oui', ['n' => $disponibles, 'total' => $livre['nb_exemplaires']])) ?></span>
                <?php else: ?>
                    <span class="badge badge-attention"><?= e(t('livres.dispo.non')) ?></span>
                <?php endif; ?>
            </dd>
        </dl>

        <?php if ($livre['supprime_le'] === null): ?>
            <div class="actions">
                <?php if ($dansPanier): ?>
                    <p class="aide"><?= e(t('demandes.panier.dans_selection')) ?> <a href="/panier"><?= e(t('demandes.panier.voir')) ?></a></p>
                <?php elseif ($peutEmprunter === true): ?>
                    <form method="post" action="/panier/ajouter/<?= (int) $livre['id'] ?>" class="form-anti-double">
                        <?= csrf_field() ?>
                        <button type="submit" class="bouton"><?= e(t('demandes.panier.ajouter')) ?></button>
                    </form>
                <?php elseif ($livre['statut'] === 'publie'): ?>
                    <p class="aide">
                        <?= e($peutEmprunter) ?>
                        <?php if (!Auth::check()): ?>
                            <a href="/connexion"><?= e(t('commun.menu.connexion')) ?></a>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>

                <?php if (Policy::peutModifierLivre($livre)): ?>
                    <a href="/livres/<?= (int) $livre['id'] ?>/modifier" class="bouton bouton-secondaire"><?= e(t('livres.fiche.modifier')) ?></a>
                <?php endif; ?>
                <?php if (Policy::peutSupprimerLivre($livre)): ?>
                    <a href="/livres/<?= (int) $livre['id'] ?>/supprimer" class="bouton bouton-danger"><?= e(t('livres.fiche.supprimer')) ?></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="detail-principal">
        <?php if ($livre['resume'] !== null): ?>
            <section class="fiche-resume" aria-labelledby="titre-resume">
                <h2 id="titre-resume"><?= e(t('livres.champ.resume')) ?></h2>
                <p><?= nl2br(e($livre['resume'])) ?></p>
            </section>
        <?php endif; ?>

        <?php if ($voitHistorique): ?>
            <section class="historique" aria-labelledby="titre-historique">
                <h2 id="titre-historique"><?= e(t('livres.fiche.historique')) ?></h2>
                <?php if ($historique === []): ?>
                    <?php Flight::render('partials/etat_vide', ['titre' => t('livres.fiche.historique_vide'), 'texte' => '']); ?>
                <?php else: ?>
                    <ol class="historique-liste">
                        <?php foreach ($historique as $ligne): ?>
                            <li>
                                <time datetime="<?= e(str_replace(' ', 'T', $ligne['cree_le']) . 'Z') ?>"><?= e(date_courte($ligne['cree_le'], true)) ?></time>
                                — <?= e(t('livres.action.' . $ligne['action'])) ?>
                                <?php if ($ligne['utilisateur'] !== null): ?>
                                    <?= e(t('livres.fiche.par', ['nom' => $ligne['utilisateur']])) ?>
                                <?php endif; ?>
                                <?php if (!empty($ligne['details']['champs'])): ?>
                                    <span class="aide">(<?= e(implode(', ', array_map(
                                        fn (string $champ) => t('livres.champ.' . ($champ === 'categorie_id' ? 'categorie' : ($champ === 'auteur_id' ? 'auteur' : $champ))),
                                        $ligne['details']['champs']
                                    ))) ?>)</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</div>
