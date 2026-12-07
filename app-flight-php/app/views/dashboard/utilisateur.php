<?php
/**
 * Tableau de bord lecteur et auteur (T-03).
 * Lecteur : emprunts en cours, prochain retour, retards. Auteur : en plus, ses livres et les emprunts de ses livres
 * (sans le nom des emprunteurs). Chaque chiffre mène à la liste qui affiche le même total.
 *
 * @var array      $lecteur Stats::lecteur()
 * @var array|null $auteur  Stats::auteur(), null pour un lecteur
 */

use app\services\Auth;

$idAuteur = (int) Auth::id();
$classeStatut = fn (string $statut) => $statut === 'en_retard' ? 'badge-attention' : ($statut === 'rendu' ? 'badge-neutre' : 'badge-succes');
?>
<section aria-labelledby="titre-mes-emprunts">
    <h2 id="titre-mes-emprunts"><?= e(t('dashboard.lecteur.titre')) ?></h2>

    <ul class="chiffres-cles">
        <li class="chiffre-cle">
            <a href="/mes-emprunts">
                <span class="chiffre-cle-valeur"><?= (int) $lecteur['nb_en_cours'] ?></span>
                <span class="chiffre-cle-libelle"><?= e(t('dashboard.lecteur.en_cours')) ?></span>
            </a>
        </li>
        <li class="chiffre-cle<?= $lecteur['nb_en_retard'] > 0 ? ' chiffre-cle-attention' : '' ?>">
            <a href="/mes-emprunts">
                <span class="chiffre-cle-valeur"><?= (int) $lecteur['nb_en_retard'] ?></span>
                <span class="chiffre-cle-libelle"><?= e(t('dashboard.lecteur.en_retard')) ?></span>
            </a>
        </li>
    </ul>

    <?php if ($lecteur['nb_en_retard'] > 0): ?>
        <p class="alerte alerte-attention"><span aria-hidden="true">⚠</span> <?= e(t('dashboard.lecteur.alerte_retard', ['n' => $lecteur['nb_en_retard']])) ?></p>
    <?php endif; ?>

    <?php if ($lecteur['prochain_retour'] !== null): ?>
        <p class="prochain-retour">
            <?= e(t('dashboard.lecteur.prochain_retour')) ?>
            <a href="/livres/<?= (int) $lecteur['prochain_retour']['livre_id'] ?>"><?= e($lecteur['prochain_retour']['livre_titre']) ?></a>
            — <?= e(t('dashboard.retour_prevu', ['date' => date_courte($lecteur['prochain_retour']['retour_prevu_le'])])) ?>
        </p>
    <?php endif; ?>

    <?php if ($lecteur['en_cours'] === []): ?>
        <?php Flight::render('partials/etat_vide', [
            'titre' => t('dashboard.lecteur.aucun_titre'),
            'texte' => t('dashboard.lecteur.aucun_texte'),
            'action' => ['libelle' => t('commun.accueil.voir_catalogue'), 'url' => '/livres?dispo=1'],
        ]); ?>
    <?php else: ?>
        <ul class="cartes">
            <?php foreach ($lecteur['en_cours'] as $emprunt): ?>
                <li class="carte">
                    <h3 class="carte-titre"><a href="/livres/<?= (int) $emprunt['livre_id'] ?>"><?= e($emprunt['livre_titre']) ?></a></h3>
                    <p class="carte-texte"><?= e(t('dashboard.retour_prevu', ['date' => date_courte($emprunt['retour_prevu_le'])])) ?></p>
                    <p><span class="badge <?= $classeStatut($emprunt['statut']) ?>"><?= e(t('admin.emprunt.statut_' . $emprunt['statut'])) ?></span></p>
                </li>
            <?php endforeach; ?>
        </ul>
        <p><a href="/mes-emprunts"><?= e(t('dashboard.lecteur.voir_tout')) ?></a></p>
    <?php endif; ?>
    <p class="source"><?= e(t('dashboard.source', ['date' => date_courte($lecteur['calcule_le'], true), 'source' => t('dashboard.source_direct')])) ?></p>
</section>

<?php if ($auteur !== null): ?>
    <section aria-labelledby="titre-mes-livres">
        <h2 id="titre-mes-livres"><?= e(t('dashboard.auteur.titre')) ?></h2>

        <ul class="chiffres-cles">
            <li class="chiffre-cle">
                <a href="/livres?<?= e(http_build_query(['auteur' => $idAuteur, 'statut' => 'publie'])) ?>">
                    <span class="chiffre-cle-valeur"><?= (int) $auteur['publies'] ?></span>
                    <span class="chiffre-cle-libelle"><?= e(t('dashboard.auteur.publies')) ?></span>
                </a>
            </li>
            <li class="chiffre-cle">
                <a href="/livres?<?= e(http_build_query(['auteur' => $idAuteur, 'statut' => 'brouillon'])) ?>">
                    <span class="chiffre-cle-valeur"><?= (int) $auteur['brouillons'] ?></span>
                    <span class="chiffre-cle-libelle"><?= e(t('dashboard.auteur.brouillons')) ?></span>
                </a>
            </li>
            <li class="chiffre-cle">
                <span class="chiffre-cle-valeur"><?= (int) $auteur['emprunts_en_cours'] ?></span>
                <span class="chiffre-cle-libelle"><?= e(t('dashboard.auteur.emprunts_en_cours')) ?></span>
            </li>
        </ul>

        <h3><?= e(t('dashboard.auteur.derniers_emprunts', ['n' => $auteur['emprunts_total']])) ?></h3>
        <?php if ($auteur['derniers_emprunts'] === []): ?>
            <?php Flight::render('partials/etat_vide', ['titre' => t('dashboard.auteur.aucun_emprunt'), 'texte' => '']); ?>
        <?php else: ?>
            <table class="tableau tableau-cartes">
                <caption class="visuellement-cache"><?= e(t('dashboard.auteur.derniers_emprunts', ['n' => $auteur['emprunts_total']])) ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?= e(t('livres.col.titre')) ?></th>
                        <th scope="col"><?= e(t('admin.emprunt.emprunte_le')) ?></th>
                        <th scope="col"><?= e(t('admin.emprunt.statut')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auteur['derniers_emprunts'] as $emprunt): ?>
                        <tr>
                            <td data-label="<?= e(t('livres.col.titre')) ?>"><a href="/livres/<?= (int) $emprunt['livre_id'] ?>"><?= e($emprunt['livre_titre']) ?></a></td>
                            <td data-label="<?= e(t('admin.emprunt.emprunte_le')) ?>"><?= e(date_courte($emprunt['emprunte_le'])) ?></td>
                            <td data-label="<?= e(t('admin.emprunt.statut')) ?>"><span class="badge <?= $classeStatut($emprunt['statut']) ?>"><?= e(t('admin.emprunt.statut_' . $emprunt['statut'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="actions">
            <a class="bouton" href="/livres/nouveau"><?= e(t('commun.menu.nouveau_livre')) ?></a>
        </div>
        <p class="source"><?= e(t('dashboard.source', ['date' => date_courte($auteur['calcule_le'], true), 'source' => t('dashboard.source_direct')])) ?></p>
    </section>
<?php endif; ?>
