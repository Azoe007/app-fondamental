<?php
/**
 * Fiche d'une demande d'emprunt (bordereau) : lecteur, livres, emprunts créés, suivi chronologique, actions.
 *
 * @var array    $demande    ligne de DemandeModel::trouver()
 * @var array    $lignes     lignes de DemandeModel::lignes() (une seule requête, pas de N+1)
 * @var array    $historique lignes de DemandeModel::historique(), du plus ancien au plus récent
 * @var string[] $actions    statuts vers lesquels l'utilisateur connecté peut faire passer la demande
 */

use app\services\Auth;

$id = (int) $demande['id'];
$estAdmin = Auth::est('admin');
$estLeLecteur = (int) $demande['utilisateur_id'] === Auth::id();
$badgesEmprunt = ['en_cours' => 'badge-neutre', 'en_retard' => 'badge-retard', 'rendu' => 'badge-succes'];
$messages = ['envoyee' => 'attente', 'prete' => 'prete', 'retiree' => 'retiree', 'annulee' => 'annulee'];
?>
<article class="bordereau" aria-labelledby="titre-bordereau">
    <header class="bordereau-entete">
        <p class="bordereau-type" id="titre-bordereau"><?= e(t('demandes.fiche.bordereau')) ?> · <?= e(t('demandes.numero', ['n' => $id])) ?></p>
        <?php Flight::render('demandes/_badge', ['demande' => $demande, 'vue' => $estLeLecteur ? 'lecteur' : 'admin']); ?>
    </header>

    <?php if (isset($messages[$demande['statut']])): ?>
        <p class="alerte alerte-info bordereau-message">
            <?= e(t('demandes.fiche.' . ($estLeLecteur ? '' : 'admin_') . $messages[$demande['statut']])) ?>
            <?php if ($demande['statut'] === 'retiree' && $estLeLecteur): ?>
                <a href="/mes-emprunts"><?= e(t('demandes.fiche.voir_emprunts')) ?></a>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <dl class="fiche-infos">
        <dt><?= e(t('demandes.fiche.lecteur')) ?></dt>
        <dd>
            <?php if ($estAdmin): ?>
                <a href="/admin/utilisateurs/<?= (int) $demande['utilisateur_id'] ?>"><?= e($demande['lecteur']) ?></a>
                <span class="aide"><?= e($demande['lecteur_email']) ?></span>
            <?php else: ?>
                <?= e($demande['lecteur']) ?>
            <?php endif; ?>
        </dd>
        <dt><?= e(t('demandes.fiche.envoyee_le')) ?></dt>
        <dd><?= e(date_courte($demande['envoyee_le'], true)) ?></dd>
        <dt><?= e(t('demandes.fiche.maj')) ?></dt>
        <dd><?= e(date_courte($demande['maj_le'], true)) ?></dd>
        <dt><?= e(t('demandes.fiche.nb_livres')) ?></dt>
        <dd><?= (int) $demande['nb_livres'] ?></dd>
    </dl>

    <section aria-labelledby="titre-livres-demandes">
        <h2 id="titre-livres-demandes"><?= e(t('demandes.fiche.livres')) ?></h2>
        <div class="tableau-conteneur">
            <table class="tableau tableau-cartes">
                <thead>
                    <tr>
                        <th scope="col"><?= e(t('demandes.col.livre')) ?></th>
                        <th scope="col"><?= e(t('demandes.col.auteur')) ?></th>
                        <th scope="col"><?= e(t('demandes.col.categorie')) ?></th>
                        <th scope="col"><?= e(t('demandes.col.retour')) ?></th>
                        <th scope="col"><?= e(t('demandes.col.etat')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lignes as $ligne): ?>
                        <tr>
                            <td data-label="<?= e(t('demandes.col.livre')) ?>">
                                <a href="/livres/<?= (int) $ligne['livre_id'] ?>" class="titre-livre"><?= e($ligne['titre']) ?></a>
                            </td>
                            <td data-label="<?= e(t('demandes.col.auteur')) ?>"><?= e($ligne['auteur_nom']) ?></td>
                            <td data-label="<?= e(t('demandes.col.categorie')) ?>"><?= e($ligne['categorie']) ?></td>
                            <td data-label="<?= e(t('demandes.col.retour')) ?>"><?= $ligne['retour_prevu_le'] === null ? '—' : e(date_courte($ligne['retour_prevu_le'])) ?></td>
                            <td data-label="<?= e(t('demandes.col.etat')) ?>">
                                <?php if ($ligne['emprunt_statut'] !== null): ?>
                                    <span class="badge <?= $badgesEmprunt[$ligne['emprunt_statut']] ?>"><?= e(t('emprunts.statut.' . $ligne['emprunt_statut'])) ?></span>
                                <?php else: ?>
                                    <span class="aide"><?= e(t('demandes.fiche.pas_emprunte')) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="titre-suivi">
        <h2 id="titre-suivi"><?= e(t('demandes.fiche.suivi')) ?></h2>
        <ol class="suivi-demande">
            <?php foreach ($historique as $etape): ?>
                <?php if ($etape['nouveau_statut'] === 'panier') {
                    continue; // la création de la sélection n'intéresse pas le suivi
                } ?>
                <li class="suivi-etape suivi-<?= e($etape['nouveau_statut']) ?>">
                    <time datetime="<?= e(str_replace(' ', 'T', $etape['cree_le']) . 'Z') ?>"><?= e(date_courte($etape['cree_le'], true)) ?></time>
                    <span class="suivi-statut"><?= e(t('demandes.historique_' . ($estLeLecteur ? 'lecteur' : 'admin') . '.' . $etape['nouveau_statut'])) ?></span>
                    <?php if ($etape['utilisateur'] !== null): ?>
                        <span class="aide"><?= e(t('demandes.fiche.par', ['nom' => $etape['utilisateur']])) ?></span>
                    <?php endif; ?>
                    <?php if ($etape['motif'] !== null): ?>
                        <p class="suivi-motif"><?= e(t('demandes.fiche.motif', ['motif' => $etape['motif']])) ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
