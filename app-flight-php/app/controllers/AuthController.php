<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\TentativeConnexionModel;
use app\models\UtilisateurModel;
use app\services\Auth;
use app\services\Flash;
use app\services\Journal;
use app\services\Validator;
use Flight;
use flight\Engine;

/**
 * Inscription (A-01), connexion et déconnexion (A-02).
 */
class AuthController
{
    private UtilisateurModel $utilisateurs;
    private TentativeConnexionModel $tentatives;

    public function __construct(private Engine $app)
    {
        $this->utilisateurs = new UtilisateurModel($app->db());
        $this->tentatives = new TentativeConnexionModel($app->db());
    }

    // GET /inscription
    public function formulaireInscription(): void
    {
        if (Auth::check()) {
            $this->app->redirect('/');
            return;
        }

        render_page('auth/inscription', [], t('auth.inscription.titre'), [t('auth.inscription.titre') => null]);
    }

    // POST /inscription
    public function inscrire(): void
    {
        if (Auth::check()) {
            $this->app->redirect('/');
            return;
        }

        $saisie = $this->app->request()->data->getData();
        $erreurs = Validator::valider($saisie, [
            'prenom' => 'requis|max:100',
            'nom' => 'requis|max:100',
            'email' => 'requis|email|max:190|unique:utilisateur,email',
            'mot_de_passe' => 'requis|min:8|max:72|confirme',
        ], [
            'prenom' => t('auth.champ.prenom'),
            'nom' => t('auth.champ.nom'),
            'email' => t('auth.champ.email'),
            'mot_de_passe' => t('auth.champ.mot_de_passe'),
        ]);

        if ($erreurs !== []) {
            avec_erreurs($erreurs, $saisie);
            Flash::erreur(t('auth.inscription.erreurs'));
            $this->app->redirect('/inscription');
            return;
        }

        $donnees = Validator::filtrer($saisie, ['prenom', 'nom', 'email']);
        $id = $this->utilisateurs->creer(
            trim($donnees['prenom']),
            trim($donnees['nom']),
            trim($donnees['email']),
            $saisie['mot_de_passe']
        );
        Journal::log('creer', 'utilisateur', $id, ['source' => 'inscription']);

        Flash::succes(t('auth.inscription.succes', ['prenom' => trim($donnees['prenom'])]));
        $this->app->redirect('/connexion');
    }

    // GET /connexion
    public function formulaireConnexion(): void
    {
        if (Auth::check()) {
            $this->app->redirect('/');
            return;
        }

        render_page('auth/connexion', [], t('auth.connexion.titre'), [t('auth.connexion.titre') => null]);
    }

    // POST /connexion
    public function connecter(): void
    {
        $saisie = $this->app->request()->data->getData();
        $email = trim((string) ($saisie['email'] ?? ''));
        $motDePasse = (string) ($saisie['mot_de_passe'] ?? '');

        $ip = $this->app->request()->ip;

        // A-03 : trop d'échecs récents → on refuse AVANT même de vérifier le mot de passe.
        // Même message que l'e-mail existe ou non.
        $minutes = $this->tentatives->minutesDeBlocage($email, $ip);
        if ($minutes > 0) {
            avec_erreurs([], ['email' => $email]);
            Flash::erreur(t('auth.connexion.trop_de_tentatives', ['minutes' => $minutes]));
            $this->app->redirect('/connexion');
            return;
        }

        $utilisateur = $email === '' ? null : $this->utilisateurs->trouverParEmail($email);

        // On vérifie TOUJOURS un mot de passe, même si le compte n'existe pas :
        // la réponse prend le même temps, on ne peut pas deviner quels e-mails sont inscrits.
        $hash = $utilisateur['mot_de_passe_hash'] ?? self::HASH_FACTICE;
        $motDePasseOk = password_verify($motDePasse, $hash);

        if ($utilisateur === null || !$motDePasseOk || (int) $utilisateur['actif'] !== 1) {
            $this->tentatives->ajouter($email, $ip);
            avec_erreurs([], ['email' => $email]);
            Flash::erreur(t('auth.connexion.echec')); // message unique : jamais « e-mail inconnu »
            $this->app->redirect('/connexion');
            return;
        }

        $this->tentatives->effacer($email);
        Auth::connecter($utilisateur);
        Flash::succes(t('auth.connexion.succes', ['prenom' => $utilisateur['prenom']]));
        $this->app->redirect($this->pageApresConnexion());
    }

    // POST /deconnexion
    public function deconnecter(): void
    {
        Auth::deconnecter();
        Flash::info(t('auth.deconnexion.succes'));
        $this->app->redirect('/');
    }

    /**
     * Page demandée avant la connexion (retenue par ConnecteMiddleware), seulement si c'est une adresse interne.
     */
    private function pageApresConnexion(): string
    {
        $session = Flight::session();
        $page = (string) $session->get('apres_connexion', '/');
        $session->delete('apres_connexion');

        // « /livres » oui ; « //site-pirate.com » ou « https://… » non (redirection ouverte)
        return str_starts_with($page, '/') && !str_starts_with($page, '//') ? $page : '/';
    }

    // Vrai hash bcrypt d'un mot de passe quelconque, utilisé quand l'e-mail n'existe pas
    private const HASH_FACTICE = '$2y$10$1ZrmD/h1kVzU8LiCr/O0Z.Vg56Ek1Xs2CR88HY5Nn12c916UjHbXu';
}
