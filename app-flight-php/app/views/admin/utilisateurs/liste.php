<?php
/**
 * Liste des utilisateurs (U-01) : recherche, filtres rôle / état, pagination.
 *
 * @var array                   $utilisateurs
 * @var \app\services\Paginator $paginator
 * @var array                   $filtres
 */

use app\models\UtilisateurAdminModel;

$filtreActif = $filtres['q'] !== '' || $filtres['role'] !== null || $filtres['actif'] !== null;
?>
<form method="get" action="/admin/utilisateurs" class="filtres" role="search">
    <div class="champ">
        <label for="q"><?= e(t('admin.utilisateurs.filtre_q')) ?></label>
        <input type="search" id="q" name="q" value="<?= e($filtres['q']) ?>" maxlength="100">
    </div>
    <div class="champ">
        <label for="role"><?= e(t('admin.utilisateurs.col_role')) ?></label>
        <select id="role" name="role">
            <option value=""><?= e(t('livres.filtre.tous')) ?></option>
            <?php foreach (UtilisateurAdminModel::ROLES as $role): ?>
                <option value="<?= $role ?>"<?= $filtres['role'] === $role ? ' selected' : '' ?>><?= e(t('commun.role.' . $role)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="champ">
        <label for="actif"><?= e(t('admin.utilisateurs.col_etat')) ?></label>
        <select id="actif" name="actif">
            <option value=""><?= e(t('livres.filtre.tous')) ?></option>
            <option value="1"<?= $filtres['actif'] === '1' ? ' selected' : '' ?>><?= e(t('admin.utilisateurs.actif')) ?></option>
            <option value="0"<?= $filtres['actif'] === '0' ? ' selected' : '' ?>><?= e(t('admin.utilisateurs.desactive')) ?></option>
        </select>
    </div>
    <div class="actions">
        <button type="submit" class="bouton"><?= e(t('livres.filtre.rechercher')) ?></button>
        <?php if ($filtreActif): ?>
            <a href="/admin/utilisateurs" class="bouton bouton-secondaire"><?= e(t('livres.filtre.reinitialiser')) ?></a>
        <?php endif; ?>
    </div>
</form>

<?php if ($utilisateurs === []): ?>
    <?php Flight::render('partials/etat_vide', [
        'titre' => t('admin.utilisateurs.vide'),
        'action' => ['libelle' => t('livres.filtre.reinitialiser'), 'url' => '/admin/utilisateurs'],
    ]); ?>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau tableau-cartes">
            <caption class="visuellement-cache"><?= e(t('admin.utilisateurs.titre')) ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= e(t('admin.utilisateurs.col_nom')) ?></th>
                    <th scope="col"><?= e(t('admin.utilisateurs.col_email')) ?></th>
                    <th scope="col"><?= e(t('admin.utilisateurs.col_role')) ?></th>
                    <th scope="col"><?= e(t('admin.utilisateurs.col_livres')) ?></th>
                    <th scope="col"><?= e(t('admin.utilisateurs.col_etat')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($utilisateurs as $u): ?>
                    <tr>
                        <td data-label="<?= e(t('admin.utilisateurs.col_nom')) ?>">
                            <a href="/admin/utilisateurs/<?= (int) $u['id'] ?>"><?= e($u['prenom'] . ' ' . $u['nom']) ?></a>
                        </td>
                        <td data-label="<?= e(t('admin.utilisateurs.col_email')) ?>"><?= e($u['email']) ?></td>
                        <td data-label="<?= e(t('admin.utilisateurs.col_role')) ?>"><?= e(t('commun.role.' . $u['role'])) ?></td>
                        <td data-label="<?= e(t('admin.utilisateurs.col_livres')) ?>"><?= (int) $u['nb_livres'] ?></td>
                        <td data-label="<?= e(t('admin.utilisateurs.col_etat')) ?>">
                            <?php if ((int) $u['actif'] === 1): ?>
                                <span class="badge badge-succes"><?= e(t('admin.utilisateurs.actif')) ?></span>
                            <?php else: ?>
                                <span class="badge badge-attention"><?= e(t('admin.utilisateurs.desactive')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php Flight::render('partials/pagination', ['paginator' => $paginator]); ?>
