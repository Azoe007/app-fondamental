<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\UtilisateurModel;
use app\services\Auth;
use app\services\Flash;
use app\services\Journal;
use app\services\Validator;
use flight\Engine;

/**
 * Inscription (A-01), connexion et déconnexion (A-02).
 */
class AuthController
{
    private UtilisateurModel $utilisateurs;

    public function __construct(private Engine $app)
    {
        $this->utilisateurs = new UtilisateurModel($app->db());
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
        $this->app->redirect('/');
    }
}
