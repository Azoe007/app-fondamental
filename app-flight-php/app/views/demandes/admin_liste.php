<?php
/**
 * Demandes d'emprunt (admin) : files de travail en onglets, recherche, tri par colonne, pagination.
 * Une demande « Nouvelle » (pas encore ouverte) est mise en avant : badge et ligne en gras.
 *
 * @var array                   $demandes
 * @var \app\services\Paginator $paginator
 * @var array                   $filtres   file, q, du, au
 * @var array<string,int>       $compteurs nombre de demandes par onglet
 * @var string                  $tri       clé de DemandeModel::TRIS
 * @var string                  $ordre     asc | desc
 */

use app\models\DemandeModel;

$rechercheActive = $filtres['q'] !== '' || $filtres['du'] !== null || $filtres['au'] !== null;
$onglets = ['a_traiter', 'nouvelles', 'a_preparer', 'comptoir', 'terminees', 'toutes'];
// Action de la bibliothèque selon l'état : poser les livres au comptoir, puis les remettre au lecteur
$actions = ['nouvelle' => 'preparer', 'a_preparer' => 'preparer', 'comptoir' => 'remettre'];

/** En-tête de colonne triable : lien qui garde les filtres et inverse l'ordre si la colonne est déjà triée. */
$entete = function (string $cle, string $libelle) use ($tri, $ordre): string {
    $actif = $tri === $cle;
    $prochain = $actif && $ordre === 'asc' ? 'desc' : 'asc';
    $aria = $actif ? ' aria-sort="' . ($ordre === 'asc' ? 'ascending' : 'descending') . '"' : '';

    return '<th scope="col"' . $aria . '><a href="' . e(url_avec(['tri' => $cle, 'ordre' => $prochain, 'page' => null])) . '">'
        . e($libelle) . ($actif ? ($ordre === 'asc' ? ' ▲' : ' ▼') : '') . '</a></th>';
};
?>
<nav class="onglets" aria-label="<?= e(t('demandes.admin.files')) ?>">
    <?php foreach ($onglets as $onglet): ?>
        <a class="onglet onglet-<?= $onglet ?>" href="<?= e(url_avec(['file' => $onglet, 'page' => null, 'tri' => null, 'ordre' => null])) ?>"<?= $filtres['file'] === $onglet ? ' aria-current="page"' : '' ?>>
            <?= e(t('demandes.onglet.' . $onglet)) ?>
            <span class="onglet-compteur<?= $onglet === 'nouvelles' && $compteurs[$onglet] > 0 ? ' onglet-compteur-nouveau' : '' ?>"><?= (int) $compteurs[$onglet] ?></span>
        </a>
    <?php endforeach; ?>
</nav>
<p class="aide aide-onglet"><?= e(t('demandes.onglet_aide.' . $filtres['file'])) ?></p>

<form method="get" action="/admin/demandes" class="filtres" role="search">
    <input type="hidden" name="file" value="<?= e($filtres['file']) ?>">
    <div class="champ">
        <label for="q"><?= e(t('demandes.admin.filtre_q')) ?></label>
        <input type="search" id="q" name="q" value="<?= e($filtres['q']) ?>" maxlength="100">
    </div>
    <div class="champ">
        <label for="du"><?= e(t('demandes.admin.filtre_du')) ?></label>
        <input type="date" id="du" name="du" value="<?= e($filtres['du'] ?? '') ?>">
    </div>
    <div class="champ">
        <label for="au"><?= e(t('demandes.admin.filtre_au')) ?></label>
        <input type="date" id="au" name="au" value="<?= e($filtres['au'] ?? '') ?>">
    </div>
    <div class="actions">
        <button type="submit" class="bouton"><?= e(t('livres.filtre.rechercher')) ?></button>
        <?php if ($rechercheActive): ?>
            <a href="<?= e('/admin/demandes?file=' . $filtres['file']) ?>" class="bouton bouton-secondaire"><?= e(t('livres.filtre.reinitialiser')) ?></a>
        <?php endif; ?>
    </div>
</form>

<?php if ($demandes === []): ?>
    <?php Flight::render('partials/etat_vide', [
        'titre' => t('demandes.onglet_vide.' . $filtres['file']),
        'action' => $rechercheActive ? ['libelle' => t('livres.filtre.reinitialiser'), 'url' => '/admin/demandes?file=' . $filtres['file']] : null,
    ]); ?>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau tableau-cartes tableau-demandes">
            <caption class="visuellement-cache"><?= e(t('demandes.onglet.' . $filtres['file'])) ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= e(t('demandes.col.etat')) ?></th>
                    <th scope="col"><?= e(t('demandes.col.numero')) ?></th>
                    <?= $entete('lecteur', t('demandes.col.lecteur')) ?>
                    <?= $entete('envoi', t('demandes.col.envoyee_le')) ?>
                    <?= $entete('livres', t('demandes.col.livres')) ?>
                    <th scope="col"><?= e(t('demandes.col.action')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($demandes as $demande): ?>
                    <?php
                    $etat = DemandeModel::etatAdmin($demande);
                    $action = $actions[$etat] ?? null;
                    ?>
                    <tr class="demande-<?= e($etat) ?>">
                        <td data-label="<?= e(t('demandes.col.etat')) ?>"><?php Flight::render('demandes/_badge', ['demande' => $demande, 'vue' => 'admin']); ?></td>
                        <td data-label="<?= e(t('demandes.col.numero')) ?>">
                            <a href="/demandes/<?= (int) $demande['id'] ?>?file=<?= e($filtres['file']) ?>"><?= e(t('demandes.numero', ['n' => (int) $demande['id']])) ?></a>
                        </td>
                        <td data-label="<?= e(t('demandes.col.lecteur')) ?>">
                            <a href="/admin/utilisateurs/<?= (int) $demande['utilisateur_id'] ?>"><?= e($demande['lecteur']) ?></a>
                        </td>
                        <td data-label="<?= e(t('demandes.col.envoyee_le')) ?>"><?= e(date_courte($demande['envoyee_le'], true)) ?></td>
                        <td data-label="<?= e(t('demandes.col.livres')) ?>"><?= (int) $demande['nb_livres'] ?></td>
                        <td data-label="<?= e(t('demandes.col.action')) ?>">
                            <?php if ($action !== null): ?>
                                <form method="post" action="/admin/demandes/<?= (int) $demande['id'] ?>/<?= $action ?>" class="form-anti-double">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="retour" value="<?= e(url_avec([])) ?>">
                                    <button type="submit" class="bouton<?= $action === 'remettre' ? '' : ' bouton-secondaire' ?>"><?= e(t('demandes.action.court_' . $action)) ?></button>
                                </form>
                            <?php else: ?>
                                <a href="/demandes/<?= (int) $demande['id'] ?>?file=<?= e($filtres['file']) ?>"><?= e(t('demandes.voir')) ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php Flight::render('partials/pagination', ['paginator' => $paginator]); ?>
