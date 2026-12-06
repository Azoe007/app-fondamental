<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Test formulaire</title>
</head>
<body>
    <?php Flight::render('partials/flash'); ?>

    <form method="post" action="/test-formulaire">
        <?= csrf_field() ?>

        <label for="nom">Nom</label>
        <input id="nom" name="nom" value="<?= htmlspecialchars(old('nom'), ENT_QUOTES, 'UTF-8') ?>">
        <?php if (erreur('nom') !== null): ?>
            <p class="erreur-champ"><?= htmlspecialchars(erreur('nom'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <button type="submit">Envoyer</button>
    </form>
</body>
</html>
