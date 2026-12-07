<?php
/**
 * Catégories (C-01) : ajout en haut, liste avec le nombre de livres.
 *
 * @var array $categories
 */
?>
<form method="post" action="/admin/categories" class="formulaire formulaire-ligne form-anti-double" novalidate>
    <?= csrf_field() ?>
    <div class="champ">
        <label for="nom"><?= e(t('categories.champ_nom')) ?></label>
        <input id="nom" name="nom" type="text" required maxlength="60" value="<?= e(old('nom')) ?>"
               <?= erreur('nom') !== null ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
        <?php if (erreur('nom') !== null): ?>
            <p class="champ-erreur" id="erreur-nom"><?= e(erreur('nom')) ?></p>
        <?php endif; ?>
    </div>
    <div class="actions">
        <button type="submit" class="bouton bouton-principal"><?= e(t('categories.ajouter')) ?></button>
    </div>
</form>

<?php if ($categories === []): ?>
    <?php Flight::render('partials/etat_vide', ['titre' => t('categories.vide')]); ?>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau tableau-cartes">
            <caption class="visuellement-cache"><?= e(t('categories.titre')) ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= e(t('categories.champ_nom')) ?></th>
                    <th scope="col"><?= e(t('categories.col_livres')) ?></th>
                    <th scope="col"><?= e(t('emprunts.col.action')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $categorie): ?>
                    <tr>
                        <td data-label="<?= e(t('categories.champ_nom')) ?>"><?= e($categorie['nom']) ?></td>
                        <td data-label="<?= e(t('categories.col_livres')) ?>">
                            <a href="/livres?categorie=<?= (int) $categorie['id'] ?>"><?= (int) $categorie['nb_livres'] ?></a>
                        </td>
                        <td data-label="<?= e(t('emprunts.col.action')) ?>">
                            <a href="/admin/categories/<?= (int) $categorie['id'] ?>/modifier"><?= e(t('categories.renommer')) ?></a>
                            ·
                            <a href="/admin/categories/<?= (int) $categorie['id'] ?>/supprimer"><?= e(t('categories.supprimer')) ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
