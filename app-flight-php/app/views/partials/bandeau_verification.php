<?php
/**
 * Bandeau « Confirmez votre adresse e-mail » (A-04), affiché par le layout tant que l'e-mail n'est pas vérifié.
 */

use app\services\Auth;

$utilisateur = Auth::user();
if ($utilisateur === null || $utilisateur['email_verifie_le'] !== null) {
    return;
}
?>
<div class="alerte alerte-attention bandeau-verification" role="status">
    <p><?= e(t('auth.verification.bandeau', ['email' => $utilisateur['email']])) ?></p>
    <form method="post" action="/verifier-email/renvoyer" class="form-anti-double">
        <?= csrf_field() ?>
        <button type="submit" class="bouton bouton-secondaire"><?= e(t('auth.verification.renvoyer')) ?></button>
    </form>
</div>
