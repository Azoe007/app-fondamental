<?php
/**
 * Seconde confirmation avant la suppression définitive (S-02).
 *
 * @var array $livre
 * @var int   $nbEmprunts
 */
?>
<?php if ($nbEmprunts > 0): ?>
    <p class="alerte alerte-erreur" role="alert"><?= e(t('admin.corbeille.refus_historique', ['n' => $nbEmprunts])) ?></p>
    <div class="actions">
        <a href="/admin/corbeille" class="bouton bouton-secondaire"><?= e(t('admin.corbeille.retour')) ?></a>
    </div>
<?php else: ?>
    <p class="alerte alerte-attention" role="alert">
        <?= e(t('admin.corbeille.definitif_question', ['titre' => $livre['titre']])) ?>
    </p>
    <ul class="consequences">
        <li><?= e(t('admin.corbeille.definitif_irreversible')) ?></li>
        <li><?= e(t('admin.corbeille.definitif_journal')) ?></li>
    </ul>

    <form method="post" action="/admin/corbeille/<?= (int) $livre['id'] ?>/supprimer" class="actions form-anti-double">
        <?= csrf_field() ?>
        <button type="submit" class="bouton bouton-danger"><?= e(t('admin.corbeille.definitif_confirmer')) ?></button>
        <a href="/admin/corbeille" class="bouton bouton-secondaire"><?= e(t('livres.form.annuler')) ?></a>
    </form>
<?php endif; ?>
