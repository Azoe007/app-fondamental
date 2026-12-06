<?php
/**
 * État vide (I-05) : à afficher à la place d'une liste sans résultat, jamais une page blanche.
 *
 *   Flight::render('partials/etat_vide', [
 *       'titre' => t('livres.aucun_resultat'),            // facultatif
 *       'texte' => t('livres.aucun_resultat_aide'),       // facultatif
 *       'action' => ['libelle' => t('livres.reinitialiser'), 'url' => '/livres'], // facultatif
 *   ]);
 *
 * @var string|null $titre
 * @var string|null $texte
 * @var array|null  $action ['libelle' => …, 'url' => …]
 */
?>
<div class="etat-vide" role="status">
    <p class="etat-vide-titre"><?= e($titre ?? t('commun.etat_vide.titre')) ?></p>
    <p class="etat-vide-texte"><?= e($texte ?? t('commun.etat_vide.texte')) ?></p>
    <?php if (!empty($action)): ?>
        <p><a class="bouton" href="<?= e($action['url']) ?>"><?= e($action['libelle']) ?></a></p>
    <?php endif; ?>
</div>
