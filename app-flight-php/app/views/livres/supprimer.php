<?php
/**
 * Confirmation avant de mettre un livre à la corbeille (S-01). Seul le POST supprime.
 *
 * @var array $livre ligne de LivreModel::trouver()
 */

$enCours = (int) $livre['en_cours'];
?>
<p><?= e(t('livres.suppression.question', ['titre' => $livre['titre']])) ?></p>

<?php if ($enCours > 0): ?>
    <p class="alerte alerte-erreur" role="alert"><?= e(t('livres.suppression.refus_emprunts', ['n' => $enCours])) ?></p>
    <div class="actions">
        <a href="/livres/<?= (int) $livre['id'] ?>" class="bouton bouton-secondaire"><?= e(t('livres.suppression.retour')) ?></a>
    </div>
<?php else: ?>
    <ul class="consequences">
        <li><?= e(t('livres.suppression.consequence_catalogue')) ?></li>
        <li><?= e(t('livres.suppression.consequence_corbeille')) ?></li>
        <li><?= e(t('livres.suppression.consequence_historique')) ?></li>
    </ul>

    <form method="post" action="/livres/<?= (int) $livre['id'] ?>/supprimer" class="actions form-anti-double">
        <?= csrf_field() ?>
        <button type="submit" class="bouton bouton-danger"><?= e(t('livres.suppression.confirmer')) ?></button>
        <a href="/livres/<?= (int) $livre['id'] ?>" class="bouton bouton-secondaire"><?= e(t('livres.form.annuler')) ?></a>
    </form>
<?php endif; ?>
