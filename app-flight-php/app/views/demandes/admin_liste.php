<?php
/**
 * Demandes d'emprunt (admin) : filtres, tri par colonne, pagination.
 *
 * @var array                   $demandes
 * @var \app\services\Paginator $paginator
 * @var array                   $filtres  statut, q, du, au
 * @var string                  $tri      clé de DemandeModel::TRIS
 * @var string                  $ordre    asc | desc
 * @var string[]                $statuts
 */

$filtreActif = $filtres['statut'] !== null || $filtres['q'] !== '' || $filtres['du'] !== null || $filtres['au'] !== null;

/** En-tête de colonne triable : lien qui garde les filtres et inverse l'ordre si la colonne est déjà triée. */
$entete = function (string $cle, string $libelle) use ($tri, $ordre): string {
    $actif = $tri === $cle;
    $prochain = $actif && $ordre === 'asc' ? 'desc' : 'asc';
    $aria = $actif ? ' aria-sort="' . ($ordre === 'asc' ? 'ascending' : 'descending') . '"' : '';

    return '<th scope="col"' . $aria . '><a href="' . e(url_avec(['tri' => $cle, 'ordre' => $prochain, 'page' => null])) . '">'
        . e($libelle) . ($actif ? ($ordre === 'asc' ? ' ▲' : ' ▼') : '') . '</a></th>';
};
?>
<form method="get" action="/admin/demandes" class="filtres" role="search">
    <div class="champ">
        <label for="q"><?= e(t('demandes.admin.filtre_q')) ?></label>
        <input type="search" id="q" name="q" value="<?= e($filtres['q']) ?>" maxlength="100">
    </div>
    <div class="champ">
        <label for="statut"><?= e(t('demandes.admin.filtre_statut')) ?></label>
        <select id="statut" name="statut">
            <option value=""><?= e(t('demandes.admin.tous')) ?></option>
            <?php foreach ($statuts as $statut): ?>
                <option value="<?= e($statut) ?>"<?= $filtres['statut'] === $statut ? ' selected' : '' ?>><?= e(t('demandes.statut.' . $statut)) ?></option>
            <?php endforeach; ?>
        </select>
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
        <?php if ($filtreActif): ?>
            <a href="/admin/demandes" class="bouton bouton-secondaire"><?= e(t('livres.filtre.reinitialiser')) ?></a>
        <?php endif; ?>
    </div>
</form>

<?php if ($demandes === []): ?>
    <?php Flight::render('partials/etat_vide', [
        'titre' => t('demandes.admin.vide'),
        'action' => $filtreActif ? ['libelle' => t('livres.filtre.reinitialiser'), 'url' => '/admin/demandes'] : null,
    ]); ?>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau tableau-cartes">
            <caption class="visuellement-cache"><?= e(t('demandes.admin.titre')) ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= e(t('demandes.col.numero')) ?></th>
                    <?= $entete('lecteur', t('demandes.col.lecteur')) ?>
                    <?= $entete('envoi', t('demandes.col.envoyee_le')) ?>
                    <?= $entete('livres', t('demandes.col.livres')) ?>
                    <th scope="col"><?= e(t('demandes.col.statut')) ?></th>
                    <?= $entete('maj', t('demandes.col.maj')) ?>
                    <th scope="col"><?= e(t('demandes.col.action')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($demandes as $demande): ?>
                    <tr>
                        <td data-label="<?= e(t('demandes.col.numero')) ?>">
                            <a href="/demandes/<?= (int) $demande['id'] ?>"><?= e(t('demandes.numero', ['n' => (int) $demande['id']])) ?></a>
                        </td>
                        <td data-label="<?= e(t('demandes.col.lecteur')) ?>">
                            <a href="/admin/utilisateurs/<?= (int) $demande['utilisateur_id'] ?>"><?= e($demande['lecteur']) ?></a>
                        </td>
                        <td data-label="<?= e(t('demandes.col.envoyee_le')) ?>"><?= e(date_courte($demande['envoyee_le'], true)) ?></td>
                        <td data-label="<?= e(t('demandes.col.livres')) ?>"><?= (int) $demande['nb_livres'] ?></td>
                        <td data-label="<?= e(t('demandes.col.statut')) ?>"><?php Flight::render('demandes/_badge', ['statut' => $demande['statut']]); ?></td>
                        <td data-label="<?= e(t('demandes.col.maj')) ?>"><?= e(date_courte($demande['maj_le'], true)) ?></td>
                        <td data-label="<?= e(t('demandes.col.action')) ?>">
                            <?php $action = ['envoyee' => 'preparer', 'prete' => 'remettre'][$demande['statut']] ?? null; ?>
                            <?php if ($action !== null): ?>
                                <form method="post" action="/admin/demandes/<?= (int) $demande['id'] ?>/<?= $action ?>" class="form-anti-double">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="retour" value="<?= e(url_avec([])) ?>">
                                    <button type="submit" class="bouton bouton-secondaire"><?= e(t('demandes.action.court_' . $action)) ?></button>
                                </form>
                            <?php else: ?>
                                <a href="/demandes/<?= (int) $demande['id'] ?>"><?= e(t('demandes.voir')) ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php Flight::render('partials/pagination', ['paginator' => $paginator]); ?>
