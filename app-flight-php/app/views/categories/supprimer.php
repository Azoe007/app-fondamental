<?php
/**
 * Supprimer une catégorie (C-01) : confirmation, ou explication si des livres y sont rattachés.
 *
 * @var array $categorie
 */
$nbLivres = (int) $categorie['nb_livres'];
?>
<?php if ($nbLivres > 0): ?>
    <p class="alerte alerte-erreur" role="alert">
        <?= e(t('categories.refus_livres', ['nom' => $categorie['nom'], 'n' => $nbLivres])) ?>
    </p>
    <div class="actions">
        <a href="/livres?categorie=<?= (int) $categorie['id'] ?>" class="bouton"><?= e(t('categories.voir_livres')) ?></a>
        <a href="/admin/categories" class="bouton bouton-secondaire"><?= e(t('categories.retour')) ?></a>
    </div>
<?php else: ?>
    <p class="alerte alerte-attention" role="alert"><?= e(t('categories.question', ['nom' => $categorie['nom']])) ?></p>
    <form method="post" action="/admin/categories/<?= (int) $categorie['id'] ?>/supprimer" class="actions form-anti-double">
        <?= csrf_field() ?>
        <button type="submit" class="bouton bouton-danger"><?= e(t('categories.confirmer')) ?></button>
        <a href="/admin/categories" class="bouton bouton-secondaire"><?= e(t('auth.annuler')) ?></a>
    </form>
<?php endif; ?>
