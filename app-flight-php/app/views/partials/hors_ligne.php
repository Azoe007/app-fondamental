<?php
/**
 * Perte de connexion (niveau 3, partie 2) : bandeau caché, affiché par formulaire.js quand le navigateur
 * est hors ligne ou qu'un envoi n'a pas pu partir. La saisie reste dans le formulaire, « Réessayer » le renvoie.
 */
?>
<div class="alerte alerte-attention hors-ligne" role="alert" hidden data-hors-ligne
     data-texte-retour="<?= e(t('commun.hors_ligne.retour')) ?>">
    <p class="hors-ligne-texte"><strong><?= e(t('commun.hors_ligne.titre')) ?></strong> <span data-hors-ligne-detail><?= e(t('commun.hors_ligne.texte')) ?></span></p>
    <button type="button" class="bouton bouton-secondaire" data-reessayer hidden><?= e(t('commun.hors_ligne.reessayer')) ?></button>
</div>
<p class="alerte alerte-succes saisie-recuperee" role="status" hidden data-saisie-recuperee><?= e(t('commun.hors_ligne.recuperee')) ?></p>
