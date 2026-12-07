<?php
/**
 * Paramètres (P-04) : tous les réglages sur une seule page, enregistrés en base.
 *
 * @var array $utilisateur
 * @var array $langues
 * @var array $tailles
 * @var bool  $enregistre
 */

$langue = old('langue', $utilisateur['langue']);
$parPage = old('par_page', (string) $utilisateur['par_page']);
$notif = (int) $utilisateur['notif_email'] === 1;
?>
<?php if ($enregistre): ?>
    <p class="alerte alerte-succes" role="status"><?= e(t('profil.parametres_ok')) ?></p>
<?php endif; ?>

<p><?= e(t('profil.parametres_intro')) ?> <a href="/profil"><?= e(t('profil.lien_profil')) ?></a></p>

<form method="post" action="/parametres" class="formulaire form-anti-double" novalidate>
    <?= csrf_field() ?>

    <div class="champ">
        <label for="langue"><?= e(t('profil.champ.langue')) ?></label>
        <select id="langue" name="langue">
            <?php foreach ($langues as $code): ?>
                <option value="<?= e($code) ?>"<?= $langue === $code ? ' selected' : '' ?>><?= e(t('profil.langue.' . $code)) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (erreur('langue') !== null): ?><p class="champ-erreur"><?= e(erreur('langue')) ?></p><?php endif; ?>
    </div>

    <div class="champ">
        <label for="par_page"><?= e(t('profil.champ.par_page')) ?></label>
        <select id="par_page" name="par_page">
            <?php foreach ($tailles as $taille): ?>
                <option value="<?= e($taille) ?>"<?= $parPage === $taille ? ' selected' : '' ?>><?= e($taille) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (erreur('par_page') !== null): ?><p class="champ-erreur"><?= e(erreur('par_page')) ?></p><?php endif; ?>
    </div>

    <div class="champ champ-case">
        <input id="notif_email" name="notif_email" type="checkbox" value="1"<?= $notif ? ' checked' : '' ?>>
        <label for="notif_email"><?= e(t('profil.champ.notif_email')) ?></label>
        <p class="champ-aide"><?= e(t('profil.notif_aide')) ?></p>
    </div>

    <div class="actions">
        <button type="submit" class="bouton bouton-principal"><?= e(t('profil.enregistrer')) ?></button>
    </div>
</form>
