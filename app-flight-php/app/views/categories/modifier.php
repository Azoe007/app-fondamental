<?php
/**
 * Renommer une catégorie (C-01).
 *
 * @var array $categorie
 */
?>
<form method="post" action="/admin/categories/<?= (int) $categorie['id'] ?>" class="formulaire form-anti-double" novalidate>
    <?= csrf_field() ?>
    <div class="champ">
        <label for="nom"><?= e(t('categories.champ_nom')) ?></label>
        <input id="nom" name="nom" type="text" required maxlength="60" autofocus
               value="<?= e(old('nom', $categorie['nom'])) ?>"
               <?= erreur('nom') !== null ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
        <?php if (erreur('nom') !== null): ?>
            <p class="champ-erreur" id="erreur-nom"><?= e(erreur('nom')) ?></p>
        <?php endif; ?>
    </div>
    <div class="actions">
        <button type="submit" class="bouton bouton-principal"><?= e(t('categories.enregistrer')) ?></button>
        <a href="/admin/categories" class="bouton bouton-secondaire"><?= e(t('auth.annuler')) ?></a>
    </div>
</form>
