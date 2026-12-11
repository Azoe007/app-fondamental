<?php
/**
 * Emprunts (E-03, admin) : filtres, recherche, pagination, retour des livres.
 *
 * @var array                   $emprunts
 * @var \app\services\Paginator $paginator
 * @var array                   $filtres     ['statut' => ?string, 'q' => string]
 * @var string                  $urlCourante liste avec ses filtres (pour revenir au même endroit après un retour)
 */

$filtreActif = $filtres['statut'] !== null || $filtres['q'] !== '';
$badges = ['en_cours' => 'badge-neutre', 'en_retard' => 'badge-retard', 'rendu' => 'badge-succes'];
?>
<?php $aTraiter = \app\controllers\DemandeController::nbATraiter(); ?>
<?php if ($aTraiter > 0): ?>
    <p class="alerte alerte-info"><?= e(t('emprunts.admin.demandes_a_traiter', ['n' => $aTraiter])) ?>
        <a href="/admin/demandes"><?= e(t('emprunts.admin.voir_demandes')) ?></a></p>
<?php endif; ?>
<form method="get" action="/admin/emprunts" class="filtres" role="search">
    <div class="champ">
        <label for="q"><?= e(t('emprunts.admin.filtre_q')) ?></label>
        <input type="search" id="q" name="q" value="<?= e($filtres['q']) ?>" maxlength="100">
    </div>
    <div class="champ">
        <label for="statut"><?= e(t('emprunts.admin.filtre_statut')) ?></label>
        <select id="statut" name="statut">
            <option value=""><?= e(t('emprunts.admin.tous')) ?></option>
            <?php foreach (['en_cours', 'en_retard', 'rendu'] as $statut): ?>
                <option value="<?= $statut ?>"<?= $filtres['statut'] === $statut ? ' selected' : '' ?>><?= e(t('emprunts.statut.' . $statut)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="actions">
        <button type="submit" class="bouton"><?= e(t('livres.filtre.rechercher')) ?></button>
        <?php if ($filtreActif): ?>
            <a href="/admin/emprunts" class="bouton bouton-secondaire"><?= e(t('livres.filtre.reinitialiser')) ?></a>
        <?php endif; ?>
    </div>
</form>

<?php if ($emprunts === []): ?>
    <?php Flight::render('partials/etat_vide', [
        'titre' => t('emprunts.admin.vide'),
        'action' => $filtreActif ? ['libelle' => t('livres.filtre.reinitialiser'), 'url' => '/admin/emprunts'] : null,
    ]); ?>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau tableau-cartes">
            <caption class="visuellement-cache"><?= e(t('emprunts.admin.titre')) ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= e(t('emprunts.col.livre')) ?></th>
                    <th scope="col"><?= e(t('emprunts.col.emprunteur')) ?></th>
                    <th scope="col"><?= e(t('emprunts.col.emprunte_le')) ?></th>
                    <th scope="col"><?= e(t('emprunts.col.retour_prevu')) ?></th>
                    <th scope="col"><?= e(t('emprunts.col.etat')) ?></th>
                    <th scope="col"><?= e(t('emprunts.col.action')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($emprunts as $emprunt): ?>
                    <tr>
                        <td data-label="<?= e(t('emprunts.col.livre')) ?>">
                            <a href="/livres/<?= (int) $emprunt['livre_id'] ?>" class="titre-livre"><?= e($emprunt['livre_titre']) ?></a>
                        </td>
                        <td data-label="<?= e(t('emprunts.col.emprunteur')) ?>">
                            <a href="/admin/utilisateurs/<?= (int) $emprunt['utilisateur_id'] ?>"><?= e($emprunt['emprunteur']) ?></a>
                        </td>
                        <td data-label="<?= e(t('emprunts.col.emprunte_le')) ?>"><?= e(date_courte($emprunt['emprunte_le'])) ?></td>
                        <td data-label="<?= e(t('emprunts.col.retour_prevu')) ?>"><?= e(date_courte($emprunt['retour_prevu_le'])) ?></td>
                        <td data-label="<?= e(t('emprunts.col.etat')) ?>">
                            <span class="badge <?= $badges[$emprunt['statut']] ?>"><?= e(t('emprunts.statut.' . $emprunt['statut'])) ?></span>
                        </td>
                        <td data-label="<?= e(t('emprunts.col.action')) ?>">
                            <?php if ($emprunt['rendu_le'] === null): ?>
                                <form method="post" action="/admin/emprunts/<?= (int) $emprunt['id'] ?>/retour" class="form-anti-double">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="retour" value="<?= e($urlCourante) ?>">
                                    <button type="submit" class="bouton bouton-secondaire"><?= e(t('emprunts.admin.marquer_rendu')) ?></button>
                                </form>
                            <?php else: ?>
                                <?= e(date_courte($emprunt['rendu_le'])) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php Flight::render('partials/pagination', ['paginator' => $paginator]); ?>
