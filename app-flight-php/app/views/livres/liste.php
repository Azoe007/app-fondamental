<?php
/**
 * Catalogue (L-01). Tout l'état est dans l'URL : F5, retour arrière et partage gardent la même liste.
 * Sans JavaScript, le formulaire fonctionne normalement (GET /livres) ; avec, recherche.js (L-02)
 * met à jour la zone #resultats sans recharger la page.
 *
 * @var array                   $livres
 * @var \app\services\Paginator $paginator
 * @var array                   $filtres
 * @var string                  $tri
 * @var string                  $ordre
 * @var array                   $categories
 * @var array|null              $annulation livre que l'on vient de supprimer (bouton « Annuler »)
 */

use app\services\Auth;

$filtreActif = $filtres['q'] !== '' || $filtres['categorie'] !== null || $filtres['auteur'] !== null
    || $filtres['dispo'] || $filtres['epuise'] || isset($filtres['statut']);
?>
<?php if ($annulation !== null): ?>
    <form method="post" action="/livres/<?= (int) $annulation['id'] ?>/annuler-suppression" class="annulation">
        <?= csrf_field() ?>
        <p><?= e(t('livres.annulation.texte', ['titre' => $annulation['titre']])) ?></p>
        <button type="submit" class="bouton bouton-secondaire"><?= e(t('livres.annulation.bouton')) ?></button>
    </form>
<?php endif; ?>

<form method="get" action="/livres" class="filtres" role="search" id="form-catalogue"
      data-recherche-url="/livres/recherche">
    <div class="champ">
        <label for="q"><?= e(t('livres.filtre.q')) ?></label>
        <input type="search" id="q" name="q" value="<?= e($filtres['q']) ?>" maxlength="100"
               placeholder="<?= e(t('livres.filtre.q_aide')) ?>" autocomplete="off">
    </div>

    <div class="champ">
        <label for="categorie"><?= e(t('livres.filtre.categorie')) ?></label>
        <select id="categorie" name="categorie">
            <option value=""><?= e(t('livres.filtre.toutes')) ?></option>
            <?php foreach ($categories as $categorie): ?>
                <option value="<?= (int) $categorie['id'] ?>"<?= $filtres['categorie'] === (int) $categorie['id'] ? ' selected' : '' ?>>
                    <?= e($categorie['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php if (Auth::est('auteur', 'admin')): ?>
        <div class="champ">
            <label for="statut"><?= e(t('livres.filtre.statut')) ?></label>
            <select id="statut" name="statut">
                <option value=""><?= e(t('livres.filtre.tous')) ?></option>
                <option value="publie"<?= ($filtres['statut'] ?? '') === 'publie' ? ' selected' : '' ?>><?= e(t('livres.statut.publie')) ?></option>
                <option value="brouillon"<?= ($filtres['statut'] ?? '') === 'brouillon' ? ' selected' : '' ?>><?= e(t('livres.statut.brouillon')) ?></option>
            </select>
        </div>
    <?php endif; ?>

    <div class="champ">
        <label for="dispo"><?= e(t('livres.col.disponibilite')) ?></label>
        <select id="dispo" name="dispo">
            <option value=""><?= e(t('livres.filtre.tous')) ?></option>
            <option value="1"<?= $filtres['dispo'] ? ' selected' : '' ?>><?= e(t('livres.filtre.dispo')) ?></option>
            <option value="0"<?= $filtres['epuise'] ? ' selected' : '' ?>><?= e(t('livres.filtre.epuises')) ?></option>
        </select>
    </div>

    <?php if ($filtres['auteur'] !== null): ?>
        <input type="hidden" name="auteur" value="<?= (int) $filtres['auteur'] ?>">
    <?php endif; ?>
    <?php if ($tri !== 'titre' || $ordre !== 'asc'): ?>
        <input type="hidden" name="tri" value="<?= e($tri) ?>">
        <input type="hidden" name="ordre" value="<?= e($ordre) ?>">
    <?php endif; ?>

    <div class="actions">
        <button type="submit" class="bouton"><?= e(t('livres.filtre.rechercher')) ?></button>
        <?php if ($filtreActif): ?>
            <a href="/livres" class="bouton bouton-secondaire"><?= e(t('livres.filtre.reinitialiser')) ?></a>
        <?php endif; ?>
    </div>
</form>

<p class="recherche-etat" id="recherche-etat" role="status" aria-live="polite"></p>

<div id="resultats">
    <?php Flight::render('livres/_resultats', compact('livres', 'paginator', 'filtres', 'tri', 'ordre')); ?>
</div>

<script src="/assets/js/recherche.js" defer></script>
