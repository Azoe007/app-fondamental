<?php
/**
 * Envoyé au titulaire d'une adresse quand quelqu'un tente de s'inscrire avec (A-01) : l'inscription répond comme
 * d'habitude, pour ne pas révéler que le compte existe. Envoyé par Mailer.
 * Les messageries ignorent les feuilles de style externes : les styles sont donc écrits dans les balises (seule exception
 * à la règle « pas de CSS dans les vues »).
 *
 * @var string $prenom
 * @var string $lienConnexion
 * @var string $lienOubli
 */
?>
<!DOCTYPE html>
<html lang="<?= e(langue_courante()) ?>">
<body style="margin:0;padding:24px;background:#F3F4F1;font-family:Arial,Helvetica,sans-serif;color:#1A2120;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:8px;padding:24px;">
        <p style="font-size:18px;font-weight:bold;margin-top:0;"><?= e(t('commun.app_nom')) ?></p>
        <p><?= e(t('auth.verification.mail_bonjour', ['prenom' => $prenom])) ?></p>
        <p><?= e(t('auth.inscription.existant_texte')) ?></p>
        <p style="text-align:center;margin:28px 0;">
            <a href="<?= e($lienConnexion) ?>" style="background:#1F5C4D;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;font-weight:bold;">
                <?= e(t('auth.inscription.existant_connexion')) ?>
            </a>
        </p>
        <p style="font-size:13px;color:#5C6863;"><?= e(t('auth.inscription.existant_oubli')) ?><br>
            <a href="<?= e($lienOubli) ?>" style="color:#1F5C4D;word-break:break-all;"><?= e($lienOubli) ?></a></p>
        <p style="font-size:13px;color:#5C6863;"><?= e(t('auth.inscription.existant_ignorer')) ?></p>
    </div>
</body>
</html>
