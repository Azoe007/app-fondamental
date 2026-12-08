<?php
/**
 * Formulaire d'inscription (A-01). Rendu dans le layout par render_page().
 */
?>
<?php if (erreurs() !== []): ?>
    <div class="recapitulatif-erreurs" role="alert" tabindex="-1">
        <p><?= e(t('auth.inscription.recapitulatif')) ?></p>
        <ul>
            <?php foreach (erreurs() as $champ => $message): ?>
                <li><a href="#<?= e($champ) ?>"><?= e($message) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="/inscription" class="formulaire form-anti-double" novalidate>
    <?= csrf_field() ?>

    <div class="champ">
        <label for="prenom"><?= e(t('auth.champ.prenom')) ?></label>
        <input id="prenom" name="prenom" type="text" required maxlength="100" autocomplete="given-name"
               value="<?= e(old('prenom')) ?>"
               <?= erreur('prenom') !== null ? 'aria-invalid="true" aria-describedby="erreur-prenom"' : '' ?>>
        <?php if (erreur('prenom') !== null): ?>
            <p class="champ-erreur" id="erreur-prenom"><?= e(erreur('prenom')) ?></p>
        <?php endif; ?>
    </div>

    <div class="champ">
        <label for="nom"><?= e(t('auth.champ.nom')) ?></label>
        <input id="nom" name="nom" type="text" required maxlength="100" autocomplete="family-name"
               value="<?= e(old('nom')) ?>"
               <?= erreur('nom') !== null ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
        <?php if (erreur('nom') !== null): ?>
            <p class="champ-erreur" id="erreur-nom"><?= e(erreur('nom')) ?></p>
        <?php endif; ?>
    </div>

    <div class="champ">
        <label for="email"><?= e(t('auth.champ.email')) ?></label>
        <input id="email" name="email" type="email" required maxlength="190" autocomplete="email"
               value="<?= e(old('email')) ?>"
               <?= erreur('email') !== null ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
        <?php if (erreur('email') !== null): ?>
            <p class="champ-erreur" id="erreur-email"><?= e(erreur('email')) ?></p>
        <?php endif; ?>
    </div>

    <div class="champ">
        <label for="mot_de_passe"><?= e(t('auth.champ.mot_de_passe')) ?></label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" required minlength="8" maxlength="72"
               autocomplete="new-password" aria-describedby="aide-mot-de-passe<?= erreur('mot_de_passe') !== null ? ' erreur-mot_de_passe' : '' ?>"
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
        <button type="submit" class="bouton bouton-principal"><?= e(t('auth.inscription.bouton')) ?></button>
        <a href="/" class="bouton bouton-secondaire"><?= e(t('auth.annuler')) ?></a>
    </div>

    <p><?= e(t('auth.inscription.deja_compte')) ?> <a href="/connexion"><?= e(t('auth.connexion.titre')) ?></a></p>
</form>
