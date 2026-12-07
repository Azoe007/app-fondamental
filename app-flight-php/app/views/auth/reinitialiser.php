<?php
/**
 * Choix du nouveau mot de passe (A-05), depuis le lien reçu par e-mail.
 *
 * @var string $jeton
 */
?>
<form method="post" action="/reinitialiser/<?= e($jeton) ?>" class="formulaire form-anti-double" novalidate>
    <?= csrf_field() ?>

    <div class="champ">
        <label for="mot_de_passe"><?= e(t('auth.champ.mot_de_passe')) ?></label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" required minlength="8" maxlength="72"
               autocomplete="new-password" autofocus
               aria-describedby="aide-mot-de-passe<?= erreur('mot_de_passe') !== null ? ' erreur-mot_de_passe' : '' ?>"
               <?= erreur('mot_de_passe') !== null ? 'aria-invalid="true"' : '' ?>>
        <p class="champ-aide" id="aide-mot-de-passe"><?= e(t('auth.champ.mot_de_passe_aide')) ?></p>
        <?php if (erreur('mot_de_passe') !== null): ?>
            <p class="champ-erreur" id="erreur-mot_de_passe"><?= e(erreur('mot_de_passe')) ?></p>
        <?php endif; ?>
    </div>

    <div class="champ">
        <label for="mot_de_passe_confirmation"><?= e(t('auth.champ.confirmation')) ?></label>
        <input id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" type="password" required
               autocomplete="new-password">
    </div>

    <div class="actions">
        <button type="submit" class="bouton bouton-principal"><?= e(t('auth.reinitialisation.bouton')) ?></button>
    </div>
</form>
