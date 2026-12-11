<?php
/**
 * Journal des actions (règle métier 7) : qui a fait quoi, quand, avec filtres et pagination.
 *
 * @var array                   $lignes   lignes de Journal::lister()
 * @var \app\services\Paginator $paginator
 * @var array                   $filtres  entite, action, q, du, au
 * @var string[]                $actions  actions présentes dans le journal
 */

use app\services\Journal;

$filtreActif = $filtres['entite'] !== null || $filtres['action'] !== null || $filtres['q'] !== ''
    || $filtres['du'] !== null || $filtres['au'] !== null;

/** Lien vers l'élément concerné (null si la page n'existe plus ou n'existe pas). */
$lienElement = function (array $ligne): ?string {
    if ($ligne['entite_id'] === null) {
        return null;
    }
    $id = (int) $ligne['entite_id'];

    return match ($ligne['entite']) {
        'livre' => $ligne['action'] === 'supprimer_definitivement' ? null : "/livres/$id",
        'utilisateur' => "/admin/utilisateurs/$id",
        'categorie' => $ligne['action'] === 'supprimer' ? null : "/admin/categories/$id/modifier",
        'demande' => "/demandes/$id",
        default => null,
    };
};

/** Détails lisibles : champs modifiés, ancien → nouveau. Jamais de donnée sensible (voir Journal::log). */
$texteDetails = function (array $details): string {
    $morceaux = [];
    if (!empty($details['champs']) && is_array($details['champs'])) {
        $morceaux[] = t('admin.journal.champs', ['champs' => implode(', ', $details['champs'])]);
    }
    if (isset($details['avant'], $details['apres']) && is_scalar($details['avant']) && is_scalar($details['apres'])) {
        $morceaux[] = $details['avant'] . ' → ' . $details['apres'];
    }
    if (!empty($details['annulation'])) {
        $morceaux[] = t('admin.journal.annulation');
    }
    if (isset($details['raison']) && is_string($details['raison'])) {
        $morceaux[] = t('admin.journal.raison.' . $details['raison']);
    }
    if (isset($details['ip']) && is_string($details['ip'])) {
        $morceaux[] = t('admin.journal.ip', ['ip' => $details['ip']]);
    }
    if (isset($details['de'], $details['vers']) && is_string($details['de']) && is_string($details['vers'])) {
        // Mêmes noms que les onglets de la bibliothèque (À préparer, Au comptoir…)
        $nomAdmin = fn (string $statut) => t('demandes.statut_admin.' . (['envoyee' => 'a_preparer', 'prete' => 'comptoir'][$statut] ?? $statut));
        $morceaux[] = $nomAdmin($details['de']) . ' → ' . $nomAdmin($details['vers']);
    }
    if (!empty($details['livres']) && is_int($details['livres'])) {
        $morceaux[] = t('admin.journal.nb_livres', ['n' => $details['livres']]);
    }

    return implode(' · ', $morceaux);
};
?>
<p class="aide"><?= e(t('admin.journal.intro')) ?></p>

