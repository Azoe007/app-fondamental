<?php
/**
 * Profil (P-01, P-02, P-03) : trois formulaires indépendants, chacun avec son bouton.
 *
 * @var array $utilisateur le compte connecté (Auth::user())
 */

$champ = function (string $nom, string $libelle, string $type, string $valeur = '', string $autocomplete = '', ?string $aide = null): void {
    $erreur = erreur($nom);
    $decrit = trim(($aide !== null ? "aide-$nom " : '') . ($erreur !== null ? "erreur-$nom" : ''));
    ?>
    <div class="champ">
        <label for="<?= e($nom) ?>"><?= e($libelle) ?></label>
        <input id="<?= e($nom) ?>" name="<?= e($nom) ?>" type="<?= e($type) ?>" value="<?= e($valeur) ?>"
               <?= $autocomplete !== '' ? 'autocomplete="' . e($autocomplete) . '"' : '' ?>
               <?= $decrit !== '' ? 'aria-describedby="' . e($decrit) . '"' : '' ?>
               <?= $erreur !== null ? 'aria-invalid="true"' : '' ?>>
        <?php if ($aide !== null): ?><p class="champ-aide" id="aide-<?= e($nom) ?>"><?= e($aide) ?></p><?php endif; ?>
        <?php if ($erreur !== null): ?><p class="champ-erreur" id="erreur-<?= e($nom) ?>"><?= e($erreur) ?></p><?php endif; ?>
    </div>
    <?php
};
?>
<p><?= e(t('profil.intro')) ?> <a href="/parametres"><?= e(t('profil.lien_parametres')) ?></a></p>

<div class="grille-sections">
    <section aria-labelledby="titre-infos">
        <h2 id="titre-infos"><?= e(t('profil.infos')) ?></h2>
        <dl class="fiche-infos">
            <dt><?= e(t('auth.champ.email')) ?></dt>
            <dd><?= e($utilisateur['email']) ?></dd>
            <dt><?= e(t('profil.role')) ?></dt>
            <dd><?= e(t('commun.role.' . $utilisateur['role'])) ?> <span class="aide">(<?= e(t('profil.role_aide')) ?>)</span></dd>
        </dl>
        <form method="post" action="/profil" class="formulaire form-anti-double" novalidate>
            <?= csrf_field() ?>
            <?php $champ('prenom', t('auth.champ.prenom'), 'text', old('prenom', $utilisateur['prenom']), 'given-name'); ?>
            <?php $champ('nom', t('auth.champ.nom'), 'text', old('nom', $utilisateur['nom']), 'family-name'); ?>
            <div class="actions">
                <button type="submit" class="bouton bouton-principal"><?= e(t('profil.enregistrer')) ?></button>
            </div>
        </form>
    </section>

    <section aria-labelledby="titre-mdp" id="mot-de-passe">
        <h2 id="titre-mdp"><?= e(t('profil.mdp')) ?></h2>
        <form method="post" action="/profil/mot-de-passe" class="formulaire form-anti-double" novalidate>
            <?= csrf_field() ?>
            <?php $champ('mot_de_passe_actuel', t('profil.champ.actuel'), 'password', '', 'current-password'); ?>
            <?php $champ('mot_de_passe', t('profil.champ.nouveau'), 'password', '', 'new-password', t('auth.champ.mot_de_passe_aide')); ?>
            <?php $champ('mot_de_passe_confirmation', t('auth.champ.confirmation'), 'password', '', 'new-password'); ?>
            <p class="aide"><?= e(t('profil.mdp_aide')) ?></p>
            <div class="actions">
                <button type="submit" class="bouton bouton-principal"><?= e(t('profil.mdp_bouton')) ?></button>
            </div>
        </form>
    </section>

    <section aria-labelledby="titre-email" id="email">
        <h2 id="titre-email"><?= e(t('profil.email')) ?></h2>
        <form method="post" action="/profil/email" class="formulaire form-anti-double" novalidate>
            <?= csrf_field() ?>
            <?php $champ('nouvel_email', t('profil.champ.nouvel_email'), 'email', old('nouvel_email'), 'email'); ?>
            <?php $champ('mot_de_passe_email', t('profil.champ.actuel'), 'password', '', 'current-password'); ?>
            <p class="aide"><?= e(t('profil.email_aide')) ?></p>
            <div class="actions">
                <button type="submit" class="bouton bouton-principal"><?= e(t('profil.email_bouton')) ?></button>
            </div>
        </form>
    </section>
</div>
