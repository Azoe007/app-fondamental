<?php
/**
 * E-mail de confirmation d'un changement d'adresse (P-03), envoyé à la NOUVELLE adresse, envoyé par Mailer.
 * Les messageries ignorent les feuilles de style externes : les styles sont donc écrits dans les balises (seule exception
 * à la règle « pas de CSS dans les vues »).
 *
 * @var string $prenom
 * @var string $lien
 * @var int    $heures
 */
?>
<!DOCTYPE html>
<html lang="<?= e(langue_courante()) ?>">
<body style="margin:0;padding:24px;background:#F3F4F1;font-family:Arial,Helvetica,sans-serif;color:#1A2120;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:8px;padding:24px;">
        <p style="font-size:18px;font-weight:bold;margin-top:0;"><?= e(t('commun.app_nom')) ?></p>
        <p><?= e(t('auth.verification.mail_bonjour', ['prenom' => $prenom])) ?></p>
        <p><?= e(t('profil.email_mail_texte', ['heures' => $heures])) ?></p>
        <p style="text-align:center;margin:28px 0;">
            <a href="<?= e($lien) ?>" style="background:#1F5C4D;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;font-weight:bold;">
                <?= e(t('profil.email_mail_bouton')) ?>
            </a>
        </p>
        <p style="font-size:13px;color:#5C6863;"><?= e(t('auth.verification.mail_lien')) ?><br>
            <a href="<?= e($lien) ?>" style="color:#1F5C4D;word-break:break-all;"><?= e($lien) ?></a></p>
        <p style="font-size:13px;color:#5C6863;"><?= e(t('profil.email_mail_ignorer')) ?></p>
    </div>
</body>
</html>