<form method="get" action="/admin/journal" class="filtres" role="search">
    <div class="champ">
        <label for="q"><?= e(t('admin.journal.filtre_q')) ?></label>
        <input type="search" id="q" name="q" value="<?= e($filtres['q']) ?>" maxlength="100">
    </div>
    <div class="champ">
        <label for="entite"><?= e(t('admin.journal.col_element')) ?></label>
        <select id="entite" name="entite">
            <option value=""><?= e(t('livres.filtre.tous')) ?></option>
            <?php foreach (Journal::ENTITES as $entite): ?>
                <option value="<?= e($entite) ?>"<?= $filtres['entite'] === $entite ? ' selected' : '' ?>><?= e(t('admin.journal.entite.' . $entite)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="champ">
        <label for="action"><?= e(t('admin.journal.col_action')) ?></label>
        <select id="action" name="action">
            <option value=""><?= e(t('livres.filtre.tous')) ?></option>
            <?php foreach ($actions as $action): ?>
                <option value="<?= e($action) ?>"<?= $filtres['action'] === $action ? ' selected' : '' ?>><?= e(t('admin.journal.action.' . $action)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="champ">
        <label for="du"><?= e(t('admin.journal.filtre_du')) ?></label>
        <input type="date" id="du" name="du" value="<?= e($filtres['du'] ?? '') ?>">
    </div>
    <div class="champ">
        <label for="au"><?= e(t('admin.journal.filtre_au')) ?></label>
        <input type="date" id="au" name="au" value="<?= e($filtres['au'] ?? '') ?>">
    </div>
    <div class="actions">
        <button type="submit" class="bouton"><?= e(t('livres.filtre.rechercher')) ?></button>
        <?php if ($filtreActif): ?>
            <a href="/admin/journal" class="bouton bouton-secondaire"><?= e(t('livres.filtre.reinitialiser')) ?></a>
        <?php endif; ?>
    </div>
</form>

<?php if ($lignes === []): ?>
    <?php Flight::render('partials/etat_vide', [
        'titre' => t('admin.journal.vide'),
        'texte' => t('admin.journal.vide_texte'),
        'action' => $filtreActif ? ['libelle' => t('livres.filtre.reinitialiser'), 'url' => '/admin/journal'] : null,
    ]); ?>
<?php else: ?>
    <div class="tableau-conteneur">
        <table class="tableau tableau-cartes">
            <caption class="visuellement-cache"><?= e(t('admin.journal.titre')) ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= e(t('admin.journal.col_date')) ?></th>
                    <th scope="col"><?= e(t('admin.journal.col_qui')) ?></th>
                    <th scope="col"><?= e(t('admin.journal.col_action')) ?></th>
                    <th scope="col"><?= e(t('admin.journal.col_element')) ?></th>
                    <th scope="col"><?= e(t('admin.journal.col_details')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                    <?php
                    $nomElement = $ligne['entite_id'] === null
                        ? t('admin.journal.element_sans_id', ['entite' => t('admin.journal.entite.' . $ligne['entite'])])
                        : t('admin.journal.element', [
                            'entite' => t('admin.journal.entite.' . $ligne['entite']),
                            'id' => (int) $ligne['entite_id'],
                        ]);
                    $titreElement = $ligne['details']['titre'] ?? $ligne['details']['nom'] ?? null;
                    $lien = $lienElement($ligne);
                    ?>
                    <tr>
                        <td data-label="<?= e(t('admin.journal.col_date')) ?>">
                            <time datetime="<?= e(str_replace(' ', 'T', $ligne['cree_le']) . 'Z') ?>"><?= e(date_courte($ligne['cree_le'], true)) ?></time>
                        </td>
                        <td data-label="<?= e(t('admin.journal.col_qui')) ?>">
                            <?php if ($ligne['utilisateur'] !== null): ?>
                                <a href="/admin/utilisateurs/<?= (int) $ligne['utilisateur_id'] ?>"><?= e($ligne['utilisateur']) ?></a>
                            <?php else: ?>
                                <?= e(t('admin.journal.systeme')) ?>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= e(t('admin.journal.col_action')) ?>"><?= e(t('admin.journal.action.' . $ligne['action'])) ?></td>
                        <td data-label="<?= e(t('admin.journal.col_element')) ?>">
                            <?php if ($lien !== null): ?>
                                <a href="<?= e($lien) ?>"><?= e($nomElement) ?></a>
                            <?php else: ?>
                                <?= e($nomElement) ?>
                            <?php endif; ?>
                            <?php if (is_string($titreElement) && $titreElement !== ''): ?>
                                <br><span class="aide"><?= e(t('admin.journal.nom_element', ['nom' => $titreElement])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= e(t('admin.journal.col_details')) ?>"><?= e($texteDetails($ligne['details'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php Flight::render('partials/pagination', ['paginator' => $paginator]); ?>
