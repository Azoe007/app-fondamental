<?php
/**
 * Corbeille (S-02) : livres supprimés, qui et quand, avec Restaurer / Supprimer définitivement.
 *
 * @var array                   $livres
 * @var \app\services\Paginator $paginator
 */
?>
<p class="aide"><?= e(t('admin.corbeille.intro')) ?></p>

<?php if ($livres === []): ?>
    <?php Flight::render('partials/etat_vide', [
        'titre' => t('admin.corbeille.vide_titre'),
        'texte' => t('admin.corbeille.vide_texte'),
        'action' => ['libelle' => t('commun.menu.catalogue'), 'url' => '/livres'],
    ]); ?>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau tableau-cartes">
            <caption class="visuellement-cache"><?= e(t('admin.corbeille.titre')) ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= e(t('livres.col.titre')) ?></th>
                    <th scope="col"><?= e(t('livres.col.auteur')) ?></th>
                    <th scope="col"><?= e(t('admin.corbeille.col_supprime_le')) ?></th>
                    <th scope="col"><?= e(t('admin.corbeille.col_supprime_par')) ?></th>
                    <th scope="col"><?= e(t('admin.col_actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($livres as $livre): ?>
                    <tr>
                        <td data-label="<?= e(t('livres.col.titre')) ?>">
                            <a href="/livres/<?= (int) $livre['id'] ?>"><?= e($livre['titre']) ?></a>
                        </td>
                        <td data-label="<?= e(t('livres.col.auteur')) ?>"><?= e($livre['auteur_nom']) ?></td>
                        <td data-label="<?= e(t('admin.corbeille.col_supprime_le')) ?>">
                            <?= e(date_courte($livre['supprime_le'], true)) ?>
                        </td>
                        <td data-label="<?= e(t('admin.corbeille.col_supprime_par')) ?>">
                            <?= e($livre['supprime_par'] ?? t('admin.inconnu')) ?>
                        </td>
                        <td data-label="<?= e(t('admin.col_actions')) ?>">
                            <div class="actions">
                                <form method="post" action="/admin/corbeille/<?= (int) $livre['id'] ?>/restaurer" class="form-anti-double">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="bouton bouton-secondaire">
                                        <?= e(t('admin.corbeille.restaurer')) ?><span class="visuellement-cache"> : <?= e($livre['titre']) ?></span>
                                    </button>
                                </form>
                                <?php if ((int) $livre['nb_emprunts'] === 0): ?>
                                    <a href="/admin/corbeille/<?= (int) $livre['id'] ?>/supprimer" class="bouton bouton-danger">
                                        <?= e(t('admin.corbeille.definitif')) ?><span class="visuellement-cache"> : <?= e($livre['titre']) ?></span>
                                    </a>
                                <?php else: ?>
                                    <span class="aide"><?= e(t('admin.corbeille.garde_historique', ['n' => $livre['nb_emprunts']])) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php Flight::render('partials/pagination', ['paginator' => $paginator]); ?>
