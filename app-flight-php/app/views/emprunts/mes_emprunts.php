<?php
/**
 * Mes emprunts (E-02) : en cours, puis historique paginé. Uniquement ceux de l'utilisateur connecté.
 *
 * @var array                   $enCours
 * @var array                   $historique
 * @var \app\services\Paginator $paginator
 */
?>
<section aria-labelledby="titre-en-cours">
    <h2 id="titre-en-cours"><?= e(t('emprunts.mes.en_cours')) ?></h2>

    <?php if ($enCours === []): ?>
        <?php Flight::render('partials/etat_vide', [
            'titre' => t('emprunts.mes.aucun_en_cours'),
            'texte' => t('emprunts.mes.aucun_en_cours_aide'),
            'action' => ['libelle' => t('emprunts.mes.voir_catalogue'), 'url' => '/livres'],
        ]); ?>
    <?php else: ?>
        <div class="tableau-conteneur">
            <table class="tableau tableau-cartes">
                <caption class="visuellement-cache"><?= e(t('emprunts.mes.en_cours')) ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?= e(t('emprunts.col.livre')) ?></th>
                        <th scope="col"><?= e(t('emprunts.col.emprunte_le')) ?></th>
                        <th scope="col"><?= e(t('emprunts.col.retour_prevu')) ?></th>
                        <th scope="col"><?= e(t('emprunts.col.etat')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enCours as $emprunt): ?>
                        <tr>
                            <td data-label="<?= e(t('emprunts.col.livre')) ?>">
                                <a href="/livres/<?= (int) $emprunt['livre_id'] ?>" class="titre-livre"><?= e($emprunt['livre_titre']) ?></a>
                            </td>
                            <td data-label="<?= e(t('emprunts.col.emprunte_le')) ?>"><?= e(date_courte($emprunt['emprunte_le'])) ?></td>
                            <td data-label="<?= e(t('emprunts.col.retour_prevu')) ?>"><?= e(date_courte($emprunt['retour_prevu_le'])) ?></td>
                            <td data-label="<?= e(t('emprunts.col.etat')) ?>">
                                <?php if ($emprunt['statut'] === 'en_retard'): ?>
                                    <span class="badge badge-retard"><?= e(t('emprunts.statut.en_retard')) ?></span>
                                    <span class="aide"><?= e(t('emprunts.mes.retard_aide')) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-neutre"><?= e(t('emprunts.statut.en_cours')) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section aria-labelledby="titre-historique">
    <h2 id="titre-historique"><?= e(t('emprunts.mes.historique')) ?></h2>

    <?php if ($historique === []): ?>
        <?php Flight::render('partials/etat_vide', ['titre' => t('emprunts.mes.aucun_historique'), 'texte' => '']); ?>
    <?php else: ?>
        <div class="tableau-conteneur">
            <table class="tableau tableau-cartes">
                <caption class="visuellement-cache"><?= e(t('emprunts.mes.historique')) ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?= e(t('emprunts.col.livre')) ?></th>
                        <th scope="col"><?= e(t('emprunts.col.emprunte_le')) ?></th>
                        <th scope="col"><?= e(t('emprunts.col.rendu_le')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historique as $emprunt): ?>
                        <tr>
                            <td data-label="<?= e(t('emprunts.col.livre')) ?>">
                                <a href="/livres/<?= (int) $emprunt['livre_id'] ?>" class="titre-livre"><?= e($emprunt['livre_titre']) ?></a>
                            </td>
                            <td data-label="<?= e(t('emprunts.col.emprunte_le')) ?>"><?= e(date_courte($emprunt['emprunte_le'])) ?></td>
                            <td data-label="<?= e(t('emprunts.col.rendu_le')) ?>"><?= e(date_courte($emprunt['rendu_le'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php Flight::render('partials/pagination', ['paginator' => $paginator]); ?>
    <?php endif; ?>
</section>
