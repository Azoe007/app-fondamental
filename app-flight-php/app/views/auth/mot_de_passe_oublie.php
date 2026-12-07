<?php
/**
 * Demande de réinitialisation du mot de passe (A-05). Rendu dans le layout par render_page().
 */
?>
<p><?= e(t('auth.oubli.intro')) ?></p>

<form method="post" action="/mot-de-passe-oublie" class="formulaire form-anti-double" novalidate>
    <?= csrf_field() ?>

    <div class="champ">
        <label for="email"><?= e(t('auth.champ.email')) ?></label>
        <input id="email" name="email" type="email" required autocomplete="email" autofocus
               value="<?= e(old('email')) ?>"
               <?= erreur('email') !== null ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
        <?php if (erreur('email') !== null): ?>
            <p class="champ-erreur" id="erreur-email"><?= e(erreur('email')) ?></p>
        <?php endif; ?>
    </div>

    <div class="actions">
        <button type="submit" class="bouton bouton-principal"><?= e(t('auth.oubli.bouton')) ?></button>
        <a href="/connexion" class="bouton bouton-secondaire"><?= e(t('auth.annuler')) ?></a>
    </div>
</form>
