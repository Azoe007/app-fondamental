<?php
/**
 * Information envoyée à l'ANCIENNE adresse lors d'une demande de changement (P-03), envoyé par Mailer.
 * Les messageries ignorent les feuilles de style externes : les styles sont donc écrits dans les balises (seule exception
 * à la règle « pas de CSS dans les vues »).
 *
 * @var string $prenom
 * @var string $nouvel
 */
?>
<!DOCTYPE html>
<html lang="<?= e(langue_courante()) ?>">
<body style="margin:0;padding:24px;background:#F3F4F1;font-family:Arial,Helvetica,sans-serif;color:#1A2120;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:8px;padding:24px;">
        <p style="font-size:18px;font-weight:bold;margin-top:0;"><?= e(t('commun.app_nom')) ?></p>
        <p><?= e(t('auth.verification.mail_bonjour', ['prenom' => $prenom])) ?></p>
        <p><?= e(t('profil.email_info_texte', ['email' => $nouvel])) ?></p>
        <p style="font-size:13px;color:#5C6863;"><?= e(t('profil.email_info_alerte')) ?></p>
    </div>
</body>
</html>
