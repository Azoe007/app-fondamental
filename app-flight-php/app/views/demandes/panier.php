<?php
/**
 * Ma sélection (panier) : les livres que le lecteur veut emprunter, avant l'envoi de la demande.
 *
 * @var array $lignes       lignes de DemandeModel::lignes()
 * @var int   $enCours      emprunts en cours du lecteur
 * @var int   $reserves     livres mis de côté dans ses demandes envoyées ou prêtes
 * @var int   $max          Policy::MAX_EMPRUNTS
 * @var bool  $emailVerifie
 */

use app\controllers\EmpruntController;

$selection = count(array_filter($lignes, fn (array $l) => $l['livre_supprime_le'] === null));
$engages = $enCours + $reserves + $selection;
?>
<p class="chapeau"><?= e(t('demandes.panier.intro', ['jours' => EmpruntController::DUREE_JOURS])) ?></p>

<ol class="etapes-demande">
    <li class="etape-active" aria-current="step"><?= e(t('demandes.panier.etape1')) ?></li>
    <li><?= e(t('demandes.panier.etape2')) ?></li>
    <li><?= e(t('demandes.panier.etape3')) ?></li>
</ol>

<p class="aide compteur-engages"><?= e(t('demandes.panier.compteur', [
    'engages' => $engages, 'max' => $max, 'en_cours' => $enCours, 'reserves' => $reserves, 'selection' => $selection,
])) ?></p>

<?php if ($lignes === []): ?>
    <?php Flight::render('partials/etat_vide', [
        'titre' => t('demandes.panier.vide'),
        'texte' => t('demandes.panier.vide_aide'),
        'action' => ['libelle' => t('demandes.panier.voir_catalogue'), 'url' => '/livres'],
    ]); ?>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau tableau-cartes">
            <caption class="visuellement-cache"><?= e(t('demandes.panier.titre')) ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= e(t('demandes.col.livre')) ?></th>
                    <th scope="col"><?= e(t('demandes.col.auteur')) ?></th>
                    <th scope="col"><?= e(t('demandes.col.categorie')) ?></th>
                    <th scope="col"><?= e(t('demandes.col.disponibilite')) ?></th>
                    <th scope="col"><?= e(t('demandes.col.action')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                    <?php
                    $auCatalogue = $ligne['livre_statut'] === 'publie' && $ligne['livre_supprime_le'] === null;
                    $disponible = $auCatalogue && (int) $ligne['disponibles'] > 0;
                    ?>
                    <tr>
                        <td data-label="<?= e(t('demandes.col.livre')) ?>">
                            <?php if ($auCatalogue): ?>
                                <a href="/livres/<?= (int) $ligne['livre_id'] ?>" class="titre-livre"><?= e($ligne['titre']) ?></a>
                            <?php else: ?>
                                <span class="titre-livre"><?= e($ligne['titre']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= e(t('demandes.col.auteur')) ?>"><?= e($ligne['auteur_nom']) ?></td>
                        <td data-label="<?= e(t('demandes.col.categorie')) ?>"><?= e($ligne['categorie']) ?></td>
                        <td data-label="<?= e(t('demandes.col.disponibilite')) ?>">
                            <?php if ($disponible): ?>
                                <span class="badge badge-succes"><?= e(t('livres.dispo.oui', ['n' => $ligne['disponibles'], 'total' => $ligne['nb_exemplaires']])) ?></span>
                            <?php elseif (!$auCatalogue): ?>
                                <span class="badge badge-brouillon"><?= e(t('demandes.refus.plus_au_catalogue')) ?></span>
                            <?php else: ?>
                                <span class="badge badge-attention"><?= e(t('demandes.panier.indisponible')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= e(t('demandes.col.action')) ?>">
                            <form method="post" action="/panier/lignes/<?= (int) $ligne['id'] ?>/retirer" class="form-anti-double">
                                <?= csrf_field() ?>
                                <button type="submit" class="bouton bouton-secondaire"><?= e(t('demandes.panier.retirer')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="envoi-demande">
        <?php if (!$emailVerifie): ?>
            <p class="alerte alerte-attention"><?= e(t('demandes.panier.non_verifie')) ?></p>
        <?php else: ?>
            <form method="post" action="/panier/envoyer" class="form-anti-double">
                <?= csrf_field() ?>
                <button type="submit" class="bouton"><?= e(t('demandes.panier.envoyer')) ?></button>
            </form>
            <p class="aide"><?= e(t('demandes.panier.envoyer_aide')) ?></p>
        <?php endif; ?>
    </div>
<?php endif; ?>
