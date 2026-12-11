<?php
/**
 * Gabarit commun à toutes les pages (I-05). Appelé par render_page().
 *
 * @var string $titre     titre de la page (déjà traduit)
 * @var array  $filAriane ['Libellé' => url|null, ...] après « Accueil »
 * @var string $contenu   HTML de la vue, rendu par render_page()
 */
?>
<!DOCTYPE html>
<html lang="<?= e(langue_courante()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= e($titre) ?> — <?= e(t('commun.app_nom')) ?></title>
    <!-- Sans defer : applique le thème choisi avant l'affichage (pas de flash de mauvais thème) -->
    <script src="/assets/js/theme.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400..700;1,6..72,400&family=Hanken+Grotesk:wght@400..700&display=swap">
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/js/formulaire.js" defer></script>
</head>
<body>
    <a class="lien-evitement" href="#contenu"><?= e(t('commun.aller_contenu')) ?></a>

    <header class="entete">
        <div class="entete-barre">
            <a class="entete-logo" href="/"><span class="entete-logo-marque" aria-hidden="true"></span><?= e(t('commun.app_nom')) ?></a>
            <button type="button" class="bascule-theme" hidden
                    aria-label="<?= e(t('commun.theme.basculer')) ?>"
                    data-libelle-sombre="<?= e(t('commun.theme.vers_sombre')) ?>"
                    data-libelle-clair="<?= e(t('commun.theme.vers_clair')) ?>">
                <span class="bascule-theme-icone" aria-hidden="true"></span>
            </button>
            <button type="button" class="bouton-menu" hidden aria-expanded="false" aria-controls="entete-panneau">
                <span class="bouton-menu-icone" aria-hidden="true"></span><?= e(t('commun.navigation.menu')) ?>
            </button>
        </div>
        <div class="entete-panneau" id="entete-panneau">
            <?php Flight::render('partials/menu'); ?>
        </div>
    </header>

    <main id="contenu" class="principal" tabindex="-1">
        <?php Flight::render('partials/fil_ariane', ['filAriane' => $filAriane]); ?>
        <?php Flight::render('partials/bandeau_verification'); ?>
        <?php Flight::render('partials/flash'); ?>
        <?php Flight::render('partials/hors_ligne'); ?>

        <h1><?= e($titre) ?></h1>

        <?= $contenu /* déjà échappé dans la vue */ ?>
    </main>

    <footer class="pied">
        <p><?= e(t('commun.pied')) ?></p>
    </footer>
</body>
</html>
