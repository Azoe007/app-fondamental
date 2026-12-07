<?php
/**
 * Résultats du catalogue : tableau trié + pagination (L-01).
 * Inclus dans livres/liste et renvoyé seul par GET /livres/recherche (L-02) : les liens pointent donc
 * toujours vers /livres, quel que soit le chemin de la requête.
 *
 * @var array                   $livres
 * @var \app\services\Paginator $paginator
 * @var array                   $filtres
 * @var string                  $tri
 * @var string                  $ordre
 */

$colonnes = [
    'titre' => t('livres.col.titre'),
    'auteur' => t('livres.col.auteur'),
    'categorie' => t('livres.col.categorie'),
    'annee' => t('livres.col.annee'),
];

// Lien de tri : 1er clic = croissant, 2e clic sur la même colonne = décroissant ; retour en page 1
$lienTri = function (string $colonne) use ($tri, $ordre): string {
    $nouvelOrdre = ($colonne === $tri && $ordre === 'asc') ? 'desc' : 'asc';

    return url_avec([
        'tri' => $colonne === 'titre' && $nouvelOrdre === 'asc' ? null : $colonne,
        'ordre' => $nouvelOrdre === 'asc' ? null : 'desc',
        'page' => null,
    ], '/livres');
};
?>
<?php if ($livres === []): ?>
    <?php Flight::render('partials/etat_vide', [
        'titre' => t('livres.vide.titre'),
        'texte' => $filtres['q'] !== ''
            ? t('livres.vide.texte_recherche', ['q' => $filtres['q']])
            : t('livres.vide.texte'),
        'action' => ['libelle' => t('livres.filtre.reinitialiser'), 'url' => '/livres'],
    ]); ?>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau tableau-cartes">
            <caption class="visuellement-cache"><?= e(t('livres.catalogue.legende')) ?></caption>
            <thead>
                <tr>
                    <?php foreach ($colonnes as $colonne => $libelle): ?>
                        <?php $actif = $colonne === $tri; ?>
                        <th scope="col"<?= $actif ? ' aria-sort="' . ($ordre === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>>
                            <a href="<?= e($lienTri($colonne)) ?>" class="tri<?= $actif ? ' tri-actif' : '' ?>">
                                <?= e($libelle) ?>
                                <span aria-hidden="true"><?= $actif ? ($ordre === 'asc' ? '▲' : '▼') : '↕' ?></span>
                            </a>
                        </th>
                    <?php endforeach; ?>
                    <th scope="col"><?= e(t('livres.col.disponibilite')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($livres as $livre): ?>
                    <tr>
                        <td data-label="<?= e($colonnes['titre']) ?>">
                            <a href="/livres/<?= (int) $livre['id'] ?>"><?= e($livre['titre']) ?></a>
                            <?php if ($livre['statut'] === 'brouillon'): ?>
                                <span class="badge badge-brouillon"><?= e(t('livres.statut.brouillon')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= e($colonnes['auteur']) ?>"><?= e($livre['auteur_nom']) ?></td>
                        <td data-label="<?= e($colonnes['categorie']) ?>"><?= e($livre['categorie']) ?></td>
                        <td data-label="<?= e($colonnes['annee']) ?>"><?= e($livre['annee']) ?></td>
                        <td data-label="<?= e(t('livres.col.disponibilite')) ?>">
                            <?php if ((int) $livre['disponibles'] > 0): ?>
                                <span class="badge badge-succes"><?= e(t('livres.dispo.oui', ['n' => $livre['disponibles'], 'total' => $livre['nb_exemplaires']])) ?></span>
                            <?php else: ?>
                                <span class="badge badge-attention"><?= e(t('livres.dispo.non')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php Flight::render('partials/pagination', ['paginator' => $paginator, 'chemin' => '/livres']); ?>
