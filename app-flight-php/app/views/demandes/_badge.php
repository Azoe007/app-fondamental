<?php
/**
 * Badge d'état d'une demande, du point de vue de celui qui regarde (texte + couleur, jamais la couleur seule).
 *   bibliothèque : Nouvelle · À préparer · Au comptoir · Remise au lecteur · Annulée
 *   lecteur      : En préparation · À retirer au comptoir · Retirée · Annulée
 *
 * @var array  $demande au moins statut et vue_le
 * @var string $vue     'admin' ou 'lecteur'
 */

use app\models\DemandeModel;

if ($vue === 'admin') {
    $etat = DemandeModel::etatAdmin($demande);
    $libelle = t('demandes.statut_admin.' . $etat);
} else {
    $etat = $demande['statut'];
    $libelle = t('demandes.statut_lecteur.' . $etat);
}
$classes = [
    'nouvelle' => 'badge-nouvelle',
    'a_preparer' => 'badge-neutre',
    'envoyee' => 'badge-neutre',
    'comptoir' => 'badge-attention',
    'prete' => 'badge-attention',
    'retiree' => 'badge-succes',
    'annulee' => 'badge-brouillon',
];
?>
<span class="badge badge-demande badge-demande-<?= e($etat) ?> <?= $classes[$etat] ?? 'badge-neutre' ?>"><?= e($libelle) ?></span>
