<?php
/**
 * Formulaire de connexion (A-02). Rendu dans le layout par render_page().
 */
?>
<form method="post" action="/connexion" class="formulaire form-anti-double">
    <?= csrf_field() ?>

    <div class="champ">
        <label for="email"><?= e(t('auth.champ.email')) ?></label>
        <input id="email" name="email" type="email" required autocomplete="email" autofocus
               value="<?= e(old('email')) ?>">
    </div>

    <div class="champ">
        <label for="mot_de_passe"><?= e(t('auth.champ.mot_de_passe')) ?></label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" required autocomplete="current-password">
    </div>

    <div class="actions">
        <button type="submit" class="bouton bouton-principal"><?= e(t('auth.connexion.bouton')) ?></button>
    </div>

    <p><a href="/mot-de-passe-oublie"><?= e(t('auth.connexion.oubli')) ?></a></p>
    <p><?= e(t('auth.connexion.pas_de_compte')) ?> <a href="/inscription"><?= e(t('auth.inscription.titre')) ?></a></p>
</form>
