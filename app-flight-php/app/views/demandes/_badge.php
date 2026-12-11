<?php
/**
 * Badge de statut d'une demande (texte + couleur, jamais la couleur seule).
 *
 * @var string $statut
 */
$classes = [
    'envoyee' => 'badge-neutre',
    'prete' => 'badge-attention',
    'retiree' => 'badge-succes',
    'annulee' => 'badge-brouillon',
    'panier' => 'badge-neutre',
];
?>
<span class="badge badge-demande badge-demande-<?= e($statut) ?> <?= $classes[$statut] ?? 'badge-neutre' ?>"><?= e(t('demandes.statut.' . $statut)) ?></span>
