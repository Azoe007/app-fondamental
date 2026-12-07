<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\EmpruntModel;
use app\models\LivreModel;
use app\models\UtilisateurAdminModel;
use app\services\Auth;
use app\services\Flash;
use app\services\Journal;
use app\services\Notifier;
use app\services\Paginator;
use app\services\Validator;
use flight\Engine;

/**
 * Gestion des utilisateurs par l'admin (U-01) : liste, fiche, rôle, désactivation — Tahina.
 * Routes réservées à l'admin (RoleMiddleware sur le groupe /admin).
 */
class UtilisateurAdminController
{
    private const PAR_PAGE = 20;
    private const NB_LIVRES_FICHE = 10;
    private const NB_EMPRUNTS_FICHE = 10;

    private UtilisateurAdminModel $utilisateurs;

    public function __construct(private Engine $app)
    {
        $this->utilisateurs = new UtilisateurAdminModel($app->db());
    }

    /** GET /admin/utilisateurs?q=&role=&actif=&page= */
    public function liste(): void
    {
        $query = $this->app->request()->query;
        $filtres = [
            'q' => mb_substr(trim((string) $query->q), 0, 100),
            'role' => in_array($query->role, UtilisateurAdminModel::ROLES, true) ? $query->role : null,
            'actif' => in_array($query->actif, ['0', '1'], true) ? $query->actif : null,
        ];

        $paginator = Paginator::depuisRequete($this->utilisateurs->compter($filtres), self::PAR_PAGE);
        $titre = t('admin.utilisateurs.titre');
        render_page('admin/utilisateurs/liste', [
            'utilisateurs' => $this->utilisateurs->filtrer($filtres, $paginator->parPage, $paginator->offset),
            'paginator' => $paginator,
            'filtres' => $filtres,
        ], $titre, [$titre => null]);
    }

    /** GET /admin/utilisateurs/@id */
    public function fiche(string $id): void
    {
        $utilisateur = $this->trouver((int) $id);

        // Livres de l'auteur : même requête que le catalogue (filtre auteur), vue « admin » pour voir aussi les brouillons
        $livres = [];
        $nbLivres = 0;
        if ($utilisateur['role'] !== 'lecteur') {
            $livreModel = new LivreModel($this->app->db());
            $filtres = ['auteur' => (int) $utilisateur['id'], 'lecteur' => ['role' => 'admin', 'id' => Auth::id()]];
            $nbLivres = $livreModel->compter($filtres);
            $livres = $livreModel->filtrer($filtres, 'ajout', 'desc', self::NB_LIVRES_FICHE, 0);
        }

        // Emprunts de l'utilisateur : les plus récents, via EmpruntModel (I-12), seule source des chiffres d'emprunts
        $empruntModel = new EmpruntModel($this->app->db());
        $filtresEmprunts = ['utilisateur_id' => (int) $utilisateur['id']];
        $nbEmprunts = $empruntModel->compter($filtresEmprunts);
        $emprunts = $empruntModel->filtrer($filtresEmprunts, new Paginator($nbEmprunts, self::NB_EMPRUNTS_FICHE, 1));
        $nbEnCours = $empruntModel->compter($filtresEmprunts + ['statut' => 'en_cours']);

        $nom = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
        render_page('admin/utilisateurs/fiche', [
            'utilisateur' => $utilisateur,
            'emprunts' => $emprunts,
            'nbEmprunts' => $nbEmprunts,
            'nbEnCours' => $nbEnCours,
            'livres' => $livres,
            'nbLivres' => $nbLivres,
            'historique' => Journal::pour('utilisateur', (int) $utilisateur['id']),
            'estSoiMeme' => (int) $utilisateur['id'] === Auth::id(),
        ], $nom, [
            t('admin.utilisateurs.titre') => '/admin/utilisateurs',
            $nom => null,
        ]);
    }

    /** POST /admin/utilisateurs/@id/role */
    public function changerRole(string $id): void
    {
        $utilisateur = $this->trouver((int) $id);
        $saisie = Validator::filtrer($this->app->request()->data->getData(), ['role']);
        $erreurs = Validator::valider($saisie, ['role' => 'requis|in:' . implode(',', UtilisateurAdminModel::ROLES)], [
            'role' => t('admin.utilisateurs.col_role'),
        ]);
        $url = '/admin/utilisateurs/' . $utilisateur['id'];

        if ($erreurs !== []) {
            Flash::erreur($erreurs['role']);
            $this->app->redirect($url);
            return;
        }
        $role = $saisie['role'];
        // Un admin ne peut pas se retirer lui-même le rôle admin (il resterait sans accès à l'administration)
        if ((int) $utilisateur['id'] === Auth::id() && $role !== 'admin') {
            Flash::erreur(t('admin.utilisateurs.refus_propre_role'));
            $this->app->redirect($url);
            return;
        }
        if ($role === $utilisateur['role']) {
            Flash::info(t('admin.utilisateurs.role_inchange'));
            $this->app->redirect($url);
            return;
        }

        $this->utilisateurs->changerRole((int) $utilisateur['id'], $role);
        Journal::log('changer_role', 'utilisateur', (int) $utilisateur['id'], ['avant' => $utilisateur['role'], 'apres' => $role]);
        Notifier::envoyer((int) $utilisateur['id'], t('admin.utilisateurs.notif_role', ['role' => t('commun.role.' . $role)]));
        Flash::succes(t('admin.utilisateurs.flash_role', [
            'nom' => $utilisateur['prenom'] . ' ' . $utilisateur['nom'],
            'role' => t('commun.role.' . $role),
        ]));
        $this->app->redirect($url);
    }

    /** POST /admin/utilisateurs/@id/actif : bascule actif / désactivé */
    public function changerActif(string $id): void
    {
        $utilisateur = $this->trouver((int) $id);
        $url = '/admin/utilisateurs/' . $utilisateur['id'];

        if ((int) $utilisateur['id'] === Auth::id()) {
            Flash::erreur(t('admin.utilisateurs.refus_propre_compte'));
            $this->app->redirect($url);
            return;
        }

        $actif = (int) $utilisateur['actif'] !== 1;
        $this->utilisateurs->changerActif((int) $utilisateur['id'], $actif);
        Journal::log($actif ? 'reactiver' : 'desactiver', 'utilisateur', (int) $utilisateur['id']);
        $nom = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
        Flash::succes(t($actif ? 'admin.utilisateurs.flash_reactive' : 'admin.utilisateurs.flash_desactive', ['nom' => $nom]));
        $this->app->redirect($url);
    }

    private function trouver(int $id): array
    {
        $utilisateur = $this->utilisateurs->trouver($id);
        if ($utilisateur === null) {
            abort(404);
        }

        return $utilisateur;
    }
}
