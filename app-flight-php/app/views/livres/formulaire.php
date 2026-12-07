<?php
/**
 * Formulaire livre : création et modification dans la même vue (F-01).
 * Validation serveur (LivreController::valider) ; les attributs HTML ne sont qu'un confort.
 *
 * @var array|null $livre      null = création
 * @var array      $valeurs    valeurs par défaut (livre existant ou défauts de création)
 * @var array      $categories
 * @var array      $auteurs    rempli seulement pour l'admin (choix de l'auteur)
 * @var string     $urlAnnuler
 */

use app\services\Auth;

$erreurs = formulaire_precedent()['erreurs'];
$val = fn (string $champ): string => old($champ, (string) ($valeurs[$champ] ?? ''));
// Attributs d'accessibilité d'un champ en erreur
$aria = fn (string $champ): string => erreur($champ) !== null
    ? ' aria-invalid="true" aria-describedby="erreur-' . $champ . '"'
    : '';
$messageErreur = function (string $champ): void {
    if (erreur($champ) !== null) {
        echo '<p class="erreur-champ" id="erreur-' . e($champ) . '">' . e(erreur($champ)) . '</p>';
    }
};
$action = $livre === null ? '/livres' : '/livres/' . (int) $livre['id'];
$anneeMax = (int) gmdate('Y');
?>
<?php if ($erreurs !== []): ?>
    <div class="recapitulatif-erreurs" role="alert" tabindex="-1">
        <p><strong><?= e(t('livres.form.erreurs', ['n' => count($erreurs)])) ?></strong></p>
        <ul>
            <?php foreach ($erreurs as $champ => $message): ?>
                <li><a href="#<?= e($champ) ?>"><?= e($message) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<p class="aide"><?= e(t('livres.form.obligatoires')) ?></p>

<form method="post" action="<?= e($action) ?>" class="formulaire form-anti-double" novalidate>
    <?= csrf_field() ?>

    <fieldset>
        <legend><?= e(t('livres.form.section_infos')) ?></legend>

        <div class="champ">
            <label for="titre"><?= e(t('livres.champ.titre')) ?> <span aria-hidden="true">*</span></label>
            <input type="text" id="titre" name="titre" value="<?= e($val('titre')) ?>" required maxlength="200"<?= $aria('titre') ?>>
            <?php $messageErreur('titre'); ?>
        </div>

        <div class="champ">
            <label for="isbn"><?= e(t('livres.champ.isbn')) ?></label>
            <input type="text" id="isbn" name="isbn" value="<?= e($val('isbn')) ?>" inputmode="numeric" maxlength="17"
                   aria-describedby="aide-isbn<?= erreur('isbn') !== null ? ' erreur-isbn' : '' ?>"<?= erreur('isbn') !== null ? ' aria-invalid="true"' : '' ?>>
            <p class="aide" id="aide-isbn"><?= e(t('livres.form.aide_isbn')) ?></p>
            <?php $messageErreur('isbn'); ?>
        </div>

        <div class="champ">
            <label for="annee"><?= e(t('livres.champ.annee')) ?></label>
            <input type="number" id="annee" name="annee" value="<?= e($val('annee')) ?>" min="0" max="<?= $anneeMax ?>" step="1"<?= $aria('annee') ?>>
            <?php $messageErreur('annee'); ?>
        </div>

        <div class="champ">
            <label for="resume"><?= e(t('livres.champ.resume')) ?></label>
            <textarea id="resume" name="resume" rows="5" maxlength="5000"<?= $aria('resume') ?>><?= e($val('resume')) ?></textarea>
            <?php $messageErreur('resume'); ?>
        </div>
    </fieldset>

    <fieldset>
        <legend><?= e(t('livres.form.section_classement')) ?></legend>

        <div class="champ">
            <label for="categorie_id"><?= e(t('livres.champ.categorie')) ?> <span aria-hidden="true">*</span></label>
            <select id="categorie_id" name="categorie_id" required<?= $aria('categorie_id') ?>>
                <option value=""><?= e(t('livres.form.choisir')) ?></option>
                <?php foreach ($categories as $categorie): ?>
                    <option value="<?= (int) $categorie['id'] ?>"<?= $val('categorie_id') === (string) $categorie['id'] ? ' selected' : '' ?>>
                        <?= e($categorie['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php $messageErreur('categorie_id'); ?>
        </div>

        <?php if (Auth::est('admin')): ?>
            <div class="champ">
                <label for="auteur_id"><?= e(t('livres.champ.auteur')) ?> <span aria-hidden="true">*</span></label>
                <select id="auteur_id" name="auteur_id" required<?= $aria('auteur_id') ?>>
                    <?php foreach ($auteurs as $auteur): ?>
                        <option value="<?= (int) $auteur['id'] ?>"<?= $val('auteur_id') === (string) $auteur['id'] ? ' selected' : '' ?>>
                            <?= e($auteur['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php $messageErreur('auteur_id'); ?>
            </div>
        <?php endif; ?>

        <fieldset class="champ">
            <legend><?= e(t('livres.champ.statut')) ?> <span aria-hidden="true">*</span></legend>
            <?php foreach (['brouillon', 'publie'] as $statut): ?>
                <div class="champ-case">
                    <input type="radio" id="statut-<?= $statut ?>" name="statut" value="<?= $statut ?>"<?= $val('statut') === $statut ? ' checked' : '' ?>>
                    <label for="statut-<?= $statut ?>"><?= e(t('livres.statut.' . $statut)) ?></label>
                </div>
            <?php endforeach; ?>
            <p class="aide"><?= e(t('livres.form.aide_statut')) ?></p>
            <?php $messageErreur('statut'); ?>
        </fieldset>
    </fieldset>

    <fieldset>
        <legend><?= e(t('livres.form.section_exemplaires')) ?></legend>

        <div class="champ">
            <label for="nb_exemplaires"><?= e(t('livres.champ.nb_exemplaires')) ?> <span aria-hidden="true">*</span></label>
            <input type="number" id="nb_exemplaires" name="nb_exemplaires" value="<?= e($val('nb_exemplaires')) ?>"
                   min="<?= max(1, (int) ($livre['en_cours'] ?? 0)) ?>" max="999" step="1" required<?= $aria('nb_exemplaires') ?>>
            <?php if ($livre !== null && (int) $livre['en_cours'] > 0): ?>
                <p class="aide"><?= e(t('livres.form.aide_empruntes', ['n' => $livre['en_cours']])) ?></p>
            <?php endif; ?>
            <?php $messageErreur('nb_exemplaires'); ?>
        </div>
    </fieldset>

    <div class="actions">
        <button type="submit" class="bouton" data-texte-envoi="<?= e(t('livres.form.envoi')) ?>"><?= e(t('livres.form.enregistrer')) ?></button>
        <a href="<?= e($urlAnnuler) ?>" class="bouton bouton-secondaire"><?= e(t('livres.form.annuler')) ?></a>
    </div>
</form>

