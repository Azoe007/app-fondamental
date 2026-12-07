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
    <title><?= e($titre) ?> — <?= e(t('commun.app_nom')) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/js/formulaire.js" defer></script>
</head>
<body>
    <a class="lien-evitement" href="#contenu"><?= e(t('commun.aller_contenu')) ?></a>

    <header class="entete">
        <a class="entete-logo" href="/"><?= e(t('commun.app_nom')) ?></a>
        <?php Flight::render('partials/menu'); ?>
    </header>

    <main id="contenu" class="principal" tabindex="-1">
        <?php Flight::render('partials/fil_ariane', ['filAriane' => $filAriane]); ?>
        <?php Flight::render('partials/bandeau_verification'); ?>
        <?php Flight::render('partials/flash'); ?>

        <h1><?= e($titre) ?></h1>

        <?= $contenu /* déjà échappé dans la vue */ ?>
    </main>

    <footer class="pied">
        <p><?= e(t('commun.pied')) ?></p>
    </footer>
</body>
</html>
