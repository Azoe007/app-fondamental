<?php
/**
 * Tableau de bord admin (T-02) : 3 chiffres clés cliquables, 2 graphiques sur la période, alertes, raccourcis.
 * Chaque chiffre mène à la liste filtrée qui affiche le même total (mêmes fonctions de comptage, voir Stats).
 * Les graphiques (Chart.js) ont toujours leur tableau de données : lisible sans JavaScript et par un lecteur d'écran.
 *
 * @var array $chiffres  Stats::chiffresCles()
 * @var array $retards   Stats::retardsAnciens()
 * @var array $stockBas  Stats::stockBas()
 * @var array $agregats  Stats::agregats() : par_mois, categories, calcule_le
 * @var array $periode   ['du' => 'AAAA-MM-JJ', 'au' => 'AAAA-MM-JJ']
 */

use app\services\Stats;

$cles = [
    ['valeur' => $chiffres['demandes_nouvelles'], 'libelle' => t('dashboard.admin.demandes_nouvelles'), 'url' => '/admin/demandes?file=nouvelles'],
    ['valeur' => $chiffres['demandes_comptoir'], 'libelle' => t('dashboard.admin.demandes_comptoir'), 'url' => '/admin/demandes?file=comptoir'],
    ['valeur' => $chiffres['en_cours'], 'libelle' => t('dashboard.admin.en_cours'), 'url' => '/admin/emprunts?statut=en_cours'],
    ['valeur' => $chiffres['en_retard'], 'libelle' => t('dashboard.admin.en_retard'), 'url' => '/admin/emprunts?statut=en_retard'],
    ['valeur' => $chiffres['disponibles'], 'libelle' => t('dashboard.admin.disponibles'), 'url' => '/livres?statut=publie&dispo=1'],
];
// « 2026-12 » → « 12/2026 » (fr) ou « 2026-12 » (en)
$moisCourt = fn (string $m) => langue_courante() === 'fr' ? substr($m, 5, 2) . '/' . substr($m, 0, 4) : $m;
$mois = array_map(fn (array $m) => $moisCourt($m['mois']), $agregats['par_mois']);
$graphiqueMois = [
    'libelle' => t('dashboard.admin.graphique_mois'),
    'etiquettes' => $mois,
    'valeurs' => array_column($agregats['par_mois'], 'total'),
];
$graphiqueCategories = [
    'libelle' => t('dashboard.admin.graphique_categories'),
    'etiquettes' => array_column($agregats['categories'], 'categorie'),
    'valeurs' => array_column($agregats['categories'], 'total'),
    'horizontal' => true,
];
$sourceAgregats = t('dashboard.source', [
    'date' => date_courte($agregats['calcule_le'], true),
    'source' => t('dashboard.source_emprunts_periode', ['du' => date_courte($periode['du']), 'au' => date_courte($periode['au'])]),
]);
?>
<section aria-labelledby="titre-chiffres">
    <h2 id="titre-chiffres" class="visuellement-cache"><?= e(t('dashboard.admin.chiffres')) ?></h2>
    <ul class="chiffres-cles">
        <?php foreach ($cles as $cle): ?>
            <li class="chiffre-cle">
                <a href="<?= e($cle['url']) ?>">
                    <span class="chiffre-cle-valeur"><?= e(number_format((int) $cle['valeur'], 0, ',', ' ')) ?></span>
                    <span class="chiffre-cle-libelle"><?= e($cle['libelle']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="source"><?= e(t('dashboard.source', [
        'date' => date_courte($chiffres['calcule_le'], true),
        'source' => t('dashboard.source_direct'),
    ])) ?></p>
</section>

<?php if ($retards['nombre'] > 0): ?>
    <section class="alerte alerte-attention" aria-labelledby="titre-alertes">
        <h2 id="titre-alertes"><span aria-hidden="true">⚠</span> <?= e(t('dashboard.admin.alerte_retards', ['n' => $retards['nombre'], 'jours' => Stats::JOURS_ALERTE_RETARD])) ?></h2>
        <ul>
            <?php foreach ($retards['exemples'] as $emprunt): ?>
                <li>
                    <a href="/livres/<?= (int) $emprunt['livre_id'] ?>"><?= e($emprunt['livre_titre']) ?></a>
                    — <a href="/admin/utilisateurs/<?= (int) $emprunt['utilisateur_id'] ?>"><?= e($emprunt['emprunteur']) ?></a>
                    — <?= e(t('dashboard.retour_prevu', ['date' => date_courte($emprunt['retour_prevu_le'])])) ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <p><a href="/admin/emprunts?statut=en_retard"><?= e(t('dashboard.admin.voir_retards')) ?></a></p>
    </section>
<?php endif; ?>

<?php if ($stockBas['nombre'] > 0): ?>
    <section class="alerte alerte-attention" aria-labelledby="titre-stock-bas">
        <h2 id="titre-stock-bas"><span aria-hidden="true">⚠</span> <?= e(t('dashboard.admin.alerte_stock', ['n' => $stockBas['nombre']])) ?></h2>
        <ul>
            <?php foreach ($stockBas['exemples'] as $livre): ?>
                <li>
                    <a href="/livres/<?= (int) $livre['id'] ?>"><?= e($livre['titre']) ?></a>
                    — <?= e(t('dashboard.admin.exemplaires', ['n' => (int) $livre['nb_exemplaires']])) ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <p><a href="/livres?statut=publie&amp;dispo=0"><?= e(t('dashboard.admin.voir_stock')) ?></a></p>
    </section>
<?php endif; ?>

<section aria-labelledby="titre-periode">
    <h2 id="titre-periode"><?= e(t('dashboard.admin.periode')) ?></h2>
    <form method="get" action="/tableau-de-bord" class="formulaire-ligne">
        <label for="du"><?= e(t('dashboard.admin.du')) ?></label>
        <input type="date" id="du" name="du" value="<?= e($periode['du']) ?>">
        <label for="au"><?= e(t('dashboard.admin.au')) ?></label>
        <input type="date" id="au" name="au" value="<?= e($periode['au']) ?>">
        <button type="submit" class="bouton"><?= e(t('dashboard.admin.appliquer')) ?></button>
        <a href="/tableau-de-bord"><?= e(t('dashboard.admin.trente_jours')) ?></a>
    </form>
</section>

<div class="graphiques">
    <section class="graphique" aria-labelledby="titre-graphique-mois">
        <h2 id="titre-graphique-mois"><?= e($graphiqueMois['libelle']) ?></h2>
        <canvas data-graphique="<?= e(json_encode($graphiqueMois, JSON_UNESCAPED_UNICODE)) ?>" role="img" aria-label="<?= e($graphiqueMois['libelle']) ?>"></canvas>
        <table class="tableau tableau-donnees">
            <caption class="visuellement-cache"><?= e($graphiqueMois['libelle']) ?></caption>
            <thead><tr><th scope="col"><?= e(t('dashboard.admin.col_mois')) ?></th><th scope="col"><?= e(t('dashboard.admin.col_emprunts')) ?></th></tr></thead>
            <tbody>
                <?php foreach ($agregats['par_mois'] as $i => $ligne): ?>
                    <tr><th scope="row"><?= e($mois[$i]) ?></th><td><?= (int) $ligne['total'] ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="source"><?= e($sourceAgregats) ?></p>
    </section>

    <section class="graphique" aria-labelledby="titre-graphique-categories">
        <h2 id="titre-graphique-categories"><?= e($graphiqueCategories['libelle']) ?></h2>
        <?php if ($agregats['categories'] === []): ?>
            <?php Flight::render('partials/etat_vide', ['titre' => t('dashboard.admin.aucun_emprunt_periode'), 'texte' => '']); ?>
        <?php else: ?>
            <canvas data-graphique="<?= e(json_encode($graphiqueCategories, JSON_UNESCAPED_UNICODE)) ?>" role="img" aria-label="<?= e($graphiqueCategories['libelle']) ?>"></canvas>
            <table class="tableau tableau-donnees">
                <caption class="visuellement-cache"><?= e($graphiqueCategories['libelle']) ?></caption>
                <thead><tr><th scope="col"><?= e(t('livres.col.categorie')) ?></th><th scope="col"><?= e(t('dashboard.admin.col_emprunts')) ?></th></tr></thead>
                <tbody>
                    <?php foreach ($agregats['categories'] as $ligne): ?>
                        <tr><th scope="row"><?= e($ligne['categorie']) ?></th><td><?= (int) $ligne['total'] ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <p class="source"><?= e($sourceAgregats) ?></p>
    </section>
</div>

<section aria-labelledby="titre-raccourcis">
    <h2 id="titre-raccourcis"><?= e(t('dashboard.admin.raccourcis')) ?></h2>
    <div class="actions">
        <a class="bouton" href="/livres/nouveau"><?= e(t('commun.menu.nouveau_livre')) ?></a>
        <a class="bouton bouton-secondaire" href="/admin/emprunts?statut=en_retard"><?= e(t('dashboard.admin.en_retard')) ?></a>
        <a class="bouton bouton-secondaire" href="/admin/corbeille"><?= e(t('commun.menu.corbeille')) ?></a>
    </div>
</section>

<script src="/assets/js/vendor/chart.umd.min.js" defer></script>
<script src="/assets/js/tableau-de-bord.js" defer></script>
