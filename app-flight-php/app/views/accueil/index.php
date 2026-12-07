<?php
/**
 * Accueil (N-01) : accessible à tous, mène au catalogue et à la connexion.
 *
 * @var array $derniers derniers livres publiés
 */

use app\services\Auth;
?>
<p class="introduction"><?= e(t('commun.accueil.intro')) ?></p>

<form method="get" action="/livres" class="recherche-rapide" role="search">
    <label for="accueil-q"><?= e(t('commun.accueil.recherche')) ?></label>
    <input type="search" id="accueil-q" name="q" maxlength="100" placeholder="<?= e(t('livres.filtre.q_aide')) ?>">
    <button type="submit" class="bouton"><?= e(t('livres.filtre.rechercher')) ?></button>
</form>

<div class="actions">
    <a class="bouton" href="/livres"><?= e(t('commun.accueil.voir_catalogue')) ?></a>
    <?php if (Auth::check()): ?>
        <a class="bouton bouton-secondaire" href="/tableau-de-bord"><?= e(t('commun.menu.tableau_de_bord')) ?></a>
    <?php else: ?>
        <a class="bouton bouton-secondaire" href="/connexion"><?= e(t('commun.menu.connexion')) ?></a>
        <a class="bouton bouton-secondaire" href="/inscription"><?= e(t('commun.menu.inscription')) ?></a>
    <?php endif; ?>
</div>

<section aria-labelledby="titre-derniers">
    <h2 id="titre-derniers"><?= e(t('commun.accueil.derniers')) ?></h2>
    <?php if ($derniers === []): ?>
        <?php Flight::render('partials/etat_vide', [
            'titre' => t('livres.vide.titre'),
            'texte' => t('commun.accueil.aucun_livre'),
        ]); ?>
    <?php else: ?>
        <ul class="cartes">
            <?php foreach ($derniers as $livre): ?>
                <li class="carte">
                    <h3 class="carte-titre"><a href="/livres/<?= (int) $livre['id'] ?>"><?= e($livre['titre']) ?></a></h3>
                    <p class="carte-texte"><?= e($livre['auteur_nom']) ?> · <?= e($livre['categorie']) ?></p>
                    <p>
                        <?php if ((int) $livre['disponibles'] > 0): ?>
                            <span class="badge badge-succes"><?= e(t('livres.dispo.oui', ['n' => $livre['disponibles'], 'total' => $livre['nb_exemplaires']])) ?></span>
                        <?php else: ?>
                            <span class="badge badge-attention"><?= e(t('livres.dispo.non')) ?></span>
                        <?php endif; ?>
                    </p>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
