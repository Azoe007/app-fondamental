<?php
/**
 * Mes demandes : les demandes envoyées par le lecteur connecté, et seulement les siennes.
 *
 * @var array                   $demandes
 * @var \app\services\Paginator $paginator
 */
?>
<?php if ($demandes === []): ?>
    <?php Flight::render('partials/etat_vide', [
        'titre' => t('demandes.mes.vide'),
        'texte' => t('demandes.mes.vide_aide'),
        'action' => ['libelle' => t('demandes.panier.voir'), 'url' => '/panier'],
    ]); ?>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau tableau-cartes">
            <caption class="visuellement-cache"><?= e(t('demandes.mes.titre')) ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= e(t('demandes.col.numero')) ?></th>
                    <th scope="col"><?= e(t('demandes.col.envoyee_le')) ?></th>
                    <th scope="col"><?= e(t('demandes.col.livres')) ?></th>
                    <th scope="col"><?= e(t('demandes.col.statut')) ?></th>
                    <th scope="col"><?= e(t('demandes.col.maj')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($demandes as $demande): ?>
                    <tr<?= $demande['statut'] === 'prete' ? ' class="demande-a-retirer"' : '' ?>>
                        <td data-label="<?= e(t('demandes.col.numero')) ?>">
                            <a href="/demandes/<?= (int) $demande['id'] ?>"><?= e(t('demandes.numero', ['n' => (int) $demande['id']])) ?></a>
                        </td>
                        <td data-label="<?= e(t('demandes.col.envoyee_le')) ?>"><?= e(date_courte($demande['envoyee_le'], true)) ?></td>
                        <td data-label="<?= e(t('demandes.col.livres')) ?>"><?= (int) $demande['nb_livres'] ?></td>
                        <td data-label="<?= e(t('demandes.col.statut')) ?>"><?php Flight::render('demandes/_badge', ['demande' => $demande, 'vue' => 'lecteur']); ?></td>
                        <td data-label="<?= e(t('demandes.col.maj')) ?>"><?= e(date_courte($demande['maj_le'], true)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php Flight::render('partials/pagination', ['paginator' => $paginator]); ?>
<?php endif; ?>