</article>

<div class="actions actions-demande">
    <?php if (in_array('prete', $actions, true)): ?>
        <form method="post" action="/admin/demandes/<?= $id ?>/preparer" class="form-anti-double">
            <?= csrf_field() ?>
            <button type="submit" class="bouton"><?= e(t('demandes.action.preparer')) ?></button>
        </form>
    <?php endif; ?>
    <?php if (in_array('retiree', $actions, true)): ?>
        <form method="post" action="/admin/demandes/<?= $id ?>/remettre" class="form-anti-double">
            <?= csrf_field() ?>
            <button type="submit" class="bouton"><?= e(t('demandes.action.remettre')) ?></button>
        </form>
    <?php endif; ?>
    <button type="button" class="bouton bouton-secondaire" data-imprimer><?= e(t('demandes.fiche.imprimer')) ?></button>
</div>

<?php if (in_array('annulee', $actions, true)): ?>
    <form method="post" action="/demandes/<?= $id ?>/annuler" class="formulaire annulation-demande form-anti-double">
        <?= csrf_field() ?>
        <?php if ($estAdmin && !$estLeLecteur): ?>
            <div class="champ">
                <label for="motif"><?= e(t('demandes.action.motif')) ?></label>
                <input type="text" id="motif" name="motif" maxlength="200">
            </div>
        <?php endif; ?>
        <p class="aide"><?= e(t('demandes.action.confirmer_annulation')) ?></p>
        <button type="submit" class="bouton bouton-danger"><?= e(t('demandes.action.annuler')) ?></button>
    </form>
<?php endif; ?>

<script src="/assets/js/impression.js" defer></script>
